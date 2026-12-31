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
import { askConfirm } from '../../utils/confirm';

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
        { id: 'details', icon: UserRound, title: ar ? 'بياناتي' : 'Details' },
        { id: 'security', icon: ShieldCheck, title: ar ? 'الحماية' : 'Security', warn: !props.twoFactor.confirmed && (ar ? 'الحماية الإضافية غير مفعّلة' : 'Extra security is off') },
        { id: 'devices', icon: Monitor, title: ar ? 'أجهزتي' : 'Devices', count: `${approvedCount.value}/${me.value.max_devices}` },
        { id: 'emails', icon: Mail, title: ar ? 'البريد' : 'Emails' },
    ];
});
const tabAt = computed(() => tabs.value.findIndex((x) => x.id === tab.value));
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
const removeAvatar = async () => {
    if (await askConfirm(locale.value === 'ar' ? 'حذف صورتك؟' : 'Remove your photo?')) router.delete('/profile/avatar', { preserveScroll: true });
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

// Only what was sent counts as saved: something typed meanwhile still waits for its own save
const updateProfile = () => {
    const sent = { ...profileForm.data() };
    profileForm.put('/user/profile-information', { errorBag: 'updateProfileInformation', preserveScroll: true, onSuccess: () => profileForm.defaults(sent) });
};
const line = 'px-4 sm:px-6 py-4 sm:py-5 grid gap-2 sm:grid-cols-[11rem_minmax(0,28rem)] sm:items-center sm:gap-6';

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
const disableTwoFactor = async () => {
    const msg =
        locale.value === 'ar'
            ? 'تعطيل المصادقة الثنائية (2FA)؟ سيقلّ مستوى حماية حسابك.'
            : 'Are you sure you want to disable Two-Factor Authentication (2FA)?';
    if (await askConfirm(msg, 'disable')) {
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
const logoutOthers = async () => {
    if (await askConfirm(locale.value === 'ar' ? 'تسجيل الخروج من كل أجهزتك الأخرى؟' : 'Sign out of all your other devices?', 'logout')) {
        router.post('/profile/devices/logout-others', {}, { preserveScroll: true });
    }
};
const removeDevice = async (dev) => {
    const left = props.replacementsLeft;
    const msg = locale.value === 'ar'
        ? `إزالة «${dev.device_name}» من حسابك؟ سيُسجَّل خروجه ويصبح مكانه متاحًا لجهاز آخر.${left === null ? '' : ` المرات المتبقية: ${left}.`}`
        : `Remove "${dev.device_name}"? It will be signed out and its place freed for another device.${left === null ? '' : ` Changes left: ${left}.`}`;
    if (await askConfirm(msg)) router.delete(`/profile/devices/${dev.id}`, { preserveScroll: true });
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'حسابي' : 'My Account'" />

    <AppLayout :title="locale === 'ar' ? 'حسابي' : 'My Account'">
        <!-- Who I am, on the colours of the logo, then the parts of the account -->
        <section class="rounded-[5px] border border-border bg-surface overflow-hidden">
            <div class="logo-panel bg-surface relative h-24 sm:h-32" aria-hidden="true">
                <svg class="absolute inset-y-0 end-0 h-full ltr:-scale-x-100" viewBox="0 0 420 128" fill="currentColor">
                    <path class="text-logo" d="M0 128V70L118 0h150L52 128Z" />
                    <path class="text-white" opacity=".9" d="M76 128 292 0h10L86 128Z" />
                    <path class="text-logo" opacity=".45" d="M112 128 328 0h34L146 128Z" />
                    <path class="text-logo" opacity=".18" d="M172 128 388 0h32L204 128Z" />
                </svg>
            </div>

            <div class="px-4 sm:px-6 pb-5 flex flex-col sm:flex-row items-center sm:items-end gap-3 sm:gap-5 max-sm:text-center">
                <AvatarPicker
                    v-if="me.can_add_avatar"
                    class="relative -mt-14 sm:-mt-16 shrink-0"
                    :src="me.avatar_url"
                    :name="me.name"
                    size="w-28 h-28 sm:w-36 sm:h-36 text-4xl ring-4 ring-surface"
                    :busy="avatarForm.processing"
                    :error="avatarForm.errors.avatar_file"
                    @choose="saveAvatar"
                    @remove="removeAvatar"
                />
                <UserAvatar v-else class="relative -mt-14 sm:-mt-16" :name="me.name" size="w-28 h-28 sm:w-36 sm:h-36 text-4xl ring-4 ring-surface" />
                <div class="min-w-0 sm:flex-1 sm:pt-4 space-y-1.5">
                    <div class="flex flex-wrap items-center max-sm:justify-center gap-x-2.5 gap-y-1.5">
                        <h2 class="text-xl sm:text-2xl font-bold text-ink leading-snug break-words">{{ me.name }}</h2>
                        <AppBadge v-if="roleName" variant="accent">{{ roleName }}</AppBadge>
                        <AppBadge v-if="isTeacher" :variant="page.props.freeAccount ? 'neutral' : 'success'">{{ page.props.freeAccount ? (locale === 'ar' ? 'حساب مجاني' : 'Free account') : (locale === 'ar' ? 'مشترك' : 'Subscribed') }}</AppBadge>
                    </div>
                    <p class="text-sm text-ink-secondary break-all"><bdi dir="ltr">{{ me.email }}</bdi></p>
                </div>
            </div>

            <div class="relative border-t border-border-subtle grid grid-cols-4" role="tablist" :aria-label="locale === 'ar' ? 'أقسام الحساب' : 'Account sections'">
                <span class="absolute bottom-0 h-[3px] w-1/4 bg-logo transition-[inset-inline-start] duration-300 ease-spring" :style="{ insetInlineStart: `${tabAt * 25}%` }" aria-hidden="true" />
                <button
                    v-for="x in tabs"
                    :key="x.id"
                    type="button"
                    role="tab"
                    :data-tab="x.id"
                    :aria-selected="tab === x.id"
                    :class="['min-h-[60px] px-1.5 py-2.5 flex max-sm:flex-col items-center justify-center gap-1 sm:gap-2.5 text-xs sm:text-sm transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-accent', tab === x.id ? 'text-ink font-bold' : 'text-ink-secondary font-medium hover:text-ink hover:bg-surface-subtle']"
                    @click="openTab(x.id)"
                >
                    <span class="relative shrink-0">
                        <component :is="x.icon" :class="['w-5 h-5', tab === x.id ? 'text-accent' : '']" :stroke-width="1.75" aria-hidden="true" />
                        <span v-if="x.warn" class="absolute -top-0.5 -end-0.5 w-2 h-2 rounded-full bg-logo ring-2 ring-surface" :title="x.warn"><span class="sr-only">{{ x.warn }}</span></span>
                    </span>
                    <span>{{ x.title }} <bdi v-if="x.count" class="max-sm:hidden text-xs font-medium text-ink-muted tabular-nums">{{ x.count }}</bdi></span>
                </button>
            </div>
        </section>

        <!-- One line for each fact: its name on one side, its value on the other -->
        <form v-if="tab === 'details'" id="details" class="rise-in rounded-[5px] border border-border bg-surface divide-y divide-border-subtle" @submit.prevent="updateProfile">
            <div :class="line">
                <label for="profile-name" class="text-sm font-semibold text-ink">{{ locale === 'ar' ? 'الاسم الكامل' : 'Full name' }}</label>
                <AppInput id="profile-name" v-model="profileForm.name" autocomplete="name" :placeholder="locale === 'ar' ? 'مثال: أحمد محمد' : 'e.g. Ahmed Mohammed'" :error="profileForm.errors.name" required />
            </div>
            <div :class="line">
                <label for="profile-email" class="text-sm font-semibold text-ink">{{ locale === 'ar' ? 'البريد الإلكتروني' : 'Email address' }}</label>
                <AppInput id="profile-email" v-model="profileForm.email" type="email" dir="ltr" autocomplete="email" placeholder="name@example.com" :error="profileForm.errors.email" required />
            </div>
            <div v-if="isTeacher && me.gender" :class="line">
                <span class="text-sm font-semibold text-ink">{{ locale === 'ar' ? 'صيغة الملفات' : 'Wording of the files' }}</span>
                <GenderPicker :model-value="me.gender" :busy="genderForm.processing" @update:model-value="saveGender" />
            </div>
            <div class="px-4 sm:px-6 py-4 flex max-sm:flex-col-reverse items-center justify-end gap-3">
                <span v-if="profileForm.recentlySuccessful" role="status" class="fade-in text-sm font-medium text-success">{{ locale === 'ar' ? 'حُفظت التغييرات' : 'Saved' }}</span>
                <AppButton action="save" :loading="profileForm.processing" :disabled="!profileForm.isDirty" type="submit" class="w-full sm:w-auto min-h-[44px]">{{ locale === 'ar' ? 'حفظ التغييرات' : 'Save changes' }}</AppButton>
            </div>
        </form>

        <div v-else-if="tab === 'security'" id="security" class="rise-in space-y-4 sm:space-y-5">
            <!-- Change Password -->
            <AppCard
                :title="locale === 'ar' ? 'تغيير كلمة المرور' : 'Change Password'"
            >
                <form @submit.prevent="updatePassword" class="space-y-4 max-w-lg">
                    <AppInput v-model="passwordForm.current_password" type="password" :placeholder="locale === 'ar' ? 'كلمة المرور التي تدخل بها الآن' : 'The password you sign in with now'" :label="locale === 'ar' ? 'كلمة المرور الحالية' : 'Current Password'" :error="passwordForm.errors.current_password" required />
                    <AppInput v-model="passwordForm.password" type="password" :placeholder="locale === 'ar' ? '8 أحرف على الأقل' : 'At least 8 characters'" :label="locale === 'ar' ? 'كلمة المرور الجديدة' : 'New Password'" :error="passwordForm.errors.password" required />
                    <AppInput v-model="passwordForm.password_confirmation" type="password" :placeholder="locale === 'ar' ? 'أعد كتابة كلمة المرور نفسها' : 'Type the same password again'" :label="locale === 'ar' ? 'تأكيد كلمة المرور الجديدة' : 'Confirm New Password'" :error="passwordForm.errors.password_confirmation" required />
                    <div class="flex flex-col sm:flex-row sm:items-center gap-3 pt-1">
                        <AppButton action="save" :loading="passwordForm.processing" type="submit" class="w-full sm:w-auto min-h-[44px]">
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
            >
                <div class="space-y-4">
                    <div class="p-4 rounded-[5px] border border-border bg-canvas flex flex-col sm:flex-row sm:items-center justify-between gap-3">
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
                                          ? (locale === 'ar' ? 'امسح الرمز، ثم أدخل الأرقام الستة.' : 'Scan the QR code below and enter the 6-digit code to finish setup.')
                                          : (locale === 'ar' ? 'رمز من جوالك عند كل دخول.' : 'Enable 2FA to protect your account against unauthorized access.')
                                }}
                            </p>
                        </div>

                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 shrink-0">
                            <AppButton action="enable" v-if="!twoFactor.enabled" class="w-full sm:w-auto min-h-[44px]" @click="enableTwoFactor">
                                {{ locale === 'ar' ? 'تفعيل المصادقة الثنائية' : 'Enable 2FA' }}
                            </AppButton>
                            <template v-else>
                                <AppButton action="refresh" v-if="twoFactor.confirmed" class="w-full sm:w-auto min-h-[44px]" @click="regenerateCodes">
                                    {{ locale === 'ar' ? 'توليد رموز استرداد جديدة' : 'Regenerate Recovery Codes' }}
                                </AppButton>
                                <AppButton action="disable" class="w-full sm:w-auto min-h-[44px]" @click="disableTwoFactor">
                                    {{ locale === 'ar' ? 'تعطيل 2FA' : 'Disable 2FA' }}
                                </AppButton>
                            </template>
                        </div>
                    </div>

                    <div v-if="twoFactor.qrCodeSvg || twoFactor.recoveryCodes?.length" class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-3 border-t border-border-subtle">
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
                                <AppButton action="save" :loading="confirm2faForm.processing" type="submit" class="w-full min-[380px]:w-auto min-h-[44px] shrink-0">
                                    {{ locale === 'ar' ? 'تأكيد' : 'Confirm' }}
                                </AppButton>
                            </form>
                        </div>

                        <div v-if="twoFactor.recoveryCodes?.length" class="space-y-2">
                            <p class="text-sm font-semibold text-ink">{{ locale === 'ar' ? 'رموز الاسترداد الطارئة' : 'Emergency Recovery Codes' }}</p>
                            <p class="text-xs text-ink-secondary leading-relaxed">
                                {{ locale === 'ar' ? 'احفظها الآن، فلن تظهر مرة أخرى. كل رمز يدخلك مرة واحدة إن فقدت هاتفك.' : 'Save them somewhere safe now; they will not be shown again. Each one signs you in once if you lose your phone.' }}
                            </p>
                            <div class="grid grid-cols-1 min-[380px]:grid-cols-2 gap-2 p-3 rounded-[5px] bg-canvas border border-border font-mono text-xs text-ink" dir="ltr">
                                <div v-for="code in twoFactor.recoveryCodes" :key="code">{{ code }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </AppCard>
        </div>

        <div v-else-if="tab === 'devices'" id="devices" class="rise-in space-y-4 sm:space-y-5">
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
                            <AppButton action="save" :loading="renameForm.processing" type="submit" class="min-h-[42px]">{{ locale === 'ar' ? 'حفظ' : 'Save' }}</AppButton>
                            <AppButton action="cancel" class="min-h-[42px]" @click="renamingId = null">{{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}</AppButton>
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
                                <AppButton action="edit" size="sm" @click="startRename(dev)">{{ locale === 'ar' ? 'تسمية' : 'Rename' }}</AppButton>
                                <template v-if="dev.id !== currentDeviceId && dev.status === 'approved'">
                                    <AppButton action="logout" size="sm" @click="logoutDevice(dev.id)">{{ locale === 'ar' ? 'تسجيل خروجه' : 'Sign out' }}</AppButton>
                                    <AppButton action="delete" size="sm" :disabled="replacementsLeft === 0" @click="removeDevice(dev)">{{ locale === 'ar' ? 'إزالة' : 'Remove' }}</AppButton>
                                </template>
                            </ActionBar>
                        </template>
                    </div>
                </div>
                <div class="p-4 border-t border-border-subtle flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <p class="text-xs text-ink-muted leading-relaxed">
                        <template v-if="replacementsLeft !== null">
                            {{ locale === 'ar' ? `تغيير الأجهزة: مرتان كل 30 يومًا، بقي ${replacementsLeft}` : `You can remove or replace a device twice every 30 days. Left: ${replacementsLeft}.` }}
                        </template>
                    </p>
                    <AppButton action="logout" v-if="hasOthers" size="sm" class="shrink-0" @click="logoutOthers">
                        {{ locale === 'ar' ? 'خروج من بقية الأجهزة' : 'Sign out all other devices' }}
                    </AppButton>
                </div>
            </AppCard>

            <!-- Own activity, for spotting a sign-in that was not you -->
            <AppCard :title="locale === 'ar' ? 'آخر نشاط في حسابك' : 'Recent activity'" :subtitle="locale === 'ar' ? 'دخول لا تعرفه؟ غيّر كلمة المرور.' : 'If you see a sign-in that was not you, change your password.'" :padding="false">
                <ul v-if="recentLogs.length" class="divide-y divide-border-subtle">
                    <li v-for="log in recentLogs" :key="log.id" class="px-4 sm:px-5 py-3 flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                        <span class="text-sm text-ink break-words min-w-0">{{ formatDescription(log, locale) }}</span>
                        <time :datetime="log.created_at" class="text-xs text-ink-muted">{{ relativeTime(log.created_at, locale) }}</time>
                    </li>
                </ul>
                <p v-else class="p-4 sm:p-5 text-sm text-ink-secondary">{{ locale === 'ar' ? 'لا يوجد نشاط بعد.' : 'No activity yet.' }}</p>
            </AppCard>
        </div>

        <div v-else id="emails" class="rise-in">
            <!-- Email Notifications -->
            <AppCard
                :title="locale === 'ar' ? 'إشعارات البريد الإلكتروني' : 'Email Notifications'"
            >
                <div class="space-y-4">
                    <label class="flex items-start gap-3 min-h-[54px] p-4 rounded-[5px] border border-border bg-canvas cursor-pointer">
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
                                {{ locale === 'ar' ? 'تنبيهات الأمان تصلك دائمًا.' : 'Security alerts, such as a password change, always reach you.' }}
                            </span>
                        </div>
                    </label>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <span v-if="notifForm.recentlySuccessful" class="text-xs font-medium text-success">
                            {{ locale === 'ar' ? 'تم تحديث تفضيلات الإشعارات.' : 'Notification preferences updated.' }}
                        </span>
                        <AppButton action="send" class="w-full sm:w-auto min-h-[44px] sm:ms-auto" @click="sendTestEmail">
                            {{ locale === 'ar' ? 'إرسال بريد تجريبي' : 'Send Test Email' }}
                        </AppButton>
                    </div>
                </div>
            </AppCard>
        </div>
    </AppLayout>
</template>
