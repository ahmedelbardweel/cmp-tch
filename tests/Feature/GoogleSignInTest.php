<?php

namespace Tests\Feature;

use App\Models\GoogleSignIn;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class GoogleSignInTest extends TestCase
{
    use RefreshDatabase;

    private const CLIENT = 'test.apps.googleusercontent.com';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Notification::fake();
        Http::preventStrayRequests();
        config(['inertia.ssr.enabled' => false]);
        GoogleSignIn::create(['client_id' => self::CLIENT, 'client_secret' => 'test-secret', 'is_active' => true]);
    }

    private function person(array $with = [], string $role = Role::TEACHER): User
    {
        $user = User::factory()->create(['role_id' => Role::where('slug', $role)->value('id'), 'email' => 'sara@example.com', 'is_active' => true]);
        $user->forceFill(['email_verified_at' => now(), ...$with])->save();

        return $user;
    }

    /** Goes to Google and comes back as this person */
    private function comeBack(array $google = [], ?string $state = null): TestResponse
    {
        Http::swap(new Factory);
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'token']),
            'openidconnect.googleapis.com/*' => Http::response([...['sub' => '111', 'email' => 'Sara@example.com', 'email_verified' => true, 'name' => 'سارة'], ...$google]),
        ]);
        $to = $this->get('/auth/google')->assertRedirect()->headers->get('Location');
        parse_str(parse_url($to, PHP_URL_QUERY), $sent);
        $this->assertSame('accounts.google.com', parse_url($to, PHP_URL_HOST));
        $this->assertSame(route('google.callback'), $sent['redirect_uri']);

        return $this->get('/auth/google/callback?'.http_build_query(['code' => 'code', 'state' => $state ?? $sent['state']]));
    }

    public function test_a_new_teacher_adds_the_phone_and_the_account_is_ready(): void
    {
        $this->comeBack()->assertRedirect('/register/google');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'sara@example.com']);

        $this->get('/register/google')->assertInertia(fn (Page $p) => $p->component('Auth/GoogleRegister')->where('name', 'سارة')->where('email', 'sara@example.com'));
        $this->post('/register/google', ['name' => 'سارة', 'gender' => 'female', 'phone' => '123'])->assertSessionHasErrors('phone');
        // The email comes from Google only, never from the form
        $this->post('/register/google', ['name' => 'سارة', 'gender' => 'female', 'phone' => '0551234567', 'email' => 'other@example.com'])->assertRedirect('/dashboard');

        $user = User::where('email', 'sara@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->hasRole(Role::TEACHER));
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertSame(['111', '+966551234567', 'female'], [$user->google_id, $user->phone, $user->gender]);
        $this->assertDatabaseMissing('users', ['email' => 'other@example.com']);
    }

    public function test_the_form_opens_only_after_google(): void
    {
        $this->get('/register/google')->assertRedirect('/register');
        $this->post('/register/google', ['name' => 'س', 'gender' => 'male', 'phone' => '0551234567'])->assertRedirect('/login');
        $this->assertDatabaseMissing('users', ['phone' => '+966551234567']);
    }

    public function test_a_teacher_with_a_password_can_use_both(): void
    {
        $user = $this->person(['password' => Hash::make('my-password')]);

        $this->comeBack()->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->assertSame('111', $user->fresh()->google_id);
        $this->assertTrue(Hash::check('my-password', $user->fresh()->password));
    }

    public function test_the_account_is_found_again_after_the_google_email_changes(): void
    {
        $user = $this->person(['google_id' => '111']);
        $this->comeBack(['email' => 'new@example.com'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_an_unconfirmed_account_loses_its_old_password_and_sessions(): void
    {
        $user = $this->person(['email_verified_at' => null, 'password' => Hash::make('attacker-pass')]);

        $this->comeBack()->assertRedirect('/dashboard');
        $this->assertFalse(Hash::check('attacker-pass', $user->fresh()->password));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_answers_that_are_not_trusted_are_refused(): void
    {
        $this->person();
        $this->comeBack([], 'wrong-state')->assertRedirect('/login')->assertSessionHasErrors('google');
        $this->assertGuest();
        $this->comeBack(['email_verified' => false])->assertSessionHasErrors('google');
        $this->assertGuest();
        $this->get('/auth/google/callback?code=code&state=x')->assertSessionHasErrors('google');
        $this->assertGuest();
    }

    public function test_an_admin_enters_the_same_account_and_keeps_two_step_verification(): void
    {
        $admin = $this->person([], Role::ADMIN);
        $this->comeBack()->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin);
        $this->assertTrue($admin->fresh()->isAdmin());
        auth()->logout();

        $admin->forceFill(['two_factor_secret' => encrypt('secret'), 'two_factor_recovery_codes' => encrypt('[]'), 'two_factor_confirmed_at' => now()])->save();
        $this->comeBack()->assertRedirect('/two-factor-challenge');
        $this->assertGuest();

        // Never confirmed: nothing about the account changes
        $admin->forceFill(['email_verified_at' => null, 'google_id' => null])->save();
        $this->comeBack()->assertSessionHasErrors('google');
        $this->assertGuest();
        $this->assertNotNull($admin->fresh()->two_factor_confirmed_at);
    }

    public function test_disabled_and_other_google_accounts_are_refused(): void
    {
        $user = $this->person(['is_active' => false]);
        $this->comeBack()->assertSessionHasErrors('google');
        $this->assertGuest();

        $user->forceFill(['is_active' => true, 'google_id' => '999'])->save();
        $this->comeBack()->assertSessionHasErrors('google');
        $this->assertGuest();
    }

    public function test_two_step_verification_is_still_asked_for(): void
    {
        $user = $this->person(['two_factor_secret' => encrypt('secret'), 'two_factor_recovery_codes' => encrypt('[]'), 'two_factor_confirmed_at' => now()]);
        $this->comeBack()->assertRedirect('/two-factor-challenge')->assertSessionHas('login.id', $user->id);
        $this->assertGuest();
    }

    public function test_an_admin_types_the_keys_and_the_button_appears(): void
    {
        GoogleSignIn::query()->delete();
        $button = fn (bool $shown) => fn (Page $p) => $p->where('canUseGoogle', $shown);
        $this->get('/login')->assertInertia($button(false));
        $this->get('/auth/google')->assertRedirect('/login');

        $this->actingAs($this->person())->get('/system/google')->assertForbidden();
        $this->put('/system/google', ['is_active' => true])->assertForbidden();

        $admin = User::factory()->create(['role_id' => Role::where('slug', Role::ADMIN)->value('id'), 'is_active' => true, 'max_devices' => 5]);
        $this->actingAs($admin);
        $keys = ['is_active' => true, 'client_id' => self::CLIENT, 'client_secret' => 'typed-secret'];

        Http::fakeSequence('oauth2.googleapis.com/token')->push(['error' => 'invalid_client'], 401)->push(['error' => 'invalid_grant'], 400)->push(['error' => 'invalid_grant'], 400);
        $this->put('/system/google', ['is_active' => true])->assertSessionHasErrors('client_id');
        $this->put('/system/google', $keys)->assertSessionHasErrors('client_secret');
        $this->put('/system/google', $keys)->assertSessionHasNoErrors();
        // An empty secret keeps the saved one
        $this->put('/system/google', [...$keys, 'client_secret' => ''])->assertSessionHasNoErrors();

        $this->assertSame('typed-secret', GoogleSignIn::current()->client_secret);
        $this->assertStringNotContainsString('typed-secret', (string) DB::table('google_sign_ins')->value('client_secret'));
        $this->get('/system/google')->assertInertia(fn (Page $p) => $p->component('System/Google')->where('settings.has_secret', true)->missing('settings.client_secret'))->assertDontSee('typed-secret');

        auth()->logout();
        $this->get('/login')->assertInertia($button(true));
        $this->get('/register')->assertInertia($button(true));
    }
}
