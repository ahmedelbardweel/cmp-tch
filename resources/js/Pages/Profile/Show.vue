<script setup>
import { computed, onMounted, ref } from 'vue';
import { Mail, Monitor, ShieldCheck, Smartphone, UserRound } from 'lucide-vue-next';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import { useActivityFormatter } from '../../composables/useActivityFormatter';
import { useDeviceLabels } from '../../composables/useDeviceLabels';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import GenderPicker from '../../Components/UI/GenderPicker.vue';
import AvatarPicker from '../../Components/UI/AvatarPicker.vue';
import ActionBar from '../../Components/UI/ActionBar.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import UserAvatar from '../../Components/UI/UserAvatar.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';

const props = defineProps({
    twoFactor: Object,
    devices: Array,
    currentDeviceId: Number,
    replacementsLeft: Number, // null means no limit
    recentLogs: { type: Array, default: () => [] },
});

const page = usePage();
const { locale } = useLocale();
const { isMobilePlatform, statusLabel, statusVariant, lastSeen } = useDeviceLabels();
const { formatDescription, relativeTime } = useActivityFormatter();
const user = page.props.auth.user;
const me = computed(() => page.props.auth.user);

// One part at a time. The part is kept in the address, so saving or refreshing stays on it.
const tab = ref('details');
const openTab = (id) => {
    tab.value = id;
    router.replace({ url: id === 'details' ? '/profile' : `/profile?tab=${id}`, preserveState: true, preserveScroll: true });
};
const tabs = computed(() => {
    const ar = locale.value === 'ar';
    return [
        { id: 'details', icon: UserRound, title: ar ? 'ملفي الشخصي' : 'My profile', note: ar ? 'الاسم والبريد' : 'Name and email' },
        { id: 'security', icon: ShieldCheck, title: ar ? 'كلمة المرور والحماية' : 'Password & security', note: props.twoFactor.confirmed ? (ar ? 'الحماية الإضافية مفعّلة' : 'Extra security is on') : (ar ? 'الحماية الإضافية غير مفعّلة' : 'Extra security is off') },
        { id: 'devices', icon: Monitor, title: ar ? 'أجهزتي' : 'My devices', note: ar ? `${approvedCount.value} من ${me.value.max_devices}` : `${approvedCount.value} of ${me.value.max_devices}` },
        { id: 'emails', icon: Mail, title: ar ? 'رسائل البريد' : 'Emails', note: me.value.email_notifications_enabled ? (ar ? 'تصلك الإشعارات' : 'Notifications are on') : (ar ? 'متوقفة' : 'Off') },
    ];
});
onMounted(() => {
    const asked = new URLSearchParams(window.location.search).get('tab') || window.location.hash.slice(1);
    if (tabs.value.some((x) => x.id === asked)) tab.value = asked;
});
const roleName = computed(() => (locale.value === 'ar' && me.value.role?.slug === 'teacher' && me.value.gender === 'female' ? 'معلمة' : locale.value === 'ar' ? me.value.role?.name_ar : me.value.role?.name_en) || '');
const isTeacher = computed(() => me.value.role?.slug === 'teacher');

const profileForm = useForm({
    name: user.name,
    email: user.email,
});

const genderForm = useForm({ gender: user.gender || '' });
const saveGender = (value) => {
    genderForm.gender = value;
    genderForm.put('/profile/gender', { preserveScroll: true });
};

const avatarForm = useForm({ avatar_file: null });
const saveAvatar = (file) => {
    avatarForm.avatar_file = file;
    avatarForm.post('/profile/avatar', { preserveScroll: true, onFinish: () => avatarForm.reset() });
};
const removeAvatar = () => {
    if (confirm(locale.value === 'ar' ? 'هل تريد حذف صورتك؟' : 'Remove your photo?')) router.delete('/profile/avatar', { preserveScroll: true });
};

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

const updateProfile = () => profileForm.put('/user/profile-information', { errorBag: 'updateProfileInformation', preserveScroll: true });

// Changing the password also signs every other device out.
const updatePassword = () =>
    passwordForm.put('/user/password', {
        errorBag: 'updatePassword',
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
    });

const enableTwoFactor = () => router.post('/user/two-factor-authentication', {}, { preserveScroll: true });
const confirmTwoFactor = () =>
    confirm2faForm.post('/user/confirmed-two-factor-authentication', {
        errorBag: 'confirmTwoFactorAuthentication',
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

const approvedCount = computed(() => props.devices.filter((d) => d.status === 'approved').length);
const hasOthers = computed(() => props.devices.some((d) => d.id !== props.currentDeviceId));
const renamingId = ref(null);
const renameForm = useForm({ device_name: '' });

const startRename = (dev) => {
    renamingId.value = dev.id;
    renameForm.clearErrors();
    renameForm.device_name = dev.device_name;
};
const saveRename = () =>
    renameForm.patch(`/profile/devices/${renamingId.value}`, {
        preserveScroll: true,
        onSuccess: () => { renamingId.value = null; },
    });
const logoutDevice = (id) => router.post(`/profile/devices/${id}/logout`, {}, { preserveScroll: true });
const logoutOthers = () => {
    if (confirm(locale.value === 'ar' ? 'تسجيل الخروج من كل أجهزتك الأخرى؟' : 'Sign out of all your other devices?')) {
        router.post('/profile/devices/logout-others', {}, { preserveScroll: true });
    }
};
const removeDevice = (dev) => {
    const left = props.replacementsLeft;
    const msg = locale.value === 'ar'
        ? `إزالة «${dev.device_name}» من حسابك؟ سيُسجَّل خروجه ويصبح مكانه متاحًا لجهاز آخر.${left === null ? '' : ` المرات المتبقية: ${left}.`}`
        : `Remove "${dev.device_name}"? It will be signed out and its place freed for another device.${left === null ? '' : ` Changes left: ${left}.`}`;
    if (confirm(msg)) router.delete(`/profile/devices/${dev.id}`, { preserveScroll: true });
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'حسابي' : 'My Account'" />

    <AppLayout :title="locale === 'ar' ? 'حسابي' : 'My Account'" :intro="locale === 'ar' ? 'عدّل بياناتك وكلمة المرور، وتابع أجهزتك وحماية حسابك.' : 'Edit your details and password, and manage devices and security.'">
        <!-- Who I am, then the parts of the account -->
        <section class="rounded-[5px] border border-border bg-surface">
            <div class="p-4 sm:p-5">
                <AvatarPicker
                    v-if="me.can_add_avatar"
                    :src="me.avatar_url"
                    :name="me.name"
                    size="w-20 h-20 sm:w-28 sm:h-28 text-3xl"
                    :busy="avatarForm.processing"
                    :error="avatarForm.errors.avatar_file"
                    @choose="saveAvatar"
                    @remove="removeAvatar"
                >
                    <h2 class="text-lg font-bold text-ink leading-snug break-words">{{ me.name }}</h2>
                    <p class="text-sm text-ink-secondary break-all" dir="ltr"><span class="block rtl:text-right">{{ me.email }}</span></p>
                    <div class="flex flex-wrap gap-1.5">
                        <AppBadge v-if="roleName" variant="primary">{{ roleName }}</AppBadge>
                        <AppBadge v-if="isTeacher" :variant="page.props.freeAccount ? 'neutral' : 'success'">{{ page.props.freeAccount ? (locale === 'ar' ? 'حساب مجاني' : 'Free account') : (locale === 'ar' ? 'مشترك' : 'Subscribed') }}</AppBadge>
                    </div>
                </AvatarPicker>
                <div v-else class="flex items-center gap-3.5">
                    <UserAvatar :name="me.name" size="w-20 h-20 text-3xl border border-border" />
                    <div class="min-w-0 space-y-1.5">
                        <h2 class="text-lg font-bold text-ink leading-snug break-words">{{ me.name }}</h2>
                        <p class="text-sm text-ink-secondary break-all" dir="ltr"><span class="block rtl:text-right">{{ me.email }}</span></p>
                        <div class="flex flex-wrap gap-1.5">
                            <AppBadge v-if="roleName" variant="primary">{{ roleName }}</AppBadge>
                            <AppBadge v-if="isTeacher" :variant="page.props.freeAccount ? 'neutral' : 'success'">{{ page.props.freeAccount ? (locale === 'ar' ? 'حساب مجاني' : 'Free account') : (locale === 'ar' ? 'مشترك' : 'Subscribed') }}</AppBadge>
                        </div>
                    </div>
                </div>
            </div>
            <div class="p-3 border-t border-border-subtle grid grid-cols-2 lg:grid-cols-4 gap-2" role="tablist" :aria-label="locale === 'ar' ? 'أقسام الحساب' : 'Account sections'">
                <button
                    v-for="x in tabs"
                    :key="x.id"
                    type="button"
                    role="tab"
                    :data-tab="x.id"
                    :aria-selected="tab === x.id"
                    :class="['min-h-[60px] p-2.5 sm:p-3 rounded-[5px] border flex items-center gap-2.5 text-start transition-colors cursor-pointer', tab === x.id ? 'border-primary bg-primary-soft' : 'border-border hover:border-border-strong hover:bg-surface-subtle']"
                    @click="openTab(x.id)"
                >
                    <component :is="x.icon" :class="['w-5 h-5 shrink-0', tab === x.id ? 'text-accent' : 'text-ink-muted']" :stroke-width="1.75" aria-hidden="true" />
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-ink leading-snug">{{ x.title }}</span>
                        <span class="block text-xs text-ink-secondary leading-relaxed">{{ x.note }}</span>
                    </span>
                </button>
            </div>
        </section>

        <div v-if="tab === 'details'" id="details" class="space-y-4 sm:space-y-5">
            <AppCard
                v-if="isTeacher && me.gender"
                :title="locale === 'ar' ? 'صيغة الملفات' : 'Wording of the files'"
                :subtitle="locale === 'ar' ? 'تظهر الملفات بصيغة المعلم أو المعلمة حسب اختيارك، وتُحفظ فورًا.' : 'Files appear worded for a man or a woman. Saved at once.'"
            >
                <GenderPicker class="sm:max-w-sm" :model-value="me.gender" :busy="genderForm.processing" @update:model-value="saveGender" />
            </AppCard>
            <AppCard
                :title="locale === 'ar' ? 'تعديل ملفي الشخصي' : 'Edit my profile'"
                :subtitle="locale === 'ar' ? 'الاسم الذي يظهر في الموقع، والبريد الذي تدخل به.' : 'The name shown on the site and the email you sign in with.'"
            >
                <form @submit.prevent="updateProfile" class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <AppInput v-model="profileForm.name" :placeholder="locale === 'ar' ? 'مثال: أحمد محمد' : 'e.g. Ahmed Mohammed'" :label="locale === 'ar' ? 'الاسم الكامل' : 'Full Name'" :error="profileForm.errors.name" required />
                    <AppInput v-model="profileForm.email" type="email" dir="ltr" placeholder="name@example.com" :label="locale === 'ar' ? 'البريد الإلكتروني' : 'Email Address'" :error="profileForm.errors.email" required />
                    </div>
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
        </div>

        <div v-else-if="tab === 'security'" id="security" class="space-y-4 sm:space-y-5">
            <!-- Change Password -->
            <AppCard
                :title="locale === 'ar' ? 'تغيير كلمة المرور' : 'Change Password'"
                :subtitle="locale === 'ar' ? 'استخدم كلمة مرور قوية لحماية حسابك' : 'Use a strong password to keep your account secure'"
            >
                <form @submit.prevent="updatePassword" class="space-y-4 max-w-lg">
                    <AppInput v-model="passwordForm.current_password" type="password" :placeholder="locale === 'ar' ? 'كلمة المرور التي تدخل بها الآن' : 'The password you sign in with now'" :label="locale === 'ar' ? 'كلمة المرور الحالية' : 'Current Password'" :error="passwordForm.errors.current_password" required />
                    <AppInput v-model="passwordForm.password" type="password" :placeholder="locale === 'ar' ? '8 أحرف على الأقل' : 'At least 8 characters'" :label="locale === 'ar' ? 'كلمة المرور الجديدة' : 'New Password'" :error="passwordForm.errors.password" required />
                    <AppInput v-model="passwordForm.password_confirmation" type="password" :placeholder="locale === 'ar' ? 'أعد كتابة كلمة المرور نفسها' : 'Type the same password again'" :label="locale === 'ar' ? 'تأكيد كلمة المرور الجديدة' : 'Confirm New Password'" :error="passwordForm.errors.password_confirmation" required />
                    <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 pt-1">
                        <AppButton type="submit" variant="primary" :disabled="passwordForm.processing" class="w-full sm:w-auto min-h-[44px]">
                            {{ passwordForm.processing ? (locale === 'ar' ? 'جاري التحديث...' : 'Updating...') : (locale === 'ar' ? 'تحديث كلمة المرور' : 'Update Password') }}
                        </AppButton>
                        <span v-if="passwordForm.recentlySuccessful" class="text-xs font-medium text-success">
                            {{ locale === 'ar' ? 'تم تحديث كلمة المرور، وتم الخروج من أجهزتك الأخرى.' : 'Password updated. Your other devices were signed out.' }}
                        </span>
                    </div>
                </form>
            </AppCard>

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

                    <div v-if="twoFactor.qrCodeSvg || twoFactor.recoveryCodes?.length" class="grid grid-cols-1 md:grid-cols-2 gap-5 pt-3 border-t border-border-subtle">
                        <div v-if="twoFactor.qrCodeSvg" class="space-y-3">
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
                            <p class="text-xs text-ink-secondary leading-relaxed">
                                {{ locale === 'ar' ? 'احفظها الآن في مكان آمن، فلن تظهر مرة أخرى. يدخلك كل رمز مرة واحدة إذا فقدت هاتفك.' : 'Save them somewhere safe now; they will not be shown again. Each one signs you in once if you lose your phone.' }}
                            </p>
                            <div class="grid grid-cols-1 min-[380px]:grid-cols-2 gap-2 p-3 rounded-[5px] bg-canvas border border-border font-mono text-xs text-ink" dir="ltr">
                                <div v-for="code in twoFactor.recoveryCodes" :key="code">{{ code }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </AppCard>
        </div>

        <div v-else-if="tab === 'devices'" id="devices" class="space-y-4 sm:space-y-5">
            <!-- My Devices -->
            <AppCard
                :title="locale === 'ar' ? 'الأجهزة المسجلة لحسابي' : 'My Registered Devices'"
                :subtitle="locale === 'ar' ? `المعتمدة: ${approvedCount} من ${user.max_devices}` : `Approved: ${approvedCount} of ${user.max_devices}`"
                :padding="false"
            >
                <div class="divide-y divide-border-subtle">
                    <div v-for="dev in devices" :key="dev.id" class="p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
                        <form v-if="renamingId === dev.id" class="flex-1 flex flex-col sm:flex-row sm:items-start gap-2" @submit.prevent="saveRename">
                            <div class="flex-1 max-w-sm">
                                <AppInput :id="`device-name-${dev.id}`" v-model="renameForm.device_name" :error="renameForm.errors.device_name" :placeholder="locale === 'ar' ? 'مثل: حاسوب المدرسة' : 'e.g. School computer'" required />
                            </div>
                            <AppButton type="submit" variant="primary" :disabled="renameForm.processing" class="min-h-[42px]">{{ locale === 'ar' ? 'حفظ' : 'Save' }}</AppButton>
                            <AppButton variant="secondary" class="min-h-[42px]" @click="renamingId = null">{{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}</AppButton>
                        </form>
                        <template v-else>
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-9 h-9 rounded-[5px] bg-surface-subtle border border-border flex items-center justify-center text-ink-secondary shrink-0">
                                    <Smartphone v-if="isMobilePlatform(dev.platform)" class="w-4 h-4" :stroke-width="1.75" />
                                    <Monitor v-else class="w-4 h-4" :stroke-width="1.75" />
                                </div>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-medium text-sm text-ink break-words">{{ dev.device_name }}</span>
                                        <AppBadge v-if="dev.id === currentDeviceId" variant="primary">{{ locale === 'ar' ? 'جهازك الحالي' : 'This device' }}</AppBadge>
                                        <AppBadge :variant="statusVariant(dev.status)">{{ statusLabel(dev.status) }}</AppBadge>
                                    </div>
                                    <p class="text-xs text-ink-muted mt-1">
                                        {{ lastSeen(dev.last_used_at) }} · <span dir="ltr">{{ dev.platform }} · {{ dev.ip_address || '—' }}</span>
                                    </p>
                                </div>
                            </div>
                            <ActionBar class="shrink-0">
                                <AppButton variant="secondary" size="sm" @click="startRename(dev)">{{ locale === 'ar' ? 'تسمية' : 'Rename' }}</AppButton>
                                <template v-if="dev.id !== currentDeviceId && dev.status === 'approved'">
                                    <AppButton variant="secondary" size="sm" @click="logoutDevice(dev.id)">{{ locale === 'ar' ? 'تسجيل خروجه' : 'Sign out' }}</AppButton>
                                    <AppButton variant="danger" size="sm" :disabled="replacementsLeft === 0" @click="removeDevice(dev)">{{ locale === 'ar' ? 'إزالة' : 'Remove' }}</AppButton>
                                </template>
                            </ActionBar>
                        </template>
                    </div>
                </div>
                <div class="p-4 border-t border-border-subtle flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <p class="text-xs text-ink-muted leading-relaxed">
                        <template v-if="replacementsLeft !== null">
                            {{ locale === 'ar' ? `يمكنك إزالة أجهزتك أو استبدالها مرتين كل 30 يومًا. المتبقي: ${replacementsLeft}.` : `You can remove or replace a device twice every 30 days. Left: ${replacementsLeft}.` }}
                        </template>
                    </p>
                    <AppButton v-if="hasOthers" variant="secondary" size="sm" class="shrink-0" @click="logoutOthers">
                        {{ locale === 'ar' ? 'الخروج من كل الأجهزة الأخرى' : 'Sign out all other devices' }}
                    </AppButton>
                </div>
            </AppCard>

            <!-- Own activity, for spotting a sign-in that was not you -->
            <AppCard :title="locale === 'ar' ? 'آخر نشاط في حسابك' : 'Recent activity'" :subtitle="locale === 'ar' ? 'إن رأيت دخولًا لم تقم به فغيّر كلمة المرور.' : 'If you see a sign-in that was not you, change your password.'" :padding="false">
                <ul v-if="recentLogs.length" class="divide-y divide-border-subtle">
                    <li v-for="log in recentLogs" :key="log.id" class="px-4 sm:px-5 py-3 flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                        <span class="text-sm text-ink break-words min-w-0">{{ formatDescription(log, locale) }}</span>
                        <time :datetime="log.created_at" class="text-xs text-ink-muted">{{ relativeTime(log.created_at, locale) }}</time>
                    </li>
                </ul>
                <p v-else class="p-5 text-sm text-ink-secondary">{{ locale === 'ar' ? 'لا يوجد نشاط بعد.' : 'No activity yet.' }}</p>
            </AppCard>
        </div>

        <div v-else id="emails">
            <!-- Email Notifications -->
            <AppCard
                :title="locale === 'ar' ? 'إشعارات البريد الإلكتروني' : 'Email Notifications'"
                :subtitle="locale === 'ar' ? 'اختر ما يصلك على بريدك من معلم الحاسب' : 'Choose what Computer Teacher sends to your email'"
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
                                {{ locale === 'ar' ? 'أرسل لي إشعارات حسابي وإعلانات المنصة' : 'Send me account notifications and announcements' }}
                            </span>
                            <span class="block text-xs sm:text-sm text-ink-secondary leading-relaxed">
                                {{ locale === 'ar' ? 'تنبيهات الأمان، مثل تغيير كلمة المرور، تصلك دائمًا لحماية حسابك.' : 'Security alerts, such as a password change, always reach you.' }}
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
        </div>
    </AppLayout>
</template>
