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
const disableTwoFactor = () => router.delete('/user/two-factor-authentication', { preserveScroll: true });
const regenerateCodes = () => router.post('/user/two-factor-recovery-codes', {}, { preserveScroll: true });
const logoutDevice = (id) => router.post(`/profile/devices/${id}/logout`, {}, { preserveScroll: true });
</script>

<template>
    <Head :title="locale === 'ar' ? 'الملف الشخصي والأمان' : 'Profile & Security'" />

    <AppLayout :title="locale === 'ar' ? 'الملف الشخصي والأمان' : 'Profile & Security'">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <!-- Profile Info -->
            <AppCard :title="locale === 'ar' ? 'البيانات الشخصية' : 'Profile Information'">
                <form @submit.prevent="updateProfile" class="space-y-4">
                    <AppInput v-model="profileForm.name" :label="locale === 'ar' ? 'الاسم' : 'Name'" :error="profileForm.errors.name" required />
                    <AppInput v-model="profileForm.email" type="email" :label="locale === 'ar' ? 'البريد الإلكتروني' : 'Email'" :error="profileForm.errors.email" required />
                    <AppButton type="submit" variant="primary" :disabled="profileForm.processing">
                        {{ locale === 'ar' ? 'حفظ التغييرات' : 'Save Changes' }}
                    </AppButton>
                </form>
            </AppCard>

            <!-- Change Password -->
            <AppCard :title="locale === 'ar' ? 'تغيير كلمة المرور' : 'Change Password'">
                <form @submit.prevent="updatePassword" class="space-y-4">
                    <AppInput v-model="passwordForm.current_password" type="password" :label="locale === 'ar' ? 'كلمة المرور الحالية' : 'Current Password'" :error="passwordForm.errors.current_password" required />
                    <AppInput v-model="passwordForm.password" type="password" :label="locale === 'ar' ? 'كلمة المرور الجديدة' : 'New Password'" :error="passwordForm.errors.password" required />
                    <AppInput v-model="passwordForm.password_confirmation" type="password" :label="locale === 'ar' ? 'تأكيد كلمة المرور' : 'Confirm Password'" required />
                    <AppButton type="submit" variant="primary" :disabled="passwordForm.processing">
                        {{ locale === 'ar' ? 'تحديث كلمة المرور' : 'Update Password' }}
                    </AppButton>
                </form>
            </AppCard>
        </div>

        <!-- Two-Factor Authentication -->
        <AppCard
            :title="locale === 'ar' ? 'المصادقة الثنائية (2FA)' : 'Two-Factor Authentication (2FA)'"
            :subtitle="locale === 'ar' ? 'حماية إضافية لحسابك باستخدام تطبيق المصادقة' : 'Add extra security using an authenticator app'"
        >
            <div class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <AppBadge :variant="twoFactor.confirmed ? 'success' : twoFactor.enabled ? 'accent' : 'neutral'">
                        {{
                            twoFactor.confirmed
                                ? (locale === 'ar' ? 'مفعلة ومؤكدة' : 'Enabled & Confirmed')
                                : twoFactor.enabled
                                  ? (locale === 'ar' ? 'بانتظار التأكيد' : 'Pending Confirmation')
                                  : (locale === 'ar' ? 'غير مفعلة' : 'Disabled')
                        }}
                    </AppBadge>

                    <div class="flex gap-2">
                        <AppButton v-if="!twoFactor.enabled" variant="primary" @click="enableTwoFactor">
                            {{ locale === 'ar' ? 'تفعيل المصادقة الثنائية' : 'Enable 2FA' }}
                        </AppButton>
                        <template v-else>
                            <AppButton v-if="twoFactor.confirmed" variant="secondary" @click="regenerateCodes">
                                {{ locale === 'ar' ? 'توليد رموز استرداد جديدة' : 'Regenerate Recovery Codes' }}
                            </AppButton>
                            <AppButton variant="danger" @click="disableTwoFactor">
                                {{ locale === 'ar' ? 'تعطيل 2FA' : 'Disable 2FA' }}
                            </AppButton>
                        </template>
                    </div>
                </div>

                <div v-if="twoFactor.enabled" class="grid grid-cols-1 md:grid-cols-2 gap-5 pt-3 border-t border-border-subtle">
                    <div class="space-y-3">
                        <p class="text-sm text-ink-secondary">
                            {{ locale === 'ar' ? 'امسح رمز QR عبر تطبيق Google Authenticator أو Authy:' : 'Scan this QR code with Google Authenticator or Authy:' }}
                        </p>
                        <div class="inline-block p-3 bg-white rounded-[5px] border border-border" v-html="twoFactor.qrCodeSvg" />

                        <form v-if="!twoFactor.confirmed" @submit.prevent="confirmTwoFactor" class="flex items-end gap-2 max-w-xs">
                            <AppInput
                                v-model="confirm2faForm.code"
                                :label="locale === 'ar' ? 'أدخل الرمز للتأكيد' : 'Enter code to confirm'"
                                placeholder="123456"
                                :error="confirm2faForm.errors.code"
                                required
                            />
                            <AppButton type="submit" variant="accent" :disabled="confirm2faForm.processing">
                                {{ locale === 'ar' ? 'تأكيد' : 'Confirm' }}
                            </AppButton>
                        </form>
                    </div>

                    <div v-if="twoFactor.recoveryCodes?.length" class="space-y-2">
                        <p class="text-sm font-medium text-ink">{{ locale === 'ar' ? 'رموز الاسترداد الطارئة' : 'Emergency Recovery Codes' }}</p>
                        <div class="grid grid-cols-2 gap-2 p-3 rounded-[5px] bg-canvas border border-border font-mono text-xs text-ink">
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
            <div class="flex flex-wrap items-center justify-between gap-4">
                <label class="flex items-center gap-2.5 text-sm text-ink cursor-pointer">
                    <input
                        v-model="notifForm.email_notifications_enabled"
                        type="checkbox"
                        @change="updateNotifications"
                        class="rounded-[5px] border-border text-primary focus:ring-primary/20"
                    />
                    <span>
                        {{
                            locale === 'ar'
                                ? 'تفعيل إشعارات البريد الإلكتروني لجميع العمليات (تبقى التنبيهات الأمنية الحرجة مفعلة دائماً)'
                                : 'Enable email notifications for all activities (critical security alerts always stay active)'
                        }}
                    </span>
                </label>

                <AppButton variant="secondary" size="sm" @click="sendTestEmail">
                    {{ locale === 'ar' ? 'إرسال بريد تجريبي' : 'Send Test Email' }}
                </AppButton>
            </div>
        </AppCard>

        <!-- My Devices -->
        <AppCard
            :title="locale === 'ar' ? 'الأجهزة المسجلة لحسابي' : 'My Registered Devices'"
            :subtitle="locale === 'ar' ? `الحد الأقصى المسموح به: ${user.max_devices}` : `Allowed device limit: ${user.max_devices}`"
            :padding="false"
        >
            <div class="overflow-x-auto">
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
