<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\Role;
use App\Models\User;
use App\Models\UserDevice;
use App\Notifications\SystemEventNotification;
use App\Services\DeviceManager;
use App\Services\MailOutbox;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Tests\TestCase;

class LoginAndDevicesTest extends TestCase
{
    use RefreshDatabase;

    private const UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/143.0 Safari/537.36';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Notification::fake();
    }

    private function teacher(int $maxDevices = 2): User
    {
        return User::factory()->create([
            'role_id' => Role::where('slug', Role::TEACHER)->value('id'),
            'is_active' => true,
            'max_devices' => $maxDevices,
            'email_verified_at' => now(),
            'password' => Hash::make('Secret-123'),
        ]);
    }

    /** A fresh browser: no cookies and no session left over from the previous request. */
    private function browser(string $ip = '10.0.0.1', ?string $deviceId = null): static
    {
        $this->app['auth']->forgetGuards();
        $this->app['session']->flush();
        $this->defaultCookies = [];
        $this->withServerVariables(['REMOTE_ADDR' => $ip, 'HTTP_USER_AGENT' => self::UA]);

        return $deviceId ? $this->withCookie(DeviceManager::COOKIE_NAME, $deviceId) : $this;
    }

    private function login(User $user, string $ip = '10.0.0.1', ?string $deviceId = null, array $extra = []): TestResponse
    {
        return $this->browser($ip, $deviceId)->post('/login', ['email' => $user->email, 'password' => 'Secret-123'] + $extra);
    }

    private function device(User $user, string $uuid, string $status = 'approved', array $extra = []): UserDevice
    {
        return UserDevice::create($extra + [
            'user_id' => $user->id,
            'device_uuid' => $uuid,
            'device_name' => $uuid,
            'status' => $status,
            'ip_address' => '10.9.9.9',
            'session_id' => "session-{$uuid}",
            'last_used_at' => now(),
        ]);
    }

    public function test_signing_in_registers_one_device(): void
    {
        $teacher = $this->teacher();

        $this->login($teacher)->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk();

        $this->assertSame(1, $teacher->devices()->count());
    }

    public function test_clearing_cookies_does_not_get_around_a_block(): void
    {
        $teacher = $this->teacher();
        $this->device($teacher, 'blocked-device', 'blocked', ['revoked_at' => now(), 'user_agent' => self::UA]);
        $other = $this->device($teacher, 'approved-device');

        $this->login($teacher, '10.0.0.2');
        $this->get('/dashboard')->assertRedirect(route('device.pending'));

        $this->post("/device-pending/replace/{$other->id}")->assertSessionHas('error');
        $this->assertModelExists($other);
    }

    public function test_identical_computers_on_one_network_cannot_share_a_place(): void
    {
        $teacher = $this->teacher(1);

        $this->login($teacher);
        $first = $teacher->devices()->sole();

        // The record moves to the second computer, so the first one is no longer let in.
        $this->login($teacher);
        $this->get('/dashboard')->assertOk();
        $this->assertNotSame($first->device_uuid, $teacher->devices()->sole()->device_uuid);

        $this->travel(1)->hours();
        $this->browser('10.0.0.77', $first->device_uuid)->actingAs($teacher->fresh())
            ->get('/dashboard')->assertRedirect(route('device.pending'));
    }

    public function test_teacher_can_replace_a_device_twice_a_month_and_then_needs_an_admin(): void
    {
        $teacher = $this->teacher(1);
        $old = $this->device($teacher, 'device-number-0');

        foreach ([1, 2] as $n) {
            $this->login($teacher, "10.0.0.{$n}", "device-number-{$n}");
            $this->get('/device-pending')->assertInertia(fn (AssertableInertia $page) => $page
                ->where('replacementsLeft', 3 - $n)->where('needsAdmin', false)->has('connectedDevices', 1));

            $this->post("/device-pending/replace/{$old->id}")->assertRedirect(route('dashboard'));
            $this->get('/dashboard')->assertOk();
            $this->assertModelMissing($old);
            $old = $teacher->devices()->sole();
        }

        $this->login($teacher, '10.0.0.3', 'device-number-3');
        $this->post("/device-pending/replace/{$old->id}")->assertSessionHas('error');
        $this->assertModelExists($old);

        $this->travel(DeviceManager::REPLACEMENT_WINDOW_DAYS + 1)->days();
        $this->assertSame(DeviceManager::REPLACEMENT_LIMIT, app(DeviceManager::class)->replacementsLeft($teacher));
        app(MailOutbox::class)->run();
        Notification::assertSentTo($teacher, SystemEventNotification::class, fn ($n) => $n->actionKey === 'device.replaced');
    }

    public function test_nobody_can_touch_another_users_devices(): void
    {
        $victimDevice = $this->device($this->teacher(), 'victim-device');
        $teacher = $this->teacher(1);
        $this->login($teacher, '10.0.0.1', 'my-own-device');

        $this->post("/device-pending/replace/{$victimDevice->id}")->assertForbidden();
        $this->patch("/profile/devices/{$victimDevice->id}", ['device_name' => 'x'])->assertForbidden();
        $this->delete("/profile/devices/{$victimDevice->id}")->assertForbidden();
        $this->post("/profile/devices/{$victimDevice->id}/logout")->assertForbidden();
        $this->assertModelExists($victimDevice);
    }

    public function test_remote_logout_ends_remember_me_on_that_device_only(): void
    {
        config(['session.driver' => 'database']);
        $teacher = $this->teacher();
        $teacher->forceFill(['remember_token' => 'remember-token'])->save();
        $lost = $this->device($teacher, 'lost-device-1');
        $kept = $this->device($teacher, 'kept-device-1');

        app(DeviceManager::class)->remoteLogout($lost, $teacher, request());

        $cookie = "{$teacher->id}|remember-token|{$teacher->password}";
        $name = $this->app['auth']->guard('web')->getRecallerName();

        $this->browser('10.0.0.1', $lost->device_uuid)->withCookie($name, $cookie)->get('/dashboard')->assertRedirect('/login');
        $this->browser('10.0.0.2', $kept->device_uuid)->withCookie($name, $cookie)->get('/dashboard')->assertOk();
    }

    public function test_changing_the_password_signs_out_the_other_devices(): void
    {
        $teacher = $this->teacher();
        $this->login($teacher, '10.0.0.1', 'current-device');
        config(['session.driver' => 'database']);
        $other = $this->device($teacher, 'other-device');
        DB::table('sessions')->insert(['id' => $other->session_id, 'user_id' => $teacher->id, 'payload' => '', 'last_activity' => time()]);
        ApiToken::issue($teacher, $other);

        $this->put('/user/password', [
            'current_password' => 'Secret-123', 'password' => 'New-Secret-456', 'password_confirmation' => 'New-Secret-456',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('sessions', ['id' => 'session-other-device']);
        $this->assertNull($other->fresh()->session_id);
        $this->assertSame(0, ApiToken::whereNull('revoked_at')->count());
        $this->get('/dashboard')->assertOk();
    }

    public function test_admin_cannot_disable_the_device_in_use(): void
    {
        $admin = User::where('email', 'admin@cmptch.sa')->firstOrFail();
        $this->browser('10.0.0.1', 'admin-device-1')->actingAs($admin)->get('/devices')->assertOk();
        $device = $admin->devices()->sole();

        foreach (['block', 'reject', 'revoke'] as $action) {
            $this->post("/devices/{$device->id}/{$action}")->assertSessionHas('error');
        }
        $this->delete("/devices/{$device->id}")->assertSessionHas('error');

        $this->assertTrue($device->fresh()->isApproved());
    }

    public function test_a_chosen_device_name_is_kept_and_the_session_id_is_not_exposed(): void
    {
        $teacher = $this->teacher();
        $this->login($teacher, '10.0.0.1', 'current-device');
        $device = $teacher->devices()->sole();

        $this->patch("/profile/devices/{$device->id}", ['device_name' => 'حاسوب المدرسة'])->assertSessionHasNoErrors();
        $this->travel(10)->minutes();

        $this->get('/profile')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('devices.0.device_name', 'حاسوب المدرسة')->missing('devices.0.session_id'));
    }

    public function test_api_login_asks_for_the_two_factor_code(): void
    {
        $teacher = $this->teacher();
        $teacher->forceFill([
            'two_factor_secret' => encrypt('SECRET'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-1'])),
            'two_factor_confirmed_at' => now(),
        ])->save();
        $this->mock(TwoFactorAuthenticationProvider::class)->shouldReceive('verify')->andReturnUsing(fn ($secret, $code) => $code === '123456');

        $login = fn (array $extra = []) => $this->withHeaders(['X-Device-ID' => 'api-device-1'])
            ->postJson('/api/v1/auth/login', ['email' => $teacher->email, 'password' => 'Secret-123'] + $extra);

        $login()->assertStatus(422)->assertJsonPath('two_factor_required', true)->assertJsonMissingPath('token');
        $login(['code' => '000000'])->assertStatus(422);
        $this->assertSame(0, $teacher->devices()->count());
        $login(['code' => '123456'])->assertOk()->assertJsonStructure(['token']);
        $login(['recovery_code' => 'recovery-1'])->assertOk();
        $login(['recovery_code' => 'recovery-1'])->assertStatus(422);
    }

    public function test_api_needs_a_verified_email(): void
    {
        $teacher = $this->teacher();
        $teacher->forceFill(['email_verified_at' => null])->save();
        $token = ApiToken::issue($teacher)['plainTextToken'];

        $this->withToken($token)->getJson('/api/v1/profile')->assertOk();
        $this->withToken($token)->getJson('/api/v1/profile/devices')->assertForbidden()->assertJsonPath('email_verification_required', true);
    }

    public function test_login_errors_are_in_arabic_and_warnings_do_not_flood_the_owner(): void
    {
        $teacher = $this->teacher();
        $attempt = fn () => $this->withSession(['locale' => 'ar'])->post('/login', ['email' => $teacher->email, 'password' => 'wrong']);

        $attempt()->assertSessionHasErrors(['email' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة.']);
        for ($i = 0; $i < 4; $i++) {
            $attempt();
        }

        // Too many attempts comes back as a form error, not as a bare error page.
        $response = $attempt()->assertRedirect()->assertSessionHasErrors('email');
        $this->assertStringContainsString('محاولات كثيرة', session('errors')->first('email'));
        app(MailOutbox::class)->run();
        Notification::assertSentToTimes($teacher, SystemEventNotification::class, 1);
    }

    public function test_two_factor_settings_need_the_password_and_codes_are_shown_once(): void
    {
        $teacher = $this->teacher();
        $this->login($teacher, '10.0.0.1', 'current-device');

        $this->post('/user/two-factor-authentication')->assertRedirect(route('password.confirm'));
        $this->get('/user/confirm-password')->assertOk();
        $this->post('/user/confirm-password', ['password' => 'Secret-123'])->assertSessionHasNoErrors();
        $this->post('/user/two-factor-authentication')->assertSessionHasNoErrors();
        $this->assertNotNull($teacher->fresh()->two_factor_secret);

        $this->mock(TwoFactorAuthenticationProvider::class)->shouldReceive('verify')->andReturn(true);
        $this->post('/user/confirmed-two-factor-authentication', ['code' => '123456'])->assertSessionHasNoErrors();
        $this->get('/profile')->assertInertia(fn (AssertableInertia $page) => $page->has('twoFactor.recoveryCodes', 8)->where('twoFactor.qrCodeSvg', null));
        $this->get('/profile')->assertInertia(fn (AssertableInertia $page) => $page->has('twoFactor.recoveryCodes', 0));
    }
}
