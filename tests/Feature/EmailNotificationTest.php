<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserDevice;
use App\Notifications\SystemEventNotification;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EmailNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_email_notifications_are_sent_for_auth_user_permission_and_device_events(): void
    {
        Notification::fake();

        $admin = User::where('email', 'admin@cmptch.sa')->firstOrFail();
        $teacher = User::where('email', 'teacher@cmptch.sa')->firstOrFail();

        // 1. Admin login from a new device sends one message about it, not two
        $loginResponse = $this->withHeaders(['X-Device-ID' => 'notif-admin-dev'])
            ->postJson('/api/v1/auth/login', [
                'email' => 'admin@cmptch.sa',
                'password' => 'password',
            ]);

        $loginResponse->assertOk();
        $token = $loginResponse->json('token');

        Notification::assertSentToTimes($admin, SystemEventNotification::class, 1);
        Notification::assertSentTo($admin, SystemEventNotification::class, fn ($n) => $n->actionKey === 'device.registered');

        // 2. Failed login sends security alert to teacher
        $this->withHeaders(['X-Device-ID' => 'notif-teacher-dev'])
            ->postJson('/api/v1/auth/login', [
                'email' => 'teacher@cmptch.sa',
                'password' => 'wrong-password',
            ])->assertStatus(422);

        Notification::assertSentTo($teacher, SystemEventNotification::class, fn ($n) => $n->actionKey === 'auth.login_failed');

        // 3. Teacher registers a new device -> notifies teacher AND admin (auto-approved within limit)
        $this->withHeaders(['X-Device-ID' => 'notif-teacher-dev'])
            ->postJson('/api/v1/auth/login', [
                'email' => 'teacher@cmptch.sa',
                'password' => 'password',
            ])->assertOk();

        Notification::assertSentTo($teacher, SystemEventNotification::class, fn ($n) => $n->actionKey === 'device.registered');
        Notification::assertSentTo($admin, SystemEventNotification::class, fn ($n) => $n->actionKey === 'device.registered');

        // 4. Admin blocks device -> notifies teacher
        $device = UserDevice::where('device_uuid', 'notif-teacher-dev')->firstOrFail();
        $this->withToken($token)->postJson("/api/v1/devices/{$device->id}/block")->assertOk();
        Notification::assertSentTo($teacher, SystemEventNotification::class, fn ($n) => $n->actionKey === 'device.blocked');

        // 5. Admin updates permissions -> notifies teacher
        $this->withToken($token)->putJson("/api/v1/users/{$teacher->id}/permissions", [
            'grants' => ['users.view'],
            'revokes' => [],
        ])->assertOk();
        Notification::assertSentTo($teacher, SystemEventNotification::class, fn ($n) => $n->actionKey === 'permissions.updated');

        // 6. Admin deactivates teacher -> notifies teacher
        $this->withToken($token)->patchJson("/api/v1/users/{$teacher->id}/toggle-status")->assertOk();
        Notification::assertSentTo($teacher, SystemEventNotification::class, fn ($n) => $n->actionKey === 'user.deactivated');
    }
}
