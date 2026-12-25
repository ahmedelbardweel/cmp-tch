<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\UserDevice;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CoreSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_admin_can_login_via_api_and_access_protected_endpoints(): void
    {
        $response = $this->withHeaders([
            'X-Device-ID' => 'admin-device-001',
            'X-Device-Name' => 'Admin Laptop',
        ])->postJson('/api/v1/auth/login', [
            'email' => 'admin@cmptch.sa',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['token', 'user', 'permissions', 'device']);

        $token = $response->json('token');

        $this->withToken($token)->getJson('/api/v1/profile')->assertOk();
        $this->withToken($token)->getJson('/api/v1/users')->assertOk();
        $this->withToken($token)->getJson('/api/v1/roles')->assertOk();
        $this->withToken($token)->getJson('/api/v1/devices')->assertOk();
        $this->withToken($token)->getJson('/api/v1/activity-logs')->assertOk();
    }

    public function test_teacher_device_requires_approval_and_enforces_max_devices(): void
    {
        $teacher = User::where('email', 'teacher@cmptch.sa')->firstOrFail();
        $teacher->update(['max_devices' => 1]);

        // First device is within max_devices (1) -> auto-approved!
        $login1 = $this->withHeaders(['X-Device-ID' => 'teacher-dev-001'])
            ->postJson('/api/v1/auth/login', [
                'email' => 'teacher@cmptch.sa',
                'password' => 'password',
            ]);

        $login1->assertOk();
        $teacherToken = $login1->json('token');
        $device1 = UserDevice::where('device_uuid', 'teacher-dev-001')->firstOrFail();

        // Teacher lacks admin permission for users API
        $this->withToken($teacherToken)->getJson('/api/v1/users')->assertStatus(403);

        // Second device exceeds max_devices (1) -> pending & blocked!
        $this->withHeaders(['X-Device-ID' => 'teacher-dev-002'])
            ->postJson('/api/v1/auth/login', [
                'email' => 'teacher@cmptch.sa',
                'password' => 'password',
            ])->assertStatus(403)
            ->assertJsonPath('device_status', 'pending');

        $device2 = UserDevice::where('device_uuid', 'teacher-dev-002')->firstOrFail();

        // Admin cannot approve device 2 while max_devices = 1
        $adminToken = $this->withHeaders(['X-Device-ID' => 'admin-device-002'])
            ->postJson('/api/v1/auth/login', [
                'email' => 'admin@cmptch.sa',
                'password' => 'password',
            ])->json('token');

        $this->withToken($adminToken)
            ->postJson("/api/v1/devices/{$device2->id}/approve")
            ->assertStatus(422);

        // Remote logout revokes teacher's token on device 1
        $this->withToken($adminToken)
            ->postJson("/api/v1/devices/{$device1->id}/logout")
            ->assertOk();

        $this->withToken($teacherToken)->getJson('/api/v1/profile')->assertStatus(401);
    }

    public function test_dynamic_permissions_and_role_permissions_work(): void
    {
        $cmRole = Role::where('slug', Role::CONTENT_MANAGER)->firstOrFail();

        $cm = User::create([
            'role_id' => $cmRole->id,
            'name' => 'Manager',
            'email' => 'manager@cmptch.sa',
            'password' => Hash::make('password'),
            'is_active' => true,
            'max_devices' => 2,
            'email_verified_at' => now(),
        ]);

        $this->assertTrue($cm->hasPermission('users.view'));
        $this->assertFalse($cm->hasPermission('users.delete'));

        $adminToken = $this->withHeaders(['X-Device-ID' => 'admin-device-003'])
            ->postJson('/api/v1/auth/login', [
                'email' => 'admin@cmptch.sa',
                'password' => 'password',
            ])->json('token');

        // Grant users.delete dynamically and revoke users.view
        $this->withToken($adminToken)
            ->putJson("/api/v1/users/{$cm->id}/permissions", [
                'grants' => ['users.delete'],
                'revokes' => ['users.view'],
            ])
            ->assertOk();

        $cm->refresh();
        $this->assertTrue($cm->hasPermission('users.delete'));
        $this->assertFalse($cm->hasPermission('users.view'));
    }
}
