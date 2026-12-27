<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\DeviceManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;

class AuthApiController extends Controller
{
    public function __construct(private readonly DeviceManager $devices) {}

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'device_name' => ['nullable', 'string', 'max:150'],
        ]);

        $teacherRoleId = Role::where('slug', Role::TEACHER)->value('id');

        $user = User::create([
            'role_id' => $teacherRoleId,
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'password' => Hash::make($data['password']),
            'is_active' => true,
            'max_devices' => 2,
        ]);

        $user->sendEmailVerificationNotification();

        $device = $this->devices->registerOrTouch($user, $request, $data['device_name'] ?? null);

        ActivityLogger::log(
            category: 'auth',
            action: 'auth.registered',
            description: "API registration: {$user->email}",
            actor: $user,
            target: $user,
            request: $request,
        );

        return response()->json([
            'message' => 'Account registered successfully.',
            'user' => $user->load('role'),
            'device' => $device,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:150'],
            'code' => ['nullable', 'string', 'max:20'],
            'recovery_code' => ['nullable', 'string', 'max:100'],
        ]);

        $throttleKey = 'api-login:'.strtolower($data['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return response()->json([
                'message' => "Too many login attempts. Retry in {$seconds} seconds.",
            ], 429);
        }

        $user = User::with('role')->where('email', strtolower($data['email']))->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            ActivityLogger::log(
                category: 'auth',
                action: 'auth.login_failed',
                description: "API failed login for {$data['email']}",
                actor: $user,
                metadata: ['email' => $data['email'], 'channel' => 'api'],
                request: $request,
            );

            return response()->json(['message' => 'Invalid credentials.'], 422);
        }

        if (! $user->is_active) {
            ActivityLogger::log(
                category: 'auth',
                action: 'auth.login_failed',
                description: "API login blocked (deactivated): {$user->email}",
                actor: $user,
                target: $user,
                metadata: ['reason' => 'account_deactivated', 'channel' => 'api'],
                request: $request,
            );

            return response()->json(['message' => 'Account is deactivated.'], 403);
        }

        if ($user->hasEnabledTwoFactorAuthentication() && ! $this->passesTwoFactor($user, $data)) {
            $attempted = ! empty($data['code']) || ! empty($data['recovery_code']);
            if ($attempted) {
                RateLimiter::hit($throttleKey, 60);
            }

            return response()->json([
                'message' => $attempted ? 'The two-factor code is invalid.' : 'Two-factor code required.',
                'two_factor_required' => true,
            ], 422);
        }

        RateLimiter::clear($throttleKey);

        $device = $this->devices->registerOrTouch($user, $request, $data['device_name'] ?? null);

        if (! $device->isApproved()) {
            return response()->json([
                'message' => 'Device requires administrator approval before API access is granted.',
                'device_status' => $device->status,
                'device' => $device,
            ], 403);
        }

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        $issued = ApiToken::issue($user, $device, $device->device_name);

        ActivityLogger::log(
            category: 'auth',
            action: 'auth.login',
            description: "API login: {$user->email}",
            actor: $user,
            target: $user,
            metadata: ['channel' => 'api', 'device_id' => $device->id],
            request: $request,
        );

        return response()->json([
            'token' => $issued['plainTextToken'],
            'token_type' => 'Bearer',
            'user' => $user,
            'permissions' => $user->effectivePermissions(),
            'device' => $device,
        ]);
    }

    /** @param  array<string, mixed>  $data */
    private function passesTwoFactor(User $user, array $data): bool
    {
        if (! empty($data['code'])) {
            return app(TwoFactorAuthenticationProvider::class)->verify(
                Fortify::currentEncrypter()->decrypt($user->two_factor_secret),
                $data['code'],
            );
        }

        if (! empty($data['recovery_code'])) {
            $match = collect($user->recoveryCodes())->first(fn ($code) => hash_equals($code, $data['recovery_code']));
            if ($match) {
                $user->replaceRecoveryCode($match);

                return true;
            }
        }

        return false;
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->attributes->get('api_token');
        if ($token instanceof ApiToken) {
            $token->update(['revoked_at' => now()]);
        }

        ActivityLogger::log(
            category: 'auth',
            action: 'auth.logout',
            description: "API logout: {$request->user()->email}",
            actor: $request->user(),
            target: $request->user(),
            metadata: ['channel' => 'api'],
            request: $request,
        );

        return response()->json(['message' => 'Logged out successfully.']);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $status = Password::sendResetLink($request->only('email'));

        return response()->json([
            'message' => __($status),
        ], $status === Password::RESET_LINK_SENT ? 200 : 422);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                $this->devices->signOutEverywhere($user);
            }
        );

        return response()->json([
            'message' => __($status),
        ], $status === Password::PASSWORD_RESET ? 200 : 422);
    }

    public function resendVerification(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email already verified.']);
        }

        $user->sendEmailVerificationNotification();

        return response()->json(['message' => 'Verification link sent.']);
    }
}
