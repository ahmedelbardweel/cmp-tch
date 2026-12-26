<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';

const props = defineProps({
    twoFactor: Object,
    devices: Array,
    currentDeviceId: Number,
});

const page = usePage();
const { locale } = useLocale();
const user = page.props.auth.user;

const profileForm = useForm({
    name: user.name,
    email: user.email,
});

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const confirm2faForm = useForm({
    code: '',
});

const notifForm = useForm({
    email_notifications_enabled: user.email_notifications_enabled ?? true,
});

const updateNotifications = () => notifForm.put('/profile/notifications', { preserveScroll: true });
const sendTestEmail = () => router.post('/profile/notifications/test', {}, { preserveScroll: true });

const updateProfile = () => profileForm.put('/user/profile-information', { preserveScroll: true });

const updatePassword = () =>
    passwordForm.put('/user/password', {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
    });

const enableTwoFactor = () => router.post('/user/two-factor-authentication', {}, { preserveScroll: true });
const confirmTwoFactor = () =>
    confirm2faForm.post('/user/confirmed-two-factor-authentication', {
        preserveScroll: true,
        onSuccess: () => confirm2faForm.reset(),
    });
const disableTwoFactor = () => {
    const msg =
        locale.value === 'ar'
            ? 'هل أنت متأكد من تعطيل المصادقة الثنائية (2FA)؟ سيقلّ مستوى حماية حسابك.'
            : 'Are you sure you want to disable Two-Factor Authentication (2FA)?';
    if (confirm(msg)) {
        router.delete('/user/two-factor-authentication', { preserveScroll: true });
    }
};
const regenerateCodes = () => router.post('/user/two-factor-recovery-codes', {}, { preserveScroll: true });
const logoutDevice = (id) => router.post(`/profile/devices/${id}/logout`, {}, { preserveScroll: true });
</script>

<template>
    <Head :title="locale === 'ar' ? 'الملف الشخصي والأمان' : 'Profile & Security'" />

    <AppLayout :title="locale === 'ar' ? 'الملف الشخصي والأمان' : 'Profile & Security'">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-5">
            <!-- Profile Info -->
            <AppCard
                :title="locale === 'ar' ? 'البيانات الشخصية' : 'Profile Information'"
                :subtitle="locale === 'ar' ? 'حدّث اسمك وبريدك الإلكتروني المسجّل في المنصة' : 'Update your account name and email address'"
            >
                <form @submit.prevent="updateProfile" class="space-y-4">
                    <AppInput v-model="profileForm.name" :label="locale === 'ar' ? 'الاسم الكامل' : 'Full Name'" :error="profileForm.errors.name" required />
                    <AppInput v-model="profileForm.email" type="email" dir="ltr" :label="locale === 'ar' ? 'البريد الإلكتروني' : 'Email Address'" :error="profileForm.errors.email" required />
                    <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 pt-1">
                        <AppButton type="submit" variant="primary" :disabled="profileForm.processing" class="w-full sm:w-auto min-h-[44px]">
                            {{ profileForm.processing ? (locale === 'ar' ? 'جاري الحفظ...' : 'Saving...') : (locale === 'ar' ? 'حفظ التغييرات' : 'Save Changes') }}
                        </AppButton>
                        <span v-if="profileForm.recentlySuccessful" class="text-xs font-medium text-success">
                            {{ locale === 'ar' ? 'تم حفظ البيانات بنجاح.' : 'Profile saved.' }}
                        </span>
                    </div>
                </form>
            </AppCard>

            <!-- Change Password -->
            <AppCard
                :title="locale === 'ar' ? 'تغيير كلمة المرور' : 'Change Password'"
                :subtitle="locale === 'ar' ? 'استخدم كلمة مرور قوية لحماية حسابك' : 'Use a strong password to keep your account secure'"
            >
                <form @submit.prevent="updatePassword" class="space-y-4">
                    <AppInput v-model="passwordForm.current_password" type="password" :label="locale === 'ar' ? 'كلمة المرور الحالية' : 'Current Password'" :error="passwordForm.errors.current_password" required />
                    <AppInput v-model="passwordForm.password" type="password" :label="locale === 'ar' ? 'كلمة المرور الجديدة' : 'New Password'" :error="passwordForm.errors.password" required />
                    <AppInput v-model="passwordForm.password_confirmation" type="password" :label="locale === 'ar' ? 'تأكيد كلمة المرور الجديدة' : 'Confirm New Password'" :error="passwordForm.errors.password_confirmation" required />
                    <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 pt-1">
                        <AppButton type="submit" variant="primary" :disabled="passwordForm.processing" class="w-full sm:w-auto min-h-[44px]">
                            {{ passwordForm.processing ? (locale === 'ar' ? 'جاري التحديث...' : 'Updating...') : (locale === 'ar' ? 'تحديث كلمة المرور' : 'Update Password') }}
                        </AppButton>
                        <span v-if="passwordForm.recentlySuccessful" class="text-xs font-medium text-success">
                            {{ locale === 'ar' ? 'تم تحديث كلمة المرور بنجاح.' : 'Password updated.' }}
                        </span>
                    </div>
                </form>
            </AppCard>
        </div>

        <!-- Two-Factor Authentication -->
        <AppCard
            :title="locale === 'ar' ? 'المصادقة الثنائية (2FA)' : 'Two-Factor Authentication (2FA)'"
            :subtitle="locale === 'ar' ? 'حماية إضافية لحسابك باستخدام تطبيق المصادقة عند كل تسجيل دخول' : 'Add extra security using an authenticator app on sign in'"
        >
            <div class="space-y-4">
                <div class="p-3.5 rounded-[5px] border border-border bg-canvas flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-sm font-semibold text-ink">{{ locale === 'ar' ? 'الحالة الحالية:' : 'Current Status:' }}</span>
                            <AppBadge :variant="twoFactor.confirmed ? 'success' : twoFactor.enabled ? 'accent' : 'neutral'">
                                {{
                                    twoFactor.confirmed
                                        ? (locale === 'ar' ? 'مفعلة ومؤكدة' : 'Enabled & Confirmed')
                                        : twoFactor.enabled
                                          ? (locale === 'ar' ? 'بانتظار التأكيد' : 'Pending Confirmation')
                                          : (locale === 'ar' ? 'غير مفعلة' : 'Disabled')
                                }}
                            </AppBadge>
                        </div>
                        <p class="text-xs sm:text-sm text-ink-secondary leading-relaxed">
                            {{
                                twoFactor.confirmed
                                    ? (locale === 'ar' ? 'حسابك محمي برمز تحقق مؤقت عند تسجيل الدخول.' : 'Your account is protected with a one-time code on login.')
                                    : twoFactor.enabled
                                      ? (locale === 'ar' ? 'امسح رمز QR بالأسفل ثم أدخل الرمز المكوّن من 6 أرقام لإكمال التفعيل.' : 'Scan the QR code below and enter the 6-digit code to finish setup.')
                                      : (locale === 'ar' ? 'فعّل المصادقة الثنائية لزيادة أمان حسابك وحمايته من الدخول غير المصرح.' : 'Enable 2FA to protect your account against unauthorized access.')
                            }}
                        </p>
                    </div>

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 shrink-0">
                        <AppButton v-if="!twoFactor.enabled" variant="primary" class="w-full sm:w-auto min-h-[44px]" @click="enableTwoFactor">
                            {{ locale === 'ar' ? 'تفعيل المصادقة الثنائية' : 'Enable 2FA' }}
                        </AppButton>
                        <template v-else>
                            <AppButton v-if="twoFactor.confirmed" variant="secondary" class="w-full sm:w-auto min-h-[44px]" @click="regenerateCodes">
                                {{ locale === 'ar' ? 'توليد رموز استرداد جديدة' : 'Regenerate Recovery Codes' }}
                            </AppButton>
                            <AppButton variant="danger" class="w-full sm:w-auto min-h-[44px]" @click="disableTwoFactor">
                                {{ locale === 'ar' ? 'تعطيل 2FA' : 'Disable 2FA' }}
                            </AppButton>
                        </template>
                    </div>
                </div>

                <div v-if="twoFactor.enabled" class="grid grid-cols-1 md:grid-cols-2 gap-5 pt-3 border-t border-border-subtle">
                    <div class="space-y-3">
                        <p class="text-sm text-ink-secondary leading-relaxed">
                            {{ locale === 'ar' ? 'امسح رمز QR عبر تطبيق Google Authenticator أو Authy:' : 'Scan this QR code with Google Authenticator or Authy:' }}
                        </p>
                        <div class="inline-block p-3 bg-white rounded-[5px] border border-border max-w-full overflow-x-auto" v-html="twoFactor.qrCodeSvg" />

                        <form v-if="!twoFactor.confirmed" @submit.prevent="confirmTwoFactor" class="flex flex-col min-[380px]:flex-row min-[380px]:items-end gap-2 max-w-sm">
                            <div class="flex-1 min-w-0">
                                <AppInput
                                    v-model="confirm2faForm.code"
                                    dir="ltr"
                                    :label="locale === 'ar' ? 'أدخل الرمز للتأكيد' : 'Enter code to confirm'"
                                    placeholder="123456"
                                    :error="confirm2faForm.errors.code"
                                    required
                                />
                            </div>
                            <AppButton type="submit" variant="accent" :disabled="confirm2faForm.processing" class="w-full min-[380px]:w-auto min-h-[44px] shrink-0">
                                {{ locale === 'ar' ? 'تأكيد' : 'Confirm' }}
                            </AppButton>
                        </form>
                    </div>

                    <div v-if="twoFactor.recoveryCodes?.length" class="space-y-2">
                        <p class="text-sm font-semibold text-ink">{{ locale === 'ar' ? 'رموز الاسترداد الطارئة' : 'Emergency Recovery Codes' }}</p>
                        <div class="grid grid-cols-1 min-[380px]:grid-cols-2 gap-2 p-3 rounded-[5px] bg-canvas border border-border font-mono text-xs text-ink" dir="ltr">
                            <div v-for="code in twoFactor.recoveryCodes" :key="code">{{ code }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </AppCard>

        <!-- Email Notifications -->
        <AppCard
            :title="locale === 'ar' ? 'إشعارات البريد الإلكتروني' : 'Email Notifications'"
            :subtitle="locale === 'ar' ? 'استلام تنبيهات فورية على البريد لكل عملية تحدث في الحساب والنظام' : 'Receive instant email alerts for account and system activities'"
        >
            <div class="space-y-3.5">
                <label class="flex items-start gap-3 min-h-[54px] p-3.5 rounded-[5px] border border-border bg-canvas cursor-pointer">
                    <input
                        v-model="notifForm.email_notifications_enabled"
                        type="checkbox"
                        :disabled="notifForm.processing"
                        @change="updateNotifications"
                        class="w-5 h-5 mt-0.5 rounded-[5px] border-border text-primary focus:ring-primary/20 shrink-0"
                    />
                    <div class="space-y-0.5">
                        <span class="block text-sm font-medium text-ink leading-snug">
                            {{ locale === 'ar' ? 'تفعيل إشعارات البريد الإلكتروني لجميع العمليات' : 'Enable email notifications for all activities' }}
                        </span>
                        <span class="block text-xs sm:text-sm text-ink-secondary leading-relaxed">
                            {{ locale === 'ar' ? 'تبقى التنبيهات الأمنية الحرجة مفعلة دائماً لحماية حسابك.' : 'Critical security alerts always remain active to protect your account.' }}
                        </span>
                    </div>
                </label>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                    <span v-if="notifForm.recentlySuccessful" class="text-xs font-medium text-success">
                        {{ locale === 'ar' ? 'تم تحديث تفضيلات الإشعارات.' : 'Notification preferences updated.' }}
                    </span>
                    <AppButton variant="secondary" class="w-full sm:w-auto min-h-[44px] sm:ms-auto" @click="sendTestEmail">
                        {{ locale === 'ar' ? 'إرسال بريد تجريبي' : 'Send Test Email' }}
                    </AppButton>
                </div>
            </div>
        </AppCard>

        <!-- My Devices -->
        <AppCard
            :title="locale === 'ar' ? 'الأجهزة المسجلة لحسابي' : 'My Registered Devices'"
            :subtitle="locale === 'ar' ? `الحد الأقصى المسموح به: ${user.max_devices}` : `Allowed device limit: ${user.max_devices}`"
            :padding="false"
        >
            <!-- Mobile Cards -->
            <div class="md:hidden divide-y divide-border-subtle">
                <div v-for="dev in devices" :key="`m-${dev.id}`" class="p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-medium text-sm text-ink break-words">
                                {{ dev.device_name }}
                            </p>
                            <p class="font-mono text-xs text-ink-muted mt-0.5" dir="ltr">{{ dev.ip_address || '—' }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-1 shrink-0">
                            <AppBadge v-if="dev.id === currentDeviceId" variant="primary">
                                {{ locale === 'ar' ? 'الحالي' : 'Current' }}
                            </AppBadge>
                            <AppBadge :variant="dev.status === 'approved' ? 'success' : dev.status === 'pending' ? 'accent' : 'danger'">
                                {{ dev.status === 'approved' ? (locale === 'ar' ? 'معتمد' : 'Approved') : dev.status === 'pending' ? (locale === 'ar' ? 'معلق' : 'Pending') : dev.status }}
                            </AppBadge>
                        </div>
                    </div>
                    <AppButton variant="secondary" size="sm" class="w-full" @click="logoutDevice(dev.id)">
                        {{ locale === 'ar' ? 'خروج عن بُعد' : 'Remote Logout' }}
                    </AppButton>
                </div>
            </div>

            <!-- Desktop Table -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead class="bg-surface-subtle border-b border-border text-ink-secondary">
                        <tr>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الجهاز' : 'Device' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">IP</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الحالة' : 'Status' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'إجراء' : 'Action' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        <tr v-for="dev in devices" :key="dev.id">
                            <td class="px-4 py-3 text-ink font-medium">
                                {{ dev.device_name }}
                                <AppBadge v-if="dev.id === currentDeviceId" variant="primary" class="ms-1">
                                    {{ locale === 'ar' ? 'الحالي' : 'Current' }}
                                </AppBadge>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-ink-muted">{{ dev.ip_address }}</td>
                            <td class="px-4 py-3">
                                <AppBadge :variant="dev.status === 'approved' ? 'success' : dev.status === 'pending' ? 'accent' : 'danger'">
                                    {{ dev.status }}
                                </AppBadge>
                            </td>
                            <td class="px-4 py-3">
                                <AppButton variant="secondary" size="sm" @click="logoutDevice(dev.id)">
                                    {{ locale === 'ar' ? 'خروج عن بُعد' : 'Remote Logout' }}
                                </AppButton>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </AppCard>
    </AppLayout>
</template>
