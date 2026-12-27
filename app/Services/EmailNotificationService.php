<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use App\Models\UserDevice;
use App\Notifications\SystemEventNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/** Decides who hears about an activity by email, and what it says. */
class EmailNotificationService
{
    /**
     * Security-critical actions that should always notify the user even if general emails are toggled off.
     */
    private const CRITICAL_ACTIONS = [
        'auth.login_failed',
        'auth.password_changed',
        'auth.2fa_enabled',
        'auth.2fa_disabled',
        'user.deactivated',
        'user.deleted',
        'device.blocked',
        'device.rejected',
        'device.remote_logout',
        'device.replaced',
    ];

    /** Administrators hear about these as well, with their own wording (see "action:admin" in COPY). */
    private const ADMIN_ACTIONS = ['device.registered', 'device.limit_exceeded', 'role.permissions_updated', 'auth.registered'];

    /** Shown with the time and the address it came from, so that the owner can tell whether it was them. */
    private const SIGN_IN_ACTIONS = [
        'auth.login', 'auth.login_failed', 'auth.logout', 'auth.password_changed', 'auth.2fa_enabled', 'auth.2fa_disabled', 'device.registered', 'device.replaced',
    ];

    /**
     * An action that is not listed here sends no email.
     * action => [Arabic title, Arabic text, English title, English text]
     */
    private const COPY = [
        'auth.registered' => [
            'أهلًا بك في معلم الحاسب', 'حسابك جاهز. اختر صفوفك وموادك مرة واحدة، وستجد ملفاتها مرتبة حسب الدروس.',
            'Welcome to Computer Teacher', 'Your account is ready. Pick your grades and subjects once, and their files will be arranged by lesson.',
        ],
        'auth.registered:admin' => [
            'معلم جديد سجّل في المنصة', 'أكمل مستخدم جديد إنشاء حسابه.',
            'A new teacher signed up', 'A new user has finished creating an account.',
        ],
        'auth.login' => [
            'دخول جديد إلى حسابك', 'تم الدخول إلى حسابك الآن. إن لم تكن أنت، فغيّر كلمة المرور فورًا.',
            'New sign-in to your account', 'Someone just signed in to your account. If it was not you, change your password now.',
        ],
        'auth.login_failed' => [
            'محاولة دخول غير ناجحة', 'حاول شخص الدخول إلى حسابك ولم ينجح. إن كنت أنت فتجاهل الرسالة، وإلا فغيّر كلمة المرور.',
            'Failed sign-in attempt', 'Someone tried to sign in to your account and failed. If it was you, ignore this message. Otherwise change your password.',
        ],
        'auth.logout' => [
            'تم تسجيل الخروج', 'سجّلت خروجك من حسابك في معلم الحاسب.',
            'You signed out', 'You signed out of your Computer Teacher account.',
        ],
        'auth.password_changed' => [
            'تغيّرت كلمة المرور', 'تم تغيير كلمة مرور حسابك. إن لم تكن أنت، فاستعد حسابك فورًا من «نسيت كلمة المرور» في صفحة الدخول.',
            'Your password was changed', 'The password of your account was changed. If it was not you, recover your account now with "Forgot password" on the sign-in page.',
        ],
        'auth.2fa_enabled' => [
            'تم تفعيل التحقق بخطوتين', 'سيُطلب منك رمز إضافي عند كل دخول. احتفظ برموز الاسترداد في مكان آمن.',
            'Two-step verification is on', 'You will be asked for an extra code at every sign-in. Keep your recovery codes somewhere safe.',
        ],
        'auth.2fa_disabled' => [
            'تم إيقاف التحقق بخطوتين', 'أصبح الدخول إلى حسابك بكلمة المرور فقط. إن لم تكن أنت، فغيّر كلمة المرور وأعد تفعيله.',
            'Two-step verification is off', 'Your account now opens with the password alone. If it was not you, change your password and turn it on again.',
        ],
        'user.created' => [
            'حسابك في معلم الحاسب جاهز', 'أنشأت إدارة المنصة حسابًا لك. ادخل ببريدك هذا وكلمة المرور التي أعطتك إياها الإدارة، أو اختر «نسيت كلمة المرور» لتعيين كلمة جديدة.',
            'Your account is ready', 'The site administration created an account for you. Sign in with this email and the password you were given, or choose "Forgot password" to set a new one.',
        ],
        'user.updated' => [
            'تحدّثت بيانات حسابك', 'عدّلت إدارة المنصة بيانات حسابك. راجعها من ملفك الشخصي.',
            'Your account details changed', 'The site administration updated your account details. You can review them in your profile.',
        ],
        'user.activated' => [
            'حسابك مفعّل الآن', 'يمكنك الدخول واستخدام المنصة.',
            'Your account is active', 'You can now sign in and use the platform.',
        ],
        'user.deactivated' => [
            'تم إيقاف حسابك', 'أوقفت إدارة المنصة حسابك، ولن تتمكن من الدخول. للاستفسار تواصل معنا من صفحة الموقع الرئيسية.',
            'Your account was deactivated', 'The site administration deactivated your account, so you cannot sign in. For questions, contact us from the home page.',
        ],
        'user.deleted' => [
            'تم حذف حسابك', 'حُذف حسابك من منصة معلم الحاسب. إن كان ذلك خطأ فتواصل معنا من صفحة الموقع الرئيسية.',
            'Your account was deleted', 'Your account was removed from Computer Teacher. If this is a mistake, contact us from the home page.',
        ],
        'user.role_assigned' => [
            'تغيّر دورك في المنصة', 'عدّلت إدارة المنصة دور حسابك، وقد تتغير الصفحات التي تظهر لك.',
            'Your role changed', 'The site administration changed the role of your account. The pages you see may change.',
        ],
        'permissions.updated' => [
            'تغيّرت صلاحيات حسابك', 'عدّلت إدارة المنصة صلاحياتك، وقد تتغير الصفحات التي تظهر لك.',
            'Your permissions changed', 'The site administration changed your permissions. The pages you see may change.',
        ],
        'role.permissions_updated' => [
            'تغيّرت صلاحيات أحد الأدوار', 'عُدّلت صلاحيات دور في المنصة، وتسري على كل من يحمله.',
            'The permissions of a role changed', 'The permissions of a role were changed. This affects everyone who has it.',
        ],
        'device.registered' => [
            'دخول من جهاز جديد', 'تم الدخول إلى حسابك من جهاز لم يُستخدم من قبل. إن لم تكن أنت، فأزل الجهاز وغيّر كلمة المرور.',
            'Sign-in from a new device', 'Your account was opened on a device it had not been used on before. If it was not you, remove the device and change your password.',
        ],
        'device.registered:pending' => [
            'جهازك الجديد بانتظار الموافقة', 'سجّلت الدخول من جهاز جديد ولم يُعتمد بعد. افتح المنصة منه لاستبداله بأحد أجهزتك، أو انتظر موافقة إدارة المنصة. إن لم تكن أنت، فغيّر كلمة المرور.',
            'Your new device is waiting for approval', 'You signed in from a new device that is not approved yet. Open the platform on it to swap it for one of your devices, or wait for the site administration to approve it. If it was not you, change your password.',
        ],
        'device.registered:admin' => [
            'جهاز جديد على حساب معلم', 'دخل مستخدم من جهاز جديد. راجع صفحة الأجهزة إن كان يحتاج موافقة.',
            'New device on a user account', 'A user signed in from a new device. Check the devices page if it needs approval.',
        ],
        'device.approved' => [
            'تم اعتماد جهازك', 'يمكنك الآن استخدام المنصة من هذا الجهاز.',
            'Your device was approved', 'You can now use the platform on this device.',
        ],
        'device.rejected' => [
            'لم يُعتمد جهازك', 'لم توافق إدارة المنصة على هذا الجهاز. استخدم أحد أجهزتك المعتمدة أو تواصل معنا.',
            'Your device was not approved', 'The site administration did not approve this device. Use one of your approved devices or contact us.',
        ],
        'device.blocked' => [
            'تم حظر جهاز على حسابك', 'حظرت إدارة المنصة أحد أجهزتك وأنهت جلسته.',
            'A device was blocked', 'The site administration blocked one of your devices and signed it out.',
        ],
        'device.revoked' => [
            'أُلغي اعتماد أحد أجهزتك', 'لم يعد بإمكان هذا الجهاز فتح حسابك حتى تعتمده إدارة المنصة من جديد.',
            'A device lost its approval', 'This device cannot open your account until the site administration approves it again.',
        ],
        'device.deleted' => [
            'أُزيل أحد أجهزتك', 'أزالت إدارة المنصة هذا الجهاز من حسابك. يمكنك تسجيل الدخول منه من جديد.',
            'A device was removed', 'The site administration removed this device from your account. You can sign in from it again.',
        ],
        'device.remote_logout' => [
            'تم تسجيل خروج جهاز من حسابك', 'أُنهيت جلسة حسابك على جهاز آخر. إن لم تطلب ذلك، فغيّر كلمة المرور.',
            'A device was signed out', 'Your account was signed out on another device. If you did not ask for this, change your password.',
        ],
        'device.replaced' => [
            'تغيّرت أجهزة حسابك', 'أُزيل أحد أجهزتك أو استُبدل بجهاز جديد. إن لم تكن أنت، فغيّر كلمة المرور فورًا.',
            'Your devices changed', 'One of your devices was removed or replaced with a new one. If it was not you, change your password now.',
        ],
        'device.limit_updated' => [
            'تغيّر عدد أجهزتك المسموح بها', 'عدّلت إدارة المنصة عدد الأجهزة التي يمكنك استخدام حسابك عليها.',
            'Your device limit changed', 'The site administration changed how many devices you can use your account on.',
        ],
        'device.limit_exceeded' => [
            'وصلت إلى حد الأجهزة', 'لا يمكن إضافة جهاز جديد قبل إزالة أحد أجهزتك الحالية.',
            'You reached your device limit', 'A new device cannot be added until you remove one of your current ones.',
        ],
        'device.limit_exceeded:admin' => [
            'مستخدم وصل إلى حد الأجهزة', 'تعذر اعتماد جهاز جديد لأن صاحب الحساب بلغ العدد المسموح به.',
            'A user reached the device limit', 'A new device could not be approved because its owner has no free place left.',
        ],
        'subscription.created' => [
            'اشتراكك مفعّل', 'شكرًا لاشتراكك. كل ملفات باقتك متاحة لك الآن.',
            'Your subscription is active', 'Thank you for subscribing. All the files in your plan are available now.',
        ],
        'subscription.cancelled' => [
            'أُلغي اشتراكك', 'توقف اشتراكك في معلم الحاسب. يمكنك الاشتراك من جديد في أي وقت.',
            'Your subscription was cancelled', 'Your Computer Teacher subscription has ended. You can subscribe again at any time.',
        ],
        'finance.refunded' => [
            'تم استرداد المبلغ', 'أعدنا مبلغ عمليتك. قد يحتاج ظهوره في حسابك البنكي عدة أيام عمل.',
            'Your payment was refunded', 'We returned the amount of your payment. It may take a few working days to appear in your bank account.',
        ],
        'finance.invoice_paid' => [
            'تم سداد فاتورتك', 'استلمنا المبلغ، وفاتورتك مسددة.',
            'Your invoice is paid', 'We received the payment and your invoice is settled.',
        ],
        'finance.payment_failed' => [
            'لم تكتمل عملية الدفع', 'لم يُفعّل اشتراكك لأن الدفع لم يكتمل. يمكنك المحاولة من جديد.',
            'The payment did not go through', 'Your subscription was not activated because the payment was not completed. You can try again.',
        ],
        'payment_gateway.updated' => [
            'تغيّرت إعدادات الدفع', 'عُدّلت بيانات بوابة الدفع من حسابك. إن لم تكن أنت، فراجعها وغيّر كلمة المرور فورًا.',
            'Payment settings changed', 'The payment gateway settings were changed from your account. If it was not you, review them and change your password now.',
        ],
    ];

    public static function notifyForActivity(
        ActivityLog $log,
        ?User $actor = null,
        ?Model $target = null,
        array $metadata = [],
    ): void {
        if (! isset(self::COPY[$log->action])) {
            return;
        }

        try {
            foreach (self::recipients($log->action, $actor, $target) as $recipient) {
                if (self::wants($recipient, $log->action, $actor)) {
                    app(MailOutbox::class)->queue([$recipient], self::message($log, $recipient, $actor, $target, $metadata));
                }
            }

            // The account is gone by now, so only its address is left to write to
            if ($log->action === 'user.deleted' && ! empty($metadata['deleted_email'])) {
                app(MailOutbox::class)->queue(
                    [Notification::route('mail', $metadata['deleted_email'])],
                    self::message($log, null, $actor, $target, $metadata),
                );
            }
        } catch (\Throwable $e) {
            Log::warning('Email notification dispatch failed', [
                'action' => $log->action,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private static function wants(User $recipient, string $action, ?User $actor): bool
    {
        if (! $recipient->email || (! in_array($action, self::CRITICAL_ACTIONS, true) && ! ($recipient->email_notifications_enabled ?? true))) {
            return false;
        }

        // Someone who has just signed up gets one welcome, not also a sign-in and a new device
        if ($actor?->wasRecentlyCreated && in_array($action, ['auth.login', 'device.registered'], true)) {
            return false;
        }

        // Signing in on a new device is one event to its owner, so it is one message
        if ($action === 'device.registered' && $recipient->is($actor)) {
            request()->attributes->set('new_device_told', $recipient->id);
        }
        if ($action === 'auth.login' && request()->attributes->get('new_device_told') === $recipient->id) {
            return false;
        }

        // One warning per quarter hour, so that guessing a password cannot flood the owner's inbox.
        return $action !== 'auth.login_failed' || Cache::add("login-failed-mail:{$recipient->id}", true, now()->addMinutes(15));
    }

    /**
     * @return array<int, User>
     */
    private static function recipients(string $action, ?User $actor, ?Model $target): array
    {
        if ($action === 'user.deleted') {
            return [];
        }

        $affected = match (true) {
            $target instanceof User => $target,
            $target instanceof UserDevice => $target->user,
            default => $actor,
        };
        $users = $affected ? [$affected->id => $affected] : [];

        if (in_array($action, self::ADMIN_ACTIONS, true)) {
            $users += User::whereHas('role', fn ($q) => $q->where('slug', Role::ADMIN))
                ->where('is_active', true)
                ->get()
                ->keyBy('id')
                ->all();
        }

        return $users;
    }

    private static function message(ActivityLog $log, ?User $recipient, ?User $actor, ?Model $target, array $metadata): SystemEventNotification
    {
        $action = $log->action;
        $owner = $target instanceof UserDevice ? $target->user : ($target instanceof User ? $target : $actor);
        $aboutSomeoneElse = $recipient && $owner && ! $recipient->is($owner) && isset(self::COPY["{$action}:admin"]);
        $isPending = $action === 'device.registered' && ($metadata['status'] ?? null) === UserDevice::STATUS_PENDING;

        $copy = self::COPY[match (true) {
            $aboutSomeoneElse => "{$action}:admin",
            $isPending => "{$action}:pending",
            default => $action,
        }];

        $locale = $recipient ? $recipient->mailLocale() : app()->getLocale();
        $isAr = $locale !== 'en';
        [$path, $buttonAr, $buttonEn] = self::link($action, (bool) $aboutSomeoneElse);

        return new SystemEventNotification(
            actionKey: $action,
            subjectLine: $copy[$isAr ? 0 : 2],
            titleLine: $copy[$isAr ? 0 : 2],
            bodyLine: $copy[$isAr ? 1 : 3],
            details: self::details($log, $aboutSomeoneElse ? $owner : null, $target, $metadata, $isAr),
            actionUrl: url($path),
            actionText: $isAr ? $buttonAr : $buttonEn,
            localeCode: $isAr ? 'ar' : 'en',
            optional: ! in_array($action, self::CRITICAL_ACTIONS, true),
        );
    }

    /**
     * Facts that help the reader. Staff names, addresses and internal action names stay out of it.
     *
     * @return array<string, string>
     */
    private static function details(ActivityLog $log, ?User $person, ?Model $target, array $metadata, bool $isAr): array
    {
        $amount = $metadata['amount'] ?? $metadata['final_price'] ?? null;
        $isLimit = $log->action === 'device.limit_updated';

        return array_filter([
            $isAr ? 'المستخدم' : 'User' => $person ? "{$person->name} ({$person->email})" : null,
            $isAr ? 'الجهاز' : 'Device' => $target instanceof UserDevice ? $target->device_name : ($metadata['new_device'] ?? $metadata['old_device'] ?? null),
            $isAr ? 'العدد الجديد' : 'New limit' => $isLimit ? (string) ($metadata['to'] ?? '') : null,
            $isAr ? 'رقم الفاتورة' : 'Invoice' => $metadata['invoice_number'] ?? null,
            $isAr ? 'رقم العملية' : 'Reference' => $metadata['reference'] ?? null,
            $isAr ? 'المبلغ' : 'Amount' => $amount ? number_format((float) $amount, 2).($isAr ? ' ريال' : ' SAR') : null,
            $isAr ? 'الوقت' : 'Time' => now('Asia/Riyadh')->format('Y-m-d H:i'),
            $isAr ? 'عنوان الإنترنت (IP)' : 'IP address' => in_array($log->action, self::SIGN_IN_ACTIONS, true) ? $log->ip_address : null,
        ]);
    }

    /** @return array{string, string, string} a page the reader is allowed to open, and its button */
    private static function link(string $action, bool $forAdmin): array
    {
        return match (true) {
            $action === 'auth.registered' => $forAdmin ? ['/users', 'فتح المستخدمين', 'Open users'] : ['/dashboard', 'ابدأ الآن', 'Get started'],
            $action === 'auth.password_changed' => ['/login', 'فتح صفحة الدخول', 'Open the sign-in page'],
            in_array($action, ['user.created', 'user.activated'], true) => ['/login', 'تسجيل الدخول', 'Sign in'],
            in_array($action, ['user.deactivated', 'user.deleted'], true) => ['/', 'فتح الموقع', 'Open the site'],
            in_array($action, ['user.role_assigned', 'permissions.updated', 'auth.logout', 'device.approved'], true) => ['/dashboard', 'فتح المنصة', 'Open the platform'],
            $action === 'role.permissions_updated' => ['/roles', 'فتح الأدوار', 'Open roles'],
            $action === 'payment_gateway.updated' => ['/payment-gateways', 'مراجعة إعدادات الدفع', 'Review payment settings'],
            $action === 'finance.payment_failed' => ['/subscriptions', 'المحاولة من جديد', 'Try again'],
            in_array($action, ['subscription.created', 'subscription.cancelled', 'finance.refunded', 'finance.invoice_paid'], true) => ['/subscriptions/history', 'عرض اشتراكاتي', 'View my subscriptions'],
            str_starts_with($action, 'device.') && $forAdmin => ['/devices', 'فتح الأجهزة', 'Open devices'],
            default => ['/profile', 'مراجعة حسابي', 'Review my account'],
        };
    }
}
