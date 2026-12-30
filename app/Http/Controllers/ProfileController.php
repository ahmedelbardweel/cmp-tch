<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Models\UserDevice;
use App\Notifications\SystemEventNotification;
use App\Services\ActivityLogger;
use App\Services\DeviceManager;
use App\Services\MailOutbox;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Fortify;

class ProfileController extends Controller
{
    public function __construct(private readonly DeviceManager $devices) {}

    public function show(Request $request): Response
    {
        $user = $request->user();
        $twoFactorEnabled = ! is_null($user->two_factor_secret);
        $twoFactorConfirmed = ! is_null($user->two_factor_confirmed_at);

        // Recovery codes are shown once, right after they are created, and not on every visit.
        $showCodes = $twoFactorEnabled && in_array($request->session()->get('status'), [
            Fortify::TWO_FACTOR_AUTHENTICATION_CONFIRMED,
            Fortify::RECOVERY_CODES_GENERATED,
        ], true);

        return Inertia::render('Profile/Show', [
            'twoFactor' => [
                'enabled' => $twoFactorEnabled,
                'confirmed' => $twoFactorConfirmed,
                'qrCodeSvg' => $twoFactorEnabled && ! $twoFactorConfirmed ? $user->twoFactorQrCodeSvg() : null,
                'recoveryCodes' => $showCodes ? $user->recoveryCodes() : [],
            ],
            'devices' => $user->devices()->latest('last_used_at')->get(),
            'replacementsLeft' => $this->devices->replacementsLeft($user),
            'recentLogs' => ActivityLog::where('actor_id', $user->id)->latest('created_at')->limit(10)->get(['id', 'category', 'description', 'created_at']),
            'currentDeviceId' => $request->attributes->get('current_device')?->id,
        ]);
    }

    public function remoteLogoutOwnDevice(Request $request, UserDevice $device): RedirectResponse
    {
        abort_unless($device->user_id === $request->user()->id, 403);

        // Signing out the current device is what the normal log out does.
        if ($request->attributes->get('current_device')?->is($device)) {
            return back()->with('error', app()->getLocale() === 'ar'
                ? 'هذا هو جهازك الحالي. استخدم زر تسجيل الخروج.'
                : 'This is your current device. Use the log out button.');
        }

        $this->devices->remoteLogout($device, $request->user(), $request);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم تسجيل الخروج من الجهاز بنجاح.' : 'Device signed out.');
    }

    public function logoutOtherDevices(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->devices->signOutEverywhere($user, $request);

        ActivityLogger::log(
            category: 'devices',
            action: 'device.remote_logout',
            description: "Signed out all other devices ({$user->email})",
            actor: $user,
            target: $user,
            request: $request,
        );

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم تسجيل الخروج من كل أجهزتك الأخرى.'
            : 'All your other devices were signed out.');
    }

    public function renameOwnDevice(Request $request, UserDevice $device): RedirectResponse
    {
        abort_unless($device->user_id === $request->user()->id, 403);

        $data = $request->validate(['device_name' => ['required', 'string', 'max:60']]);
        $device->update($data);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم تغيير اسم الجهاز.' : 'Device renamed.');
    }

    public function removeOwnDevice(Request $request, UserDevice $device): RedirectResponse
    {
        abort_unless($device->user_id === $request->user()->id, 403);

        $isAr = app()->getLocale() === 'ar';
        if ($request->attributes->get('current_device')?->is($device)) {
            return back()->with('error', $isAr ? 'لا يمكنك إزالة الجهاز الذي تستخدمه الآن.' : 'You cannot remove the device you are using.');
        }

        $result = $this->devices->replaceOwn($request->user(), $device, null, $request);

        return $result['ok']
            ? back()->with('success', $isAr ? 'تمت إزالة الجهاز، ويمكنك الدخول من جهاز جديد مكانه.' : 'Device removed. You can sign in from a new one.')
            : back()->with('error', $result['message']);
    }

    /** Man or woman: decides which wording of the files this person sees */
    public function updateGender(Request $request): RedirectResponse
    {
        $data = $request->validate(['gender' => ['required', 'in:'.implode(',', User::GENDERS)]]);
        if (User::gendersReady()) {
            $request->user()->forceFill($data)->save();
        }

        return back()->with('success', app()->getLocale() !== 'ar' ? 'Saved. Files now appear in your wording.'
            : ($data['gender'] === 'female' ? 'تم الحفظ. ستظهر لكِ الملفات بصيغة المعلمة.' : 'تم الحفظ. ستظهر لك الملفات بصيغة المعلم.'));
    }

    public function updateNotifications(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email_notifications_enabled' => ['required', 'boolean'],
        ]);

        $request->user()->update([
            'email_notifications_enabled' => $data['email_notifications_enabled'],
        ]);

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم تحديث تفضيلات إشعارات البريد الإلكتروني.'
            : 'Email notification preferences updated.');
    }

    public function sendTestNotification(Request $request): RedirectResponse
    {
        $isAr = app()->getLocale() === 'ar';

        $sent = app(MailOutbox::class)->sendNow($request->user(), new SystemEventNotification(
            actionKey: 'system.test_email',
            subjectLine: $isAr ? 'رسالة تجريبية' : 'Test message',
            titleLine: $isAr ? 'البريد يعمل' : 'Email is working',
            bodyLine: $isAr
                ? 'هذه رسالة تجريبية طلبتها من ملفك الشخصي. ستصلك إشعارات حسابك على هذا البريد.'
                : 'This is the test message you asked for in your profile. Your account notifications will arrive at this address.',
            actionUrl: url('/profile'),
            actionText: $isAr ? 'فتح ملفي الشخصي' : 'Open my profile',
            localeCode: $isAr ? 'ar' : 'en',
        ));

        if (! $sent) {
            return back()->with('error', $isAr ? 'تعذر إرسال البريد الآن. حاول بعد قليل.' : 'The email could not be sent right now. Try again shortly.');
        }

        return back()->with('success', $isAr
            ? 'تم إرسال إشعار تجريبي إلى بريدك الإلكتروني.'
            : 'Test notification email has been sent.');
    }
}
