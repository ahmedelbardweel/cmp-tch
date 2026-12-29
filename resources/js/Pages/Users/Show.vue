<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import { useDeviceLabels } from '../../composables/useDeviceLabels';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppSelect from '../../Components/UI/AppSelect.vue';
import ActionBar from '../../Components/UI/ActionBar.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import ActiveSubscriptions from '../../Components/Content/ActiveSubscriptions.vue';
import SubjectPicks from '../../Components/Content/SubjectPicks.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';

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

const { locale } = useLocale();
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

const cancelUserSubscription = (subId) => {
    if (confirm(locale.value === 'ar' ? 'هل تريد إلغاء اشتراك هذا المستخدم؟' : 'Cancel this user subscription?')) {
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

const deviceAction = (deviceId, action) => {
    const questions = {
        block: locale.value === 'ar'
            ? 'تأكيد حظر الجهاز؟ تُنهى جلسته فوراً، وأي جهاز جديد على هذا الحساب سينتظر موافقتك.'
            : 'Block this device? Its session ends now, and any new device on this account will wait for your approval.',
        revoke: locale.value === 'ar' ? 'تأكيد إلغاء اعتماد الجهاز وإنهاء جلسته؟' : 'Revoke approval and end its session?',
        reject: locale.value === 'ar' ? 'تأكيد رفض الجهاز؟' : 'Reject this device?',
    };
    if (questions[action] && !window.confirm(questions[action])) return;

    router.post(`/devices/${deviceId}/${action}`, {}, { preserveScroll: true });
};
</script>

<template>
    <Head :title="`${managedUser.name} — ${locale === 'ar' ? 'تفاصيل المستخدم' : 'User Details'}`" />

    <AppLayout
        :title="managedUser.name"
        :intro="locale === 'ar' ? 'بيانات الحساب ودوره واشتراكه وأجهزته.' : 'Details, role, plan and devices.'"
        :back="{ href: '/users', label: locale === 'ar' ? 'المستخدمون' : 'Users' }"
    >

        <!-- Summary & Edit -->
        <div data-tour="user-details" class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <AppCard :title="locale === 'ar' ? 'تعديل البيانات والحد الأقصى للأجهزة' : 'Edit Profile & Device Limit'">
                <form @submit.prevent="editForm.put(`/users/${managedUser.id}`, { preserveScroll: true })" class="space-y-4">
                    <AppInput v-model="editForm.name" :placeholder="locale === 'ar' ? 'مثال: أحمد محمد' : 'e.g. Ahmed Mohammed'" :label="locale === 'ar' ? 'الاسم' : 'Name'" :error="editForm.errors.name" required />
                    <AppInput v-model="editForm.email" type="email" placeholder="name@example.com" :label="locale === 'ar' ? 'البريد الإلكتروني' : 'Email'" :error="editForm.errors.email" required />
                    <AppInput v-model="editForm.password" type="password" :placeholder="locale === 'ar' ? 'اتركها فارغة إن لم ترد تغييرها' : 'Leave blank to keep the current one'" :label="locale === 'ar' ? 'كلمة مرور جديدة (اختياري)' : 'New Password (optional)'" />
                    <AppInput v-model="editForm.max_devices" type="number" :placeholder="locale === 'ar' ? 'مثال: 2' : 'e.g. 2'" :label="locale === 'ar' ? 'عدد الأجهزة المسموحة' : 'Max Allowed Devices'" />
                    <AppButton type="submit" variant="primary" :disabled="editForm.processing">
                        {{ locale === 'ar' ? 'حفظ التغييرات' : 'Save Changes' }}
                    </AppButton>
                </form>
            </AppCard>

            <AppCard :title="locale === 'ar' ? 'الدور والحالة وآخر تسجيل دخول' : 'Role, Status & Last Login'">
                <div class="space-y-4">
                    <div class="p-3 rounded-[5px] bg-canvas border border-border text-sm space-y-1">
                        <p>
                            <span class="text-ink-muted">{{ locale === 'ar' ? 'الحالة:' : 'Status:' }}</span>
                            <AppBadge :variant="managedUser.is_active ? 'success' : 'danger'" class="ms-2">
                                {{ managedUser.is_active ? (locale === 'ar' ? 'نشط' : 'Active') : (locale === 'ar' ? 'معطل' : 'Inactive') }}
                            </AppBadge>
                        </p>
                        <p class="text-xs text-ink-secondary">
                            {{ locale === 'ar' ? 'آخر تسجيل دخول:' : 'Last login:' }}
                            {{ managedUser.last_login_at ? new Date(managedUser.last_login_at).toLocaleString() : '-' }}
                            <span v-if="managedUser.last_login_ip" class="font-mono">({{ managedUser.last_login_ip }})</span>
                        </p>
                    </div>

                    <form @submit.prevent="roleForm.put(`/users/${managedUser.id}/role`, { preserveScroll: true })" class="space-y-3">
                        <AppSelect
                            v-model="roleForm.role_id"
                            :label="locale === 'ar' ? 'تعيين الدور' : 'Assign Role'"
                            :options="roles.map((r) => ({ value: r.id, label: locale === 'ar' ? r.name_ar : r.name_en }))"
                        />
                        <div class="flex gap-2">
                            <AppButton type="submit" variant="primary" :disabled="roleForm.processing">
                                {{ locale === 'ar' ? 'تحديث الدور' : 'Update Role' }}
                            </AppButton>
                            <AppButton type="button" variant="secondary" @click="router.patch(`/users/${managedUser.id}/toggle-status`, {}, { preserveScroll: true })">
                                {{ managedUser.is_active ? (locale === 'ar' ? 'تعطيل الحساب' : 'Deactivate') : (locale === 'ar' ? 'تفعيل الحساب' : 'Activate') }}
                            </AppButton>
                        </div>
                    </form>
                </div>
            </AppCard>
        </div>

        <!-- User Subscription Management -->
        <AppCard
            data-tour="user-plan"
            :title="locale === 'ar' ? 'تفعيل وإدارة اشتراك المستخدم' : 'Activate & Manage User Subscription'"
            :subtitle="locale === 'ar' ? 'فعّل باقة لهذا المستخدم أو ألغِ أحد اشتراكاته. الاشتراك الجديد لا يلغي السابق.' : 'Activate a plan for this user or cancel one. A new plan does not cancel the others.'"
        >
            <div class="space-y-4">
                <ActiveSubscriptions v-if="activeSubscriptions.length" :subscriptions="activeSubscriptions" :stages="stages" :available="available" @cancel="cancelUserSubscription" />

                <SubjectPicks v-if="needsSubjects" v-model="subForm.subjects" :plan="chosenPlan" :stages="stages" :available="available" />

                <form @submit.prevent="activateSubscription" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                    <AppSelect
                        v-model="subForm.plan_id"
                        add="plan"
                        :label="locale === 'ar' ? 'اختر الباقة' : 'Select Plan'"
                        :options="(plans || []).map((p) => ({
                            value: p.id,
                            label: `${locale === 'ar' ? p.name_ar : p.name_en} (${p.price} ${p.currency})`,
                        }))"
                    />
                    <AppInput
                        v-model="subForm.coupon_code"
                        :label="locale === 'ar' ? 'كوبون خصم (اختياري)' : 'Coupon Code (optional)'"
                        placeholder="WELCOME20"
                    />
                    <AppButton type="submit" variant="primary" :disabled="subForm.processing || !subForm.plan_id || (needsSubjects && !subForm.subjects.length)">
                        {{ locale === 'ar' ? 'تفعيل الاشتراك الآن' : 'Activate Subscription' }}
                    </AppButton>
                </form>
            </div>
        </AppCard>

        <!-- Dynamic Permissions -->
        <AppCard
            data-tour="user-permissions"
            :title="locale === 'ar' ? 'منح وسحب الصلاحيات بشكل ديناميكي' : 'Dynamic User Permissions'"
            :subtitle="managedUser.role?.slug === 'admin' ? (locale === 'ar' ? 'مدير النظام يمتلك جميع الصلاحيات تلقائياً' : 'Admin automatically holds all permissions') : ''"
        >
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                <label
                    v-for="perm in permissions"
                    :key="perm.slug"
                    class="flex items-center gap-2.5 p-2.5 rounded-[5px] border border-border bg-canvas cursor-pointer text-sm"
                >
                    <input
                        type="checkbox"
                        :checked="isEffective(perm.slug)"
                        :disabled="managedUser.role?.slug === 'admin'"
                        @change="togglePermission(perm.slug)"
                        class="rounded-[5px] border-border text-primary"
                    />
                    <span class="text-ink">{{ locale === 'ar' ? perm.name_ar : perm.name_en }}</span>
                </label>
            </div>
            <div v-if="managedUser.role?.slug !== 'admin'" class="mt-4">
                <AppButton variant="primary" @click="savePermissions">
                    {{ locale === 'ar' ? 'حفظ الصلاحيات' : 'Save Permissions' }}
                </AppButton>
            </div>
        </AppCard>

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
                                    <AppButton v-if="dev.status !== 'approved'" variant="primary" size="sm" @click="deviceAction(dev.id, 'approve')">
                                        {{ locale === 'ar' ? 'اعتماد' : 'Approve' }}
                                    </AppButton>
                                    <AppButton v-if="dev.status === 'pending'" variant="secondary" size="sm" @click="deviceAction(dev.id, 'reject')">
                                        {{ locale === 'ar' ? 'رفض' : 'Reject' }}
                                    </AppButton>
                                    <AppButton v-if="dev.status === 'approved'" variant="secondary" size="sm" @click="deviceAction(dev.id, 'revoke')">
                                        {{ locale === 'ar' ? 'إلغاء الاعتماد' : 'Revoke' }}
                                    </AppButton>
                                    <AppButton variant="secondary" size="sm" @click="deviceAction(dev.id, 'logout')">
                                        {{ locale === 'ar' ? 'خروج عن بُعد' : 'Logout' }}
                                    </AppButton>
                                    <AppButton v-if="dev.status !== 'blocked'" variant="danger" size="sm" @click="deviceAction(dev.id, 'block')">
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
