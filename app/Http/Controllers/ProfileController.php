<?php

namespace App\Http\Controllers;

use App\Models\UserDevice;
use App\Notifications\SystemEventNotification;
use App\Services\DeviceManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function __construct(private readonly DeviceManager $devices) {}

    public function show(Request $request): Response
    {
        $user = $request->user();
        $twoFactorEnabled = ! is_null($user->two_factor_secret);
        $twoFactorConfirmed = ! is_null($user->two_factor_confirmed_at);

        return Inertia::render('Profile/Show', [
            'twoFactor' => [
                'enabled' => $twoFactorEnabled,
                'confirmed' => $twoFactorConfirmed,
                'qrCodeSvg' => $twoFactorEnabled ? $user->twoFactorQrCodeSvg() : null,
                'recoveryCodes' => $twoFactorEnabled ? json_decode(decrypt($user->two_factor_recovery_codes), true) : [],
            ],
            'devices' => $user->devices()->latest('last_used_at')->get(),
            'currentDeviceId' => $request->attributes->get('current_device')?->id,
        ]);
    }

    public function remoteLogoutOwnDevice(Request $request, UserDevice $device): RedirectResponse
    {
        abort_unless($device->user_id === $request->user()->id, 403);

        $this->devices->remoteLogout($device, $request->user(), $request);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم تسجيل الخروج من الجهاز بنجاح.' : 'Device signed out.');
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

        $request->user()->notify(new SystemEventNotification(
            actionKey: 'system.test_email',
            subjectLine: $isAr ? '[معلم الحاسب] رسالة تجريبية لنظام الإشعارات' : '[Computer Teacher] Test Email Notification',
            titleLine: $isAr ? 'نظام إشعارات البريد يعمل بنجاح' : 'Email Notification System Is Active',
            bodyLine: $isAr
                ? 'تم إرسال هذه الرسالة التجريبية للتأكد من عمل إشعارات البريد الإلكتروني لحسابك.'
                : 'This test email confirms that email notifications are properly configured for your account.',
            details: [
                $isAr ? 'المستخدم' : 'User' => $request->user()->email,
                $isAr ? 'الوقت' : 'Timestamp' => now()->format('Y-m-d H:i:s'),
            ],
            actionUrl: url('/profile'),
            actionText: $isAr ? 'العودة للملف الشخصي' : 'Back to Profile',
            localeCode: $isAr ? 'ar' : 'en',
        ));

        return back()->with('success', $isAr
            ? 'تم إرسال إشعار تجريبي إلى بريدك الإلكتروني.'
            : 'Test notification email has been sent.');
    }
}
