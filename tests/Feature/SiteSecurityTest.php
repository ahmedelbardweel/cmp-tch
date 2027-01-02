<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SiteSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_visitor_cannot_choose_the_address_they_come_from(): void
    {
        Route::get('/_address', fn () => request()->ip());
        $forged = ['X-Forwarded-For' => '203.0.113.9'];

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])->get('/_address', $forged)->assertSee('198.51.100.7');
        // A proxy on the server itself adds the real address at the end, after whatever the visitor wrote
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->get('/_address', ['X-Forwarded-For' => '203.0.113.9, 198.51.100.7'])->assertSee('198.51.100.7');
    }

    public function test_secure_pages_tell_the_browser_to_stay_secure(): void
    {
        $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
        $this->get('http://localhost/login')->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_starter_accounts_never_get_an_easy_password_outside_the_tests(): void
    {
        foreach (['local', 'production'] as $environment) {
            User::query()->forceDelete();
            $this->app->detectEnvironment(fn () => $environment);
            app(RolesAndPermissionsSeeder::class)->setContainer($this->app)->run();

            $this->assertTrue(User::exists());
            User::each(fn ($user) => $this->assertFalse(Hash::check('password', $user->password), $user->email));
        }
    }
}
