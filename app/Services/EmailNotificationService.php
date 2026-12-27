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

    public static function notifyForActivity(
        ActivityLog $log,
        ?User $actor = null,
        ?Model $target = null,
        array $metadata = [],
    ): void {
        try {
            $locale = app()->getLocale() === 'en' ? 'en' : 'ar';
            $isAr = $locale === 'ar';

            $subjectMap = self::eventCopy($log->action, $log->description, $isAr);
            $details = self::buildDetails($log, $actor, $metadata, $isAr);

            $recipients = self::resolveRecipients($log->action, $actor, $target, $metadata);

            foreach ($recipients as $recipient) {
                if (! $recipient instanceof User || empty($recipient->email)) {
                    continue;
                }

                $isCritical = in_array($log->action, self::CRITICAL_ACTIONS, true);
                if (! $isCritical && ! ($recipient->email_notifications_enabled ?? true)) {
                    continue;
                }

                // One warning per quarter hour, so that guessing a password cannot flood the owner's inbox.
                if ($log->action === 'auth.login_failed' && ! Cache::add("login-failed-mail:{$recipient->id}", true, now()->addMinutes(15))) {
                    continue;
                }

                self::sendLater($log->action, fn () => $recipient->notify(new SystemEventNotification(
                    actionKey: $log->action,
                    subjectLine: ($isAr ? '[معلم الحاسب] ' : '[Computer Teacher] ').$subjectMap['subject'],
                    titleLine: $subjectMap['title'],
                    bodyLine: $subjectMap['body'],
                    details: $details,
                    actionUrl: self::resolveActionUrl($log->category),
                    actionText: $isAr ? 'فتح المنصة' : 'Open Platform',
                    localeCode: $locale,
                )));
            }

            // If user was deleted and target is no longer present, still notify the deleted email address if provided.
            if ($log->action === 'user.deleted' && ! empty($metadata['deleted_email'])) {
                self::sendLater($log->action, fn () => Notification::route('mail', $metadata['deleted_email'])->notify(new SystemEventNotification(
                    actionKey: $log->action,
                    subjectLine: ($isAr ? '[معلم الحاسب] ' : '[Computer Teacher] ').$subjectMap['subject'],
                    titleLine: $subjectMap['title'],
                    bodyLine: $subjectMap['body'],
                    details: $details,
                    actionUrl: url('/'),
                    actionText: $isAr ? 'زيارة الموقع' : 'Visit Site',
                    localeCode: $locale,
                )));
            }
        } catch (\Throwable $e) {
            Log::warning('Email notification dispatch failed', [
                'action' => $log->action,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /** Send once the response is on its way, so slow mail servers do not hold up the page. */
    private static function sendLater(string $action, callable $send): void
    {
        defer(function () use ($action, $send) {
            try {
                $send();
            } catch (\Throwable $e) {
                Log::warning('Email notification delivery failed', ['action' => $action, 'error' => $e->getMessage()]);
            }
        })->always();
    }

    /**
     * @return list<User>
     */
    private static function resolveRecipients(string $action, ?User $actor, ?Model $target, array $metadata): array
    {
        $users = [];

        $add = static function (?User $user) use (&$users): void {
            if ($user && ! isset($users[$user->id])) {
                $users[$user->id] = $user;
            }
        };

        // Resolve primary affected user
        if ($target instanceof User) {
            $add($target);
        } elseif ($target instanceof UserDevice) {
            $add($target->user);
        } elseif ($actor instanceof User) {
            $add($actor);
        }

        // Notify admins for administrative/security events & pending device approvals
        $notifyAdmins = in_array($action, [
            'device.registered',
            'device.limit_exceeded',
            'role.permissions_updated',
            'auth.registered',
        ], true);

        if ($notifyAdmins) {
            $admins = User::whereHas('role', fn ($q) => $q->where('slug', Role::ADMIN))
                ->where('is_active', true)
                ->get();

            foreach ($admins as $admin) {
                $add($admin);
            }
        }

        return array_values($users);
    }

    /**
     * @return array{subject: string, title: string, body: string}
     */
    private static function eventCopy(string $action, string $fallbackDescription, bool $isAr): array
    {
        $map = [
            'auth.registered' => $isAr
                ? ['subject' => 'إنشاء حساب جديد', 'title' => 'مرحباً بك في معلم الحاسب', 'body' => 'تم إنشاء حساب جديد على المنصة بنجاح.']
                : ['subject' => 'New Account Registered', 'title' => 'Welcome to Computer Teacher', 'body' => 'A new account has been registered on the platform.'],
            'auth.login' => $isAr
                ? ['subject' => 'تسجيل دخول جديد إلى حسابك', 'title' => 'تم تسجيل الدخول بنجاح', 'body' => 'نود إعلامك بأنه تم تسجيل الدخول إلى حسابك. إذا لم تكن أنت، يرجى تغيير كلمة المرور فوراً.']
                : ['subject' => 'New Sign-In to Your Account', 'title' => 'Successful Sign-In', 'body' => 'A new sign-in to your account was detected. If this was not you, please change your password immediately.'],
            'auth.login_failed' => $isAr
                ? ['subject' => 'تنبيه أمني: محاولة دخول فاشلة', 'title' => 'محاولة تسجيل دخول فاشلة', 'body' => 'تم رصد محاولة دخول فاشلة على حسابك. يرجى التأكد من أمان كلمة المرور.']
                : ['subject' => 'Security Alert: Failed Login Attempt', 'title' => 'Failed Login Attempt', 'body' => 'A failed login attempt was detected on your account.'],
            'auth.logout' => $isAr
                ? ['subject' => 'تسجيل الخروج من الحساب', 'title' => 'تم تسجيل الخروج', 'body' => 'تم تسجيل الخروج من جلستك على منصة معلم الحاسب.']
                : ['subject' => 'Signed Out of Account', 'title' => 'Session Signed Out', 'body' => 'You have signed out of your session on Computer Teacher.'],
            'auth.password_changed' => $isAr
                ? ['subject' => 'تم تغيير كلمة المرور', 'title' => 'تحديث كلمة المرور', 'body' => 'تم تغيير كلمة المرور الخاصة بحسابك بنجاح.']
                : ['subject' => 'Password Changed', 'title' => 'Password Updated', 'body' => 'Your account password has been changed successfully.'],
            'auth.2fa_enabled' => $isAr
                ? ['subject' => 'تم تفعيل المصادقة الثنائية (2FA)', 'title' => 'تفعيل المصادقة الثنائية', 'body' => 'تم تفعيل المصادقة الثنائية لحماية حسابك.']
                : ['subject' => 'Two-Factor Authentication Enabled', 'title' => '2FA Enabled', 'body' => 'Two-factor authentication has been enabled on your account.'],
            'auth.2fa_disabled' => $isAr
                ? ['subject' => 'تم تعطيل المصادقة الثنائية (2FA)', 'title' => 'تعطيل المصادقة الثنائية', 'body' => 'تم تعطيل المصادقة الثنائية على حسابك.']
                : ['subject' => 'Two-Factor Authentication Disabled', 'title' => '2FA Disabled', 'body' => 'Two-factor authentication has been disabled on your account.'],
            'user.created' => $isAr
                ? ['subject' => 'تم إنشاء حسابك في معلم الحاسب', 'title' => 'حساب جديد جاهز', 'body' => 'قام مدير النظام بإنشاء حساب لك على منصة معلم الحاسب.']
                : ['subject' => 'Your Account Has Been Created', 'title' => 'Account Ready', 'body' => 'An administrator has created your account on Computer Teacher.'],
            'user.updated' => $isAr
                ? ['subject' => 'تحديث بيانات الحساب', 'title' => 'تم تعديل بيانات حسابك', 'body' => 'تم تحديث بيانات حسابك على منصة معلم الحاسب.']
                : ['subject' => 'Account Information Updated', 'title' => 'Profile Updated', 'body' => 'Your account information has been updated.'],
            'user.activated' => $isAr
                ? ['subject' => 'تم تفعيل حسابك', 'title' => 'الحساب نشط الآن', 'body' => 'تم تفعيل حسابك ويمكنك الآن تسجيل الدخول واستخدام المنصة.']
                : ['subject' => 'Account Activated', 'title' => 'Your Account Is Active', 'body' => 'Your account has been activated and you can now sign in.'],
            'user.deactivated' => $isAr
                ? ['subject' => 'تم تعطيل حسابك', 'title' => 'إشعار تعطيل الحساب', 'body' => 'تم تعطيل حسابك من قبل مدير النظام. يرجى التواصل مع الإدارة للمزيد من التفاصيل.']
                : ['subject' => 'Account Deactivated', 'title' => 'Account Deactivation Notice', 'body' => 'Your account has been deactivated by an administrator.'],
            'user.deleted' => $isAr
                ? ['subject' => 'تم حذف الحساب', 'title' => 'إشعار حذف الحساب', 'body' => 'تم حذف حسابك من منصة معلم الحاسب.']
                : ['subject' => 'Account Deleted', 'title' => 'Account Deletion Notice', 'body' => 'Your account has been removed from Computer Teacher.'],
            'user.role_assigned' => $isAr
                ? ['subject' => 'تحديث دور الحساب', 'title' => 'تم تعيين دور جديد لحسابك', 'body' => 'قام مدير النظام بتحديث الدور المرتبط بحسابك.']
                : ['subject' => 'Account Role Updated', 'title' => 'New Role Assigned', 'body' => 'An administrator has updated the role assigned to your account.'],
            'permissions.updated' => $isAr
                ? ['subject' => 'تحديث صلاحيات الحساب', 'title' => 'تغيير في الصلاحيات', 'body' => 'تم منح أو سحب صلاحيات على حسابك من قبل الإدارة.']
                : ['subject' => 'Account Permissions Updated', 'title' => 'Permissions Changed', 'body' => 'Your dynamic account permissions have been updated.'],
            'role.permissions_updated' => $isAr
                ? ['subject' => 'تحديث صلاحيات دور', 'title' => 'تعديل صلاحيات الأدوار', 'body' => 'تم تحديث صلاحيات أحد الأدوار في النظام.']
                : ['subject' => 'Role Permissions Updated', 'title' => 'Role Permissions Modified', 'body' => 'Permissions for a system role have been updated.'],
            'device.registered' => $isAr
                ? ['subject' => 'تسجيل جهاز جديد', 'title' => 'تم رصد جهاز جديد', 'body' => 'تم تسجيل جهاز جديد على الحساب وقد يتطلب موافقة الإدارة.']
                : ['subject' => 'New Device Registered', 'title' => 'New Device Detected', 'body' => 'A new device has been registered and may require administrator approval.'],
            'device.approved' => $isAr
                ? ['subject' => 'تم اعتماد جهازك', 'title' => 'الموافقة على الجهاز', 'body' => 'تمت الموافقة على جهازك ويمكنك الآن الوصول للمنصة.']
                : ['subject' => 'Device Approved', 'title' => 'Your Device Was Approved', 'body' => 'Your device has been approved for accessing the platform.'],
            'device.rejected' => $isAr
                ? ['subject' => 'تم رفض الجهاز', 'title' => 'رفض طلب الجهاز', 'body' => 'تم رفض اعتماد الجهاز من قبل مدير النظام.']
                : ['subject' => 'Device Rejected', 'title' => 'Device Request Rejected', 'body' => 'Your device approval request was rejected.'],
            'device.blocked' => $isAr
                ? ['subject' => 'تم حظر جهاز على حسابك', 'title' => 'حظر جهاز', 'body' => 'تم حظر أحد الأجهزة المسجلة وإنهاء جلساته.']
                : ['subject' => 'Device Blocked', 'title' => 'Device Has Been Blocked', 'body' => 'A registered device has been blocked and its sessions terminated.'],
            'device.revoked' => $isAr
                ? ['subject' => 'تم إلغاء اعتماد جهاز', 'title' => 'إلغاء اعتماد الجهاز', 'body' => 'تم إلغاء اعتماد أحد أجهزتك المسجلة.']
                : ['subject' => 'Device Approval Revoked', 'title' => 'Approval Revoked', 'body' => 'Approval for one of your devices has been revoked.'],
            'device.remote_logout' => $isAr
                ? ['subject' => 'تسجيل خروج عن بُعد', 'title' => 'إنهاء جلسة جهاز', 'body' => 'تم تنفيذ تسجيل خروج عن بُعد لأحد الأجهزة المرتبطة بحسابك.']
                : ['subject' => 'Remote Logout Executed', 'title' => 'Device Signed Out', 'body' => 'A remote logout was executed on one of your devices.'],
            'device.replaced' => $isAr
                ? ['subject' => 'تغيير في أجهزة حسابك', 'title' => 'تمت إزالة جهاز أو استبداله', 'body' => 'تمت إزالة أحد أجهزة حسابك أو استبداله بجهاز جديد. إذا لم تكن أنت، غيّر كلمة المرور فوراً.']
                : ['subject' => 'Your Devices Changed', 'title' => 'A Device Was Removed or Replaced', 'body' => 'One of your devices was removed or replaced with a new one. If this was not you, change your password immediately.'],
            'device.limit_updated' => $isAr
                ? ['subject' => 'تحديث عدد الأجهزة المسموح بها', 'title' => 'تعديل حد الأجهزة', 'body' => 'تم تحديث الحد الأقصى لعدد الأجهزة المسموح بها لحسابك.']
                : ['subject' => 'Allowed Device Limit Updated', 'title' => 'Device Limit Changed', 'body' => 'Your maximum allowed devices limit has been updated.'],
            'device.limit_exceeded' => $isAr
                ? ['subject' => 'تنبيه: تجاوز الحد الأقصى للأجهزة', 'title' => 'الحد الأقصى للأجهزة', 'body' => 'تعذر اعتماد جهاز جديد لبلوغ الحد الأقصى المسموح به.']
                : ['subject' => 'Notice: Device Limit Reached', 'title' => 'Maximum Devices Reached', 'body' => 'A new device could not be approved because the maximum device limit was reached.'],
            'subscription.created' => $isAr
                ? ['subject' => 'تم تفعيل اشتراكك بنجاح', 'title' => 'تأكيد الاشتراك الجديد', 'body' => 'تم تفعيل اشتراكك في منصة معلم الحاسب بنجاح.']
                : ['subject' => 'Subscription Activated', 'title' => 'Subscription Confirmation', 'body' => 'Your subscription on Computer Teacher is now active.'],
            'subscription.cancelled' => $isAr
                ? ['subject' => 'تم إلغاء الاشتراك', 'title' => 'إشعار إلغاء الاشتراك', 'body' => 'تم إلغاء اشتراكك النشط على منصة معلم الحاسب.']
                : ['subject' => 'Subscription Cancelled', 'title' => 'Subscription Cancellation', 'body' => 'Your active subscription on Computer Teacher has been cancelled.'],
            'finance.refunded' => $isAr
                ? ['subject' => 'تم تنفيذ استرداد مالي', 'title' => 'إشعار استرداد مبلغ', 'body' => 'تمت معالجة طلب الاسترداد المالي وإصدار إشعار دائن لفاتورتك.']
                : ['subject' => 'Refund Processed', 'title' => 'Payment Refunded', 'body' => 'A refund has been processed for your payment.'],
            'finance.invoice_paid' => $isAr
                ? ['subject' => 'تأكيد سداد الفاتورة', 'title' => 'تم تأكيد الدفع', 'body' => 'تم تأكيد سداد فاتورتك على منصة معلم الحاسب بنجاح.']
                : ['subject' => 'Invoice Paid', 'title' => 'Payment Confirmed', 'body' => 'Your invoice has been marked as paid.'],
        ];

        return $map[$action] ?? [
            'subject' => $isAr ? 'إشعار من النظام' : 'System Notification',
            'title' => $isAr ? 'تحديث جديد في النظام' : 'System Activity Update',
            'body' => $fallbackDescription,
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function buildDetails(ActivityLog $log, ?User $actor, array $metadata, bool $isAr): array
    {
        $details = [
            $isAr ? 'العملية' : 'Action' => $log->action,
            $isAr ? 'التفاصيل' : 'Details' => $log->description,
            $isAr ? 'عنوان IP' : 'IP Address' => $log->ip_address ?: '-',
            $isAr ? 'الوقت' : 'Timestamp' => now()->format('Y-m-d H:i:s'),
        ];

        if ($actor) {
            $details[$isAr ? 'المنفذ' : 'Triggered By'] = "{$actor->name} ({$actor->email})";
        }

        if (isset($metadata['to']) && isset($metadata['from'])) {
            $details[$isAr ? 'التغيير' : 'Change'] = "{$metadata['from']} → {$metadata['to']}";
        }

        return $details;
    }

    private static function resolveActionUrl(string $category): string
    {
        return match ($category) {
            'devices' => url('/devices'),
            'users' => url('/users'),
            'permissions' => url('/roles'),
            'subscriptions' => url('/subscriptions'),
            'finance' => url('/finance'),
            default => url('/dashboard'),
        };
    }
}
