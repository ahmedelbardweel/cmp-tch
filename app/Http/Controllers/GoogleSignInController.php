<?php

namespace App\Http\Controllers;

use App\Models\GoogleSignIn;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\DeviceManager;
use App\Services\GoogleAccount;
use App\Support\SaudiPhone;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Events\TwoFactorAuthenticationChallenged;

/**
 * Anyone with an account signs in with the Google account of the same email. A new teacher adds the phone number,
 * and the account is ready without a password or a code. Only teachers can register this way.
 */
class GoogleSignInController extends Controller
{
    /** Someone Google confirmed who has no account yet, while they fill in the rest */
    private const NEWCOMER = 'google.newcomer';

    private const NEWCOMER_MINUTES = 30;

    public function __construct(private readonly GoogleAccount $google, private readonly DeviceManager $devices) {}

    public function redirect(Request $request): RedirectResponse
    {
        $settings = GoogleSignIn::active();

        return $settings ? redirect()->away($this->google->redirectUrl($settings, $request)) : $this->refuse('الدخول بجوجل غير متاح الآن.', 'Google sign-in is not available right now.');
    }

    public function callback(Request $request): RedirectResponse
    {
        $settings = GoogleSignIn::active();
        if (! $settings) {
            return $this->refuse('الدخول بجوجل غير متاح الآن.', 'Google sign-in is not available right now.');
        }
        if ($request->query('error') === 'access_denied') {
            return redirect()->route('login');
        }

        $person = $this->google->person($settings, $request);
        if (! $person) {
            return $this->refuse('لم يكتمل الدخول بجوجل. حاول مرة أخرى.', 'Google sign-in did not finish. Please try again.');
        }

        $user = User::where('google_id', $person['id'])->first() ?? User::where('email', $person['email'])->first();
        if (! $user) {
            $request->session()->put(self::NEWCOMER, [...$person, 'until' => now()->addMinutes(self::NEWCOMER_MINUTES)->timestamp]);

            return redirect()->route('google.register');
        }

        return $this->signIn($user, $person, $request);
    }

    public function create(Request $request): Response|RedirectResponse
    {
        $person = $this->newcomer($request);

        return $person
            ? Inertia::render('Auth/GoogleRegister', ['name' => $person['name'], 'email' => $person['email'], 'canSetGender' => User::gendersReady()])
            : redirect()->route('register');
    }

    public function store(Request $request): RedirectResponse
    {
        $person = $this->newcomer($request);
        if (! $person || ! GoogleSignIn::active()) {
            return $this->refuse('انتهت المهلة. ادخل بجوجل مرة أخرى.', 'This took too long. Please sign in with Google again.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'gender' => [User::gendersReady() ? 'required' : 'nullable', 'in:'.implode(',', User::GENDERS)],
        ]);
        $phone = SaudiPhone::forNewAccount($data['phone']);

        try {
            $user = DB::transaction(function () use ($person, $data, $phone, $request) {
                $created = User::create([
                    'role_id' => Role::where('slug', Role::TEACHER)->value('id'),
                    'name' => $data['name'],
                    'email' => $person['email'],
                    'phone' => $phone,
                    // Nobody knows it. "Forgot password" gives the teacher one of their own.
                    'password' => Hash::make(Str::random(48)),
                    'is_active' => true,
                    'max_devices' => 2,
                    'last_login_at' => now(),
                    'last_login_ip' => $request->ip(),
                ]);
                $created->forceFill([
                    'google_id' => $person['id'],
                    'email_verified_at' => now(),
                    ...(User::gendersReady() ? ['gender' => $data['gender']] : []),
                ])->save();

                return $created;
            });
        } catch (UniqueConstraintViolationException) {
            // The same person finished in another window a moment ago
            return $this->refuse('هذا الحساب موجود. ادخل بجوجل مرة أخرى.', 'This account already exists. Please sign in with Google again.');
        }

        $request->session()->forget(self::NEWCOMER);
        $this->open($user, $request);

        ActivityLogger::log(
            category: 'auth',
            action: 'auth.registered',
            description: "Registered with Google: {$user->email} ({$user->phone})",
            actor: $user,
            target: $user,
            metadata: ['phone' => $user->phone, 'google' => true],
            request: $request,
        );

        return redirect()->route('dashboard');
    }

    /** @param  array{id: string, email: string, name: string}  $person */
    private function signIn(User $user, array $person, Request $request): RedirectResponse
    {
        // Confirming an account below replaces its password and two-step verification: never for one that manages the site
        if (! $user->hasRole(Role::TEACHER) && ! $user->hasVerifiedEmail()) {
            return $this->refuse('ادخل بالبريد وكلمة المرور، وأكّد بريدك أولًا.', 'Please use your email and password, and confirm your email first.');
        }
        if (! $user->is_active) {
            return $this->refuse('هذا الحساب معطل. يرجى التواصل مع مدير النظام.', 'This account is deactivated. Please contact an administrator.');
        }
        if ($user->google_id && $user->google_id !== $person['id']) {
            return $this->refuse('هذا البريد مرتبط بحساب جوجل آخر. ادخل بكلمة المرور.', 'This email belongs to another Google account. Please use your password.');
        }

        if (! $user->google_id) {
            // An account whose email was never confirmed may have been opened by somebody else with this address:
            // its password and open sessions stop working before its real owner enters
            $unconfirmed = ! $user->hasVerifiedEmail();
            $user->forceFill([
                'google_id' => $person['id'],
                ...($unconfirmed ? [
                    'email_verified_at' => now(),
                    'password' => Hash::make(Str::random(48)),
                    'remember_token' => Str::random(60),
                    'two_factor_secret' => null,
                    'two_factor_recovery_codes' => null,
                    'two_factor_confirmed_at' => null,
                ] : []),
            ])->save();
            if ($unconfirmed) {
                $this->devices->signOutEverywhere($user);
            }
        }

        // Two-step verification is asked for here as well
        if ($user->hasEnabledTwoFactorAuthentication()) {
            $request->session()->put(['login.id' => $user->getKey(), 'login.remember' => false]);
            TwoFactorAuthenticationChallenged::dispatch($user);

            return redirect()->route('two-factor.login');
        }

        $this->open($user, $request);

        return redirect()->intended(route('dashboard'));
    }

    private function open(User $user, Request $request): void
    {
        Auth::login($user);
        $request->session()->regenerate();
        $this->devices->registerOrTouch($user, $request, null, $request->session()->getId());
    }

    /** @return array{id: string, email: string, name: string, until: int}|null */
    private function newcomer(Request $request): ?array
    {
        $person = $request->session()->get(self::NEWCOMER);

        return is_array($person) && $person['until'] > now()->timestamp ? $person : null;
    }

    private function refuse(string $ar, string $en): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['google' => app()->getLocale() === 'ar' ? $ar : $en]);
    }
}
