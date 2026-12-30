<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\SystemEventNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationOtpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_registration_requires_saudi_phone_and_verifies_email_otp_before_creating_user(): void
    {
        Notification::fake();

        // 1. Invalid phone rejected
        $this->postJson('/register/otp/send', [
            'name' => 'New Teacher',
            'email' => 'newteacher@example.com',
            'phone' => '12345',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertStatus(422)->assertJsonValidationErrors(['phone']);

        // 2. Valid Saudi phone sends OTP and does NOT create user in DB yet
        $this->postJson('/register/otp/send', [
            'name' => 'New Teacher',
            'email' => 'newteacher@example.com',
            'phone' => '0551234567',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertOk()->assertJsonPath('normalized_phone', '+966551234567');

        $this->assertDatabaseMissing('users', ['email' => 'newteacher@example.com']);

        // Extract OTP code from fake notification
        $capturedCode = null;
        Notification::assertSentOnDemand(SystemEventNotification::class, function ($notification) use (&$capturedCode) {
            if ($notification->actionKey === 'auth.registration_otp') {
                preg_match('/\b(\d{6})\b/', $notification->subjectLine, $m);
                $capturedCode = $m[1] ?? null;

                return true;
            }

            return false;
        });

        $this->assertNotNull($capturedCode);

        // 3. Wrong OTP fails and still does NOT create user
        $this->post('/register/otp/verify', [
            'name' => 'New Teacher',
            'email' => 'newteacher@example.com',
            'phone' => '0551234567',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'otp' => '000000',
        ])->assertSessionHasErrors(['otp']);

        $this->assertDatabaseMissing('users', ['email' => 'newteacher@example.com']);

        // 4. Correct OTP creates user with normalized Saudi phone & verified email
        $this->post('/register/otp/verify', [
            'name' => 'New Teacher',
            'email' => 'newteacher@example.com',
            'phone' => '0551234567',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'otp' => $capturedCode,
            'gender' => 'female',
        ])->assertRedirect(route('dashboard'));

        $user = User::where('email', 'newteacher@example.com')->firstOrFail();
        $this->assertEquals('+966551234567', $user->phone);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame('female', $user->gender);
    }
}
