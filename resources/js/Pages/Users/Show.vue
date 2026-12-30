<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import { useDeviceLabels } from '../../composables/useDeviceLabels';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppSelect from '../../Components/UI/AppSelect.vue';
import ActionBar from '../../Components/UI/ActionBar.vue';
import FormCard from '../../Components/Form/FormCard.vue';
import FormSection from '../../Components/Form/FormSection.vue';
import FormCheck from '../../Components/Form/FormCheck.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import ActiveSubscriptions from '../../Components/Content/ActiveSubscriptions.vue';
import SubjectPicks from '../../Components/Content/SubjectPicks.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import { askConfirm } from '../../utils/confirm';

const props = defineProps({
    managedUser: Object,
    activeSubscriptions: Array,
    stages: Array,
    available: Array,
    plans: Array,
    effectivePermissions: Array,
    rolePermissions: Array,
    directGrants: Array,
    directRevokes: Array,
    roles: Array,
    permissions: Array,
    logs: Array,
    currentDeviceId: Number,
});

const { locale, t } = useNames();
const { statusLabel, statusVariant, lastSeen } = useDeviceLabels();

const subForm = useForm({
    plan_id: props.plans?.[0]?.id || '',
    coupon_code: '',
    subjects: [],
});
const chosenPlan = computed(() => props.plans?.find((p) => p.id === Number(subForm.plan_id)));
const needsSubjects = computed(() => Boolean(chosenPlan.value?.subjects_limit));

const activateSubscription = () => {
    subForm.post(`/users/${props.managedUser.id}/subscription`, {
        preserveScroll: true,
        onSuccess: () => subForm.reset('coupon_code', 'subjects'),
    });
};

const cancelUserSubscription = async (subId) => {
    if (await askConfirm(locale.value === 'ar' ? 'إلغاء اشتراك هذا المستخدم؟' : 'Cancel this user subscription?', 'cancel')) {
        router.post(`/subscriptions/${subId}/cancel`, {}, { preserveScroll: true });
    }
};

const editForm = useForm({
    name: props.managedUser.name,
    email: props.managedUser.email,
    password: '',
    max_devices: props.managedUser.max_devices,
});

const roleForm = useForm({
    role_id: props.managedUser.role_id,
});

const grants = ref([...props.directGrants]);
const revokes = ref([...props.directRevokes]);

const isEffective = (slug) => {
    if (props.managedUser.role?.slug === 'admin') return true;
    if (grants.value.includes(slug)) return true;
    if (revokes.value.includes(slug)) return false;
    return props.rolePermissions.includes(slug);
};

const togglePermission = (slug) => {
    if (props.managedUser.role?.slug === 'admin') return;
    const currentlyEffective = isEffective(slug);
    grants.value = grants.value.filter((s) => s !== slug);
    revokes.value = revokes.value.filter((s) => s !== slug);

    if (currentlyEffective) {
        if (props.rolePermissions.includes(slug)) revokes.value.push(slug);
    } else {
        if (!props.rolePermissions.includes(slug)) grants.value.push(slug);
    }
};

const savePermissions = () => {
    router.put(`/users/${props.managedUser.id}/permissions`, {
        grants: grants.value,
        revokes: revokes.value,
    }, { preserveScroll: true });
};

const deviceAction = async (deviceId, action) => {
    const questions = {
        block: locale.value === 'ar'
            ? 'حظر الجهاز؟ تُنهى جلسته فوراً، وأي جهاز جديد على هذا الحساب سينتظر موافقتك.'
            : 'Block this device? Its session ends now, and any new device on this account will wait for your approval.',
        revoke: locale.value === 'ar' ? 'إلغاء اعتماد الجهاز وإنهاء جلسته؟' : 'Revoke approval and end its session?',
        reject: locale.value === 'ar' ? 'رفض الجهاز؟' : 'Reject this device?',
    };
    if (questions[action] && !await askConfirm(questions[action], { block: 'block', revoke: 'cancel', reject: 'cancel', logout: 'logout' }[action] || 'save')) return;

    router.post(`/devices/${deviceId}/${action}`, {}, { preserveScroll: true });
};
</script>

<template>
    <Head :title="`${managedUser.name} — ${locale === 'ar' ? 'تفاصيل المستخدم' : 'User Details'}`" />

    <AppLayout
        :title="managedUser.name"
        :back="{ href: '/users', label: locale === 'ar' ? 'المستخدمون' : 'Users' }"
    >

        <!-- Summary & Edit -->
        <div data-tour="user-details" class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <FormCard :title="t('البيانات', 'Details')" :submit="t('حفظ البيانات', 'Save details')" :busy="editForm.processing" @submit="editForm.put(`/users/${managedUser.id}`, { preserveScroll: true })">
                <FormSection>
                    <AppInput v-model="editForm.name" class="wide" :label="t('الاسم', 'Name')" :placeholder="t('مثال: أحمد محمد', 'e.g. Ahmed Mohammed')" :error="editForm.errors.name" required />
                    <AppInput v-model="editForm.email" class="wide" type="email" dir="ltr" :label="t('البريد الإلكتروني', 'Email')" placeholder="name@example.com" :error="editForm.errors.email" required />
                    <AppInput v-model="editForm.password" type="password" autocomplete="new-password" :label="t('كلمة مرور جديدة', 'New password')" :placeholder="t('فارغة = بلا تغيير', 'Blank = no change')" :error="editForm.errors.password" />
                    <AppInput v-model="editForm.max_devices" type="number" dir="ltr" :label="t('عدد الأجهزة', 'Devices')" placeholder="2" :error="editForm.errors.max_devices" />
                </FormSection>
            </FormCard>

            <FormCard :title="t('الدور والحالة', 'Role and status')" :submit="t('حفظ الدور', 'Save role')" :busy="roleForm.processing" @submit="roleForm.put(`/users/${managedUser.id}/role`, { preserveScroll: true })">
                <template #header>
                    <AppBadge :variant="managedUser.is_active ? 'success' : 'danger'">{{ managedUser.is_active ? t('نشط', 'Active') : t('معطّل', 'Disabled') }}</AppBadge>
                </template>
                <FormSection>
                    <AppSelect v-model="roleForm.role_id" class="wide" :label="t('الدور', 'Role')" :options="roles.map((r) => ({ value: r.id, label: locale === 'ar' ? r.name_ar : r.name_en }))" :error="roleForm.errors.role_id" />
                    <div class="wide text-sm">
                        <p class="text-ink-secondary">{{ t('آخر دخول', 'Last login') }}</p>
                        <p class="mt-1 text-ink"><bdi>{{ managedUser.last_login_at ? new Date(managedUser.last_login_at).toLocaleString() : '-' }}</bdi> <bdi v-if="managedUser.last_login_ip" class="text-xs text-ink-secondary">({{ managedUser.last_login_ip }})</bdi></p>
                    </div>
                </FormSection>
                <template #more>
                    <AppButton :action="managedUser.is_active ? 'disable' : 'enable'" class="min-h-[44px]" @click="router.patch(`/users/${managedUser.id}/toggle-status`, {}, { preserveScroll: true })">{{ managedUser.is_active ? t('تعطيل الحساب', 'Disable account') : t('تفعيل الحساب', 'Enable account') }}</AppButton>
                </template>
            </FormCard>
        </div>

        <!-- User Subscription Management -->
        <FormCard
            data-tour="user-plan"
            :title="t('الاشتراك', 'Subscription')"
            :submit="t('تفعيل الاشتراك', 'Activate')"
            :busy="subForm.processing"
            :disabled="!subForm.plan_id || (needsSubjects && !subForm.subjects.length)"
            @submit="activateSubscription"
        >
            <FormSection v-if="activeSubscriptions.length" :title="t('الحالي', 'Current')">
                <div class="wide"><ActiveSubscriptions :subscriptions="activeSubscriptions" :stages="stages" :available="available" @cancel="cancelUserSubscription" /></div>
            </FormSection>
            <FormSection :title="t('اشتراك جديد', 'New plan')" :note="t('يُضاف إلى اشتراكاته ولا يلغيها.', 'It is added to the others.')">
                <AppSelect
                    v-model="subForm.plan_id"
                    add="plan"
                    :label="t('الباقة', 'Plan')"
                    :options="(plans || []).map((p) => ({
                            value: p.id,
                            label: `${locale === 'ar' ? p.name_ar : p.name_en} (${p.price} ر.س)`,
                        }))"
                    :error="subForm.errors.plan_id"
                />
                <AppInput v-model="subForm.coupon_code" dir="ltr" :label="t('كوبون خصم', 'Coupon')" placeholder="WELCOME20" :error="subForm.errors.coupon_code" />
                <div v-if="needsSubjects" class="wide"><SubjectPicks v-model="subForm.subjects" :plan="chosenPlan" :stages="stages" :available="available" /></div>
            </FormSection>
        </FormCard>

        <!-- Dynamic Permissions -->
        <FormCard
            data-tour="user-permissions"
            :title="t('الصلاحيات', 'Permissions')"
            :note="managedUser.role?.slug === 'admin' ? t('مدير النظام له كل الصلاحيات.', 'An admin has every permission.') : ''"
            :submit="t('حفظ الصلاحيات', 'Save permissions')"
            :disabled="managedUser.role?.slug === 'admin'"
            @submit="savePermissions"
        >
            <FormSection>
                <div class="wide grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <FormCheck v-for="perm in permissions" :key="perm.slug" :model-value="isEffective(perm.slug)" :disabled="managedUser.role?.slug === 'admin'" :label="locale === 'ar' ? perm.name_ar : perm.name_en" @update:model-value="togglePermission(perm.slug)" />
                </div>
            </FormSection>
        </FormCard>

        <!-- User Devices -->
        <AppCard data-tour="user-devices" :title="locale === 'ar' ? 'أجهزة المستخدم' : 'User Devices'" :padding="false">
            <div class="overflow-x-auto">
                <table class="stack-table w-full max-sm:px-4 text-sm text-start">
                    <thead class="bg-surface-subtle border-b border-border text-ink-secondary">
                        <tr>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الجهاز' : 'Device' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">IP</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الحالة' : 'Status' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'إجراءات' : 'Actions' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        <tr v-for="dev in managedUser.devices" :key="dev.id">
                            <td class="px-4 py-3 font-medium text-ink max-sm:flex-1">
                                {{ dev.device_name }}
                                <span class="block text-xs font-normal text-ink-muted">{{ lastSeen(dev.last_used_at) }}</span>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-ink-muted break-all max-sm:order-1 max-sm:w-full">{{ dev.ip_address }}</td>
                            <td class="px-4 py-3">
                                <AppBadge :variant="statusVariant(dev.status)">
                                    {{ statusLabel(dev.status) }}
                                </AppBadge>
                            </td>
                            <td v-if="dev.id === currentDeviceId" class="px-4 py-3 text-xs text-ink-muted max-sm:order-2 max-sm:w-full">{{ locale === 'ar' ? 'جهازك الحالي' : 'This device' }}</td>
                            <td v-else class="px-4 py-3 max-sm:order-2 max-sm:w-full">
                                <ActionBar>
                                    <AppButton action="publish" v-if="dev.status !== 'approved'" size="sm" @click="deviceAction(dev.id, 'approve')">
                                        {{ locale === 'ar' ? 'اعتماد' : 'Approve' }}
                                    </AppButton>
                                    <AppButton action="cancel" v-if="dev.status === 'pending'" size="sm" @click="deviceAction(dev.id, 'reject')">
                                        {{ locale === 'ar' ? 'رفض' : 'Reject' }}
                                    </AppButton>
                                    <AppButton action="cancel" v-if="dev.status === 'approved'" size="sm" @click="deviceAction(dev.id, 'revoke')">
                                        {{ locale === 'ar' ? 'إلغاء الاعتماد' : 'Revoke' }}
                                    </AppButton>
                                    <AppButton action="logout" size="sm" @click="deviceAction(dev.id, 'logout')">
                                        {{ locale === 'ar' ? 'خروج عن بُعد' : 'Logout' }}
                                    </AppButton>
                                    <AppButton action="block" v-if="dev.status !== 'blocked'" size="sm" @click="deviceAction(dev.id, 'block')">
                                        {{ locale === 'ar' ? 'حظر' : 'Block' }}
                                    </AppButton>
                                </ActionBar>
                            </td>
                        </tr>
                        <tr v-if="!managedUser.devices?.length">
                            <td colspan="4" class="px-4 py-5 text-center text-ink-muted">
                                {{ locale === 'ar' ? 'لا توجد أجهزة مسجلة لهذا المستخدم.' : 'No devices registered.' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </AppCard>
    </AppLayout>
</template>
