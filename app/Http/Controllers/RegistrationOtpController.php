<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Notifications\SystemEventNotification;
use App\Services\ActivityLogger;
use App\Services\DeviceManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class RegistrationOtpController extends Controller
{
    public function __construct(private readonly DeviceManager $devices) {}

    public function normalizeSaudiPhone(string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        if (str_starts_with($digits, '966') && strlen($digits) === 12 && $digits[3] === '5') {
            return '+'.$digits;
        }

        if (str_starts_with($digits, '05') && strlen($digits) === 10) {
            return '+966'.substr($digits, 1);
        }

        if (str_starts_with($digits, '5') && strlen($digits) === 9) {
            return '+966'.$digits;
        }

        return null;
    }

    public function sendOtp(Request $request): JsonResponse
    {
        $isAr = app()->getLocale() === 'ar';

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $normalizedPhone = $this->normalizeSaudiPhone($data['phone']);
        if (! $normalizedPhone) {
            throw ValidationException::withMessages([
                'phone' => $isAr
                    ? 'يرجى إدخال رقم جوال سعودي صحيح (يبدأ بـ 05 أو 5 ويتكون من 9 أرقام بعد 966+).'
                    : 'Please enter a valid Saudi mobile number (e.g. 05XXXXXXXX or 5XXXXXXXX).',
            ]);
        }

        if (User::where('phone', $normalizedPhone)->exists()) {
            throw ValidationException::withMessages([
                'phone' => $isAr ? 'رقم الجوال مستخدم مسبقاً.' : 'This phone number is already registered.',
            ]);
        }

        $email = strtolower(trim($data['email']));
        $throttleKey = 'reg-otp:'.$email.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return response()->json([
                'message' => $isAr
                    ? "تم تجاوز عدد المحاولات. يرجى الانتظار {$seconds} ثانية."
                    : "Too many attempts. Please wait {$seconds} seconds.",
            ], 429);
        }

        RateLimiter::hit($throttleKey, 600);

        $code = (string) random_int(100000, 999999);

        DB::table('email_registration_otps')->where('email', $email)->delete();
        DB::table('email_registration_otps')->insert([
            'email' => $email,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10),
            'created_at' => now(),
        ]);

        Notification::route('mail', $email)->notify(new SystemEventNotification(
            actionKey: 'auth.registration_otp',
            subjectLine: $isAr ? "[معلم الحاسب] رمز التحقق لإكمال التسجيل: {$code}" : "[Computer Teacher] Your Registration OTP: {$code}",
            titleLine: $isAr ? 'رمز التحقق من البريد الإلكتروني' : 'Email Verification Code (OTP)',
            bodyLine: $isAr
                ? "استخدم الرمز التالي لإكمال إنشاء حسابك في منصة معلم الحاسب (صالح لمدة 10 دقائق): {$code}"
                : "Use the following code to complete your registration on Computer Teacher (valid for 10 minutes): {$code}",
            details: [
                $isAr ? 'رمز التحقق (OTP)' : 'OTP Code' => $code,
                $isAr ? 'الصلاحية' : 'Expires In' => $isAr ? '10 دقائق' : '10 minutes',
            ],
            actionUrl: null,
            actionText: null,
            localeCode: $isAr ? 'ar' : 'en',
        ));

        return response()->json([
            'ok' => true,
            'message' => $isAr
                ? 'تم إرسال رمز التحقق (OTP) إلى بريدك الإلكتروني.'
                : 'Verification code (OTP) has been sent to your email.',
            'normalized_phone' => $normalizedPhone,
            'expires_in' => 600,
        ]);
    }

    public function verifyAndRegister(Request $request): RedirectResponse
    {
        $isAr = app()->getLocale() === 'ar';

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'otp' => ['required', 'digits:6'],
        ]);

        $normalizedPhone = $this->normalizeSaudiPhone($data['phone']);
        if (! $normalizedPhone || User::where('phone', $normalizedPhone)->exists()) {
            throw ValidationException::withMessages([
                'phone' => $isAr ? 'رقم الجوال السعودي غير صحيح أو مستخدم مسبقاً.' : 'Invalid or already used Saudi phone number.',
            ]);
        }

        $email = strtolower(trim($data['email']));
        $record = DB::table('email_registration_otps')
            ->where('email', $email)
            ->latest('id')
            ->first();

        if (! $record || now()->greaterThan($record->expires_at)) {
            throw ValidationException::withMessages([
                'otp' => $isAr ? 'انتهت صلاحية رمز التحقق. يرجى طلب رمز جديد.' : 'Verification code has expired. Please request a new one.',
            ]);
        }

        if ($record->attempts >= 5) {
            DB::table('email_registration_otps')->where('id', $record->id)->delete();

            throw ValidationException::withMessages([
                'otp' => $isAr ? 'تم تجاوز الحد الأقصى للمحاولات. يرجى طلب رمز جديد.' : 'Too many invalid attempts. Please request a new code.',
            ]);
        }

        if (! Hash::check($data['otp'], $record->code_hash)) {
            DB::table('email_registration_otps')->where('id', $record->id)->increment('attempts');

            throw ValidationException::withMessages([
                'otp' => $isAr ? 'رمز التحقق غير صحيح.' : 'The verification code is incorrect.',
            ]);
        }

        // OTP verified! Now create the user in the database.
        $teacherRoleId = Role::where('slug', Role::TEACHER)->value('id');

        $user = DB::transaction(function () use ($data, $email, $normalizedPhone, $teacherRoleId, $record) {
            $created = User::create([
                'role_id' => $teacherRoleId,
                'name' => $data['name'],
                'email' => $email,
                'phone' => $normalizedPhone,
                'password' => Hash::make($data['password']),
                'is_active' => true,
                'max_devices' => 2,
                'last_login_at' => now(),
                'last_login_ip' => request()->ip(),
            ]);

            $created->forceFill(['email_verified_at' => now()])->save();

            DB::table('email_registration_otps')->where('id', $record->id)->delete();

            return $created;
        });

        Auth::login($user);
        $request->session()->regenerate();
        $this->devices->registerOrTouch($user, $request, null, $request->session()->getId());

        ActivityLogger::log(
            category: 'auth',
            action: 'auth.registered',
            description: "Verified OTP & registered user {$user->email} ({$user->phone})",
            actor: $user,
            target: $user,
            metadata: ['phone' => $user->phone],
            request: $request,
        );

        return redirect()->route('dashboard');
    }
}
