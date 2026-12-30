<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Models\GoogleSignIn;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\DeviceManager;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationEnabled;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        Fortify::loginView(fn (Request $request) => Inertia::render('Auth/Login', [
            'status' => $request->session()->get('status'),
            'canUseGoogle' => (bool) GoogleSignIn::active(),
        ]));

        Fortify::registerView(fn () => Inertia::render('Auth/Register', [
            'canAddAvatar' => User::avatarsReady(),
            'canSetGender' => User::gendersReady(),
            'canUseGoogle' => (bool) GoogleSignIn::active(),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('Auth/ForgotPassword', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('Auth/ResetPassword', [
            'email' => $request->input('email'),
            'token' => $request->route('token'),
        ]));

        Fortify::verifyEmailView(fn (Request $request) => Inertia::render('Auth/VerifyEmail', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('Auth/TwoFactorChallenge'));

        Fortify::confirmPasswordView(fn () => Inertia::render('Auth/ConfirmPassword'));

        // Custom authentication check to enforce active status
        Fortify::authenticateUsing(function (Request $request) {
            $user = User::where('email', strtolower((string) $request->email))->first();

            if (! $user || ! Hash::check((string) $request->password, $user->password)) {
                ActivityLogger::log(
                    category: 'auth',
                    action: 'auth.login_failed',
                    description: 'Failed login attempt for '.(string) $request->email,
                    actor: $user,
                    metadata: ['email' => (string) $request->email, 'reason' => 'invalid_credentials'],
                    request: $request,
                );

                return null;
            }

            if (! $user->is_active) {
                ActivityLogger::log(
                    category: 'auth',
                    action: 'auth.login_failed',
                    description: "Blocked login for deactivated account: {$user->email}",
                    actor: $user,
                    target: $user,
                    metadata: ['reason' => 'account_deactivated'],
                    request: $request,
                );

                throw ValidationException::withMessages([
                    'email' => app()->getLocale() === 'ar'
                        ? 'هذا الحساب معطل. يرجى التواصل مع مدير النظام.'
                        : 'This account is deactivated. Please contact an administrator.',
                ]);
            }

            return $user;
        });

        RateLimiter::for('login', function (Request $request) {
            // Shown as a normal form error; the default 429 page would open as a raw error window.
            $tooMany = function (Request $request, array $headers) {
                throw ValidationException::withMessages([
                    'email' => __('auth.throttle', ['seconds' => $headers['Retry-After'] ?? 60]),
                ])->status(429);
            };

            return [
                Limit::perMinute(5)->by(app(LoginRateLimiter::class)->throttleKeyFor($request))->response($tooMany),
                Limit::perMinute(30)->by('login-ip:'.$request->ip())->response($tooMany),
            ];
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'))->response(function (Request $request, array $headers) {
                throw ValidationException::withMessages([
                    $request->filled('recovery_code') ? 'recovery_code' : 'code' => __('auth.throttle', ['seconds' => $headers['Retry-After'] ?? 60]),
                ])->status(429);
            });
        });

        // Fortify sets no limit on these two; each sends an email or tries a reset code
        $this->app->booted(function () {
            Route::getRoutes()->refreshNameLookups();
            Route::getRoutes()->getByName('password.email')?->middleware('throttle:6,1,password-email');
            Route::getRoutes()->getByName('password.update')?->middleware('throttle:10,1,password-reset');
        });

        Event::listen(Login::class, function (Login $event) {
            $user = $event->user;
            if (! $user instanceof User) {
                return;
            }

            $request = request();

            // A device that was signed out remotely may not come back through its "remember me" cookie.
            $guard = Auth::guard('web');
            if ($event->guard === 'web' && $guard->viaRemember() && ! app(DeviceManager::class)->mayResume($user, $request)) {
                $guard->logoutCurrentDevice();
                $request->session()->flash('status', app()->getLocale() === 'ar'
                    ? 'انتهت جلسة هذا الجهاز. سجّل الدخول من جديد.'
                    : 'This device was signed out. Please log in again.');

                return;
            }

            $user->forceFill([
                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
            ])->save();

            $sessionId = $request->hasSession() ? $request->session()->getId() : null;
            app(DeviceManager::class)->registerOrTouch($user, $request, null, $sessionId);

            ActivityLogger::log(
                category: 'auth',
                action: 'auth.login',
                description: "User logged in: {$user->email}",
                actor: $user,
                target: $user,
                request: $request,
            );
        });

        Event::listen(Logout::class, function (Logout $event) {
            $user = $event->user;
            if (! $user instanceof User) {
                return;
            }

            ActivityLogger::log(
                category: 'auth',
                action: 'auth.logout',
                description: "User logged out: {$user->email}",
                actor: $user,
                target: $user,
            );
        });

        Event::listen(PasswordReset::class, function (PasswordReset $event) {
            if ($event->user instanceof User) {
                ActivityLogger::log(
                    category: 'auth',
                    action: 'auth.password_changed',
                    description: "Password reset completed for {$event->user->email}",
                    actor: $event->user,
                    target: $event->user,
                );
            }
        });

        Event::listen(TwoFactorAuthenticationEnabled::class, function (TwoFactorAuthenticationEnabled $event) {
            if ($event->user instanceof User) {
                ActivityLogger::log(
                    category: 'auth',
                    action: 'auth.2fa_enabled',
                    description: "Two-factor authentication enabled for {$event->user->email}",
                    actor: $event->user,
                    target: $event->user,
                );
            }
        });

        Event::listen(TwoFactorAuthenticationDisabled::class, function (TwoFactorAuthenticationDisabled $event) {
            if ($event->user instanceof User) {
                ActivityLogger::log(
                    category: 'auth',
                    action: 'auth.2fa_disabled',
                    description: "Two-factor authentication disabled for {$event->user->email}",
                    actor: $event->user,
                    target: $event->user,
                );
            }
        });
    }
}
