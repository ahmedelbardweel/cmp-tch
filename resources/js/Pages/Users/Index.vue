<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { wantsAdd } from '../../utils/quickAdd';
import { useNames } from '../../composables/useNames';
import AppLayout from '../../Layouts/AppLayout.vue';
import EmptyState from '../../Components/UI/EmptyState.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppSelect from '../../Components/UI/AppSelect.vue';
import ActionBar from '../../Components/UI/ActionBar.vue';
import FormCard from '../../Components/Form/FormCard.vue';
import FormSection from '../../Components/Form/FormSection.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AccountTabs from '../../Components/UI/AccountTabs.vue';
import SearchBox from '../../Components/UI/SearchBox.vue';
import AppPagination from '../../Components/UI/AppPagination.vue';
import SubjectPicks from '../../Components/Content/SubjectPicks.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import { askConfirm } from '../../utils/confirm';

const props = defineProps({
    users: Object,
    roles: Array,
    plans: Array,
    stages: Array,
    available: Array,
    filters: Object,
    pendingDevices: { type: Number, default: 0 },
});

const { locale, t } = useNames();
const canDevices = (usePage().props.auth?.user?.permissions || []).includes('devices.view');
const showCreate = ref(wantsAdd(usePage().url));
const subscribeTarget = ref(null);

const subModalForm = useForm({
    plan_id: props.plans?.[0]?.id || '',
    coupon_code: '',
    subjects: [],
});
const chosenPlan = computed(() => props.plans?.find((p) => p.id === Number(subModalForm.plan_id)));
const needsSubjects = computed(() => Boolean(chosenPlan.value?.subjects_limit));

const planNames = (user) => [...new Set(user.subscriptions.map((s) => (locale.value === 'ar' ? s.plan?.name_ar : s.plan?.name_en)))].join(' + ');

const openSubscribeModal = (user) => {
    subscribeTarget.value = user;
    subModalForm.plan_id = props.plans?.[0]?.id || '';
    subModalForm.coupon_code = '';
    subModalForm.subjects = [];
};

const closeSubscribeModal = () => {
    subscribeTarget.value = null;
};

const submitSubscribeModal = () => {
    if (!subscribeTarget.value) return;
    subModalForm.post(`/users/${subscribeTarget.value.id}/subscription`, {
        preserveScroll: true,
        onSuccess: () => closeSubscribeModal(),
    });
};

const filterForm = ref({
    search: props.filters?.search || '',
    role: props.filters?.role || '',
    status: props.filters?.status || '',
});

const createForm = useForm({
    name: '',
    email: '',
    password: '',
    role_id: props.roles.find((r) => r.slug === 'teacher')?.id || props.roles[0]?.id || '',
    max_devices: 2,
    is_active: true,
});

const applyFilters = () => {
    router.get('/users', filterForm.value, { preserveState: true, replace: true });
};

const submitCreate = () => {
    createForm.post('/users', {
        onSuccess: () => {
            createForm.reset('name', 'email', 'password');
            showCreate.value = false;
        },
    });
};

const whatsappUrl = (phone) => {
    if (!phone) return null;
    let digits = String(phone).replace(/\D+/g, '');
    if (digits.startsWith('00')) digits = digits.slice(2);
    if (digits.startsWith('05') && digits.length === 10) digits = '966' + digits.slice(1);
    else if (digits.startsWith('5') && digits.length === 9) digits = '966' + digits;
    return digits ? `https://wa.me/${digits}` : null;
};

const toggleStatus = (id) => router.patch(`/users/${id}/toggle-status`, {}, { preserveScroll: true });

const onModalKeydown = (e) => {
    if (e.key === 'Escape' && subscribeTarget.value) {
        closeSubscribeModal();
    }
};

onMounted(() => document.addEventListener('keydown', onModalKeydown));
onUnmounted(() => document.removeEventListener('keydown', onModalKeydown));
const deleteUser = async (user) => {
    const label = user?.name ? `${user.name} (${user.email})` : `#${user?.id ?? user}`;
    const id = user?.id ?? user;
    if (await askConfirm(locale.value === 'ar' ? `حذف الحساب «${label}» نهائيًا؟ لا يمكن التراجع عن هذا الإجراء.` : `Warning: Permanently delete user "${label}"? This cannot be undone.`)) {
        router.delete(`/users/${id}`);
    }
};
</script>

<template>
    <Head :title="t('المستخدمون والأجهزة', 'Users & devices')" />

    <AppLayout
        :title="t('المستخدمون والأجهزة', 'Users & devices')"
    >
        <template #actions>
            <AppButton :action="showCreate ? 'cancel' : 'add'" data-tour="add" :aria-expanded="showCreate" @click="showCreate = !showCreate">{{ showCreate ? t('إغلاق', 'Close') : t('إضافة مستخدم', 'Add user') }}</AppButton>
        </template>
        <template #toolbar>
            <AccountTabs active="users" :pending="pendingDevices" :search="filters?.search || ''" />
            <SearchBox v-model="filterForm.search" class="w-full sm:flex-1" :label="t('ابحث عن مستخدم', 'Search users')" :placeholder="t('الاسم أو البريد أو الجوال', 'Name, email or phone')" @search="applyFilters" />
            <form @submit.prevent="applyFilters" class="w-full flex flex-col sm:flex-row gap-3 [&_label]:sr-only sm:[&>*]:min-w-44">
                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-ink">{{ locale === 'ar' ? 'الدور' : 'Role' }}</label>
                    <select v-model="filterForm.role" @change="applyFilters" class="w-full rounded-ctl border border-border bg-surface px-3 py-2 text-[16px] text-ink">
                        <option value="">{{ locale === 'ar' ? 'كل الأدوار' : 'All roles' }}</option>
                        <option v-for="r in roles" :key="r.slug" :value="r.slug">{{ locale === 'ar' ? r.name_ar : r.name_en }}</option>
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-ink">{{ locale === 'ar' ? 'الحالة' : 'Status' }}</label>
                    <select v-model="filterForm.status" @change="applyFilters" class="w-full rounded-ctl border border-border bg-surface px-3 py-2 text-[16px] text-ink">
                        <option value="">{{ locale === 'ar' ? 'كل الحالات' : 'All statuses' }}</option>
                        <option value="active">{{ locale === 'ar' ? 'نشط' : 'Active' }}</option>
                        <option value="inactive">{{ locale === 'ar' ? 'معطل' : 'Inactive' }}</option>
                    </select>
                </div>
            </form>
        </template>

        <!-- Create User Panel -->
        <FormCard v-if="showCreate" data-tour="form" :title="t('مستخدم جديد', 'New user')" :submit="t('حفظ المستخدم', 'Save user')" :busy="createForm.processing" @submit="submitCreate" @cancel="showCreate = false">
            <FormSection :title="t('الحساب', 'Account')">
                <AppInput v-model="createForm.name" class="wide" :label="t('الاسم', 'Name')" :placeholder="t('مثال: أحمد محمد', 'e.g. Ahmed Mohammed')" :error="createForm.errors.name" required />
                <AppInput v-model="createForm.email" type="email" dir="ltr" :label="t('البريد الإلكتروني', 'Email')" placeholder="name@example.com" :error="createForm.errors.email" required />
                <AppInput v-model="createForm.password" type="password" autocomplete="new-password" :label="t('كلمة المرور', 'Password')" :placeholder="t('8 أحرف على الأقل', 'At least 8 characters')" :error="createForm.errors.password" required />
            </FormSection>
            <FormSection :title="t('الصلاحية', 'Access')">
                <AppSelect v-model="createForm.role_id" :label="t('الدور', 'Role')" :options="roles.map((r) => ({ value: r.id, label: locale === 'ar' ? r.name_ar : r.name_en }))" :error="createForm.errors.role_id" required />
                <AppInput v-model="createForm.max_devices" type="number" dir="ltr" placeholder="2" :label="t('عدد الأجهزة', 'Devices')" :error="createForm.errors.max_devices" />
            </FormSection>
        </FormCard>

        <!-- Filters -->

        <!-- Users Mobile Cards + Desktop Table -->
        <AppCard :padding="false">
            <!-- Mobile Cards -->
            <div class="md:hidden divide-y divide-border-subtle">
                <div v-for="u in users.data" data-tour="row" :key="`m-${u.id}`" class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <Link :href="`/users/${u.id}`" class="font-semibold text-base text-primary-dark hover:underline block truncate">
                                {{ u.name }}
                            </Link>
                            <p class="text-xs text-ink-secondary truncate mt-0.5" dir="ltr">{{ u.email }}</p>
                        </div>
                        <AppBadge :variant="u.is_active ? 'success' : 'danger'" class="shrink-0">
                            {{ u.is_active ? (locale === 'ar' ? 'نشط' : 'Active') : (locale === 'ar' ? 'معطل' : 'Inactive') }}
                        </AppBadge>
                    </div>

                    <dl class="grid grid-cols-2 gap-3 text-xs bg-canvas border border-border-subtle rounded-card p-3">
                        <div>
                            <dt class="text-ink-muted">{{ locale === 'ar' ? 'الدور' : 'Role' }}</dt>
                            <dd class="mt-0.5 font-medium text-ink">
                                {{ u.role ? (locale === 'ar' ? u.role.name_ar : u.role.name_en) : '—' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">{{ locale === 'ar' ? 'الاشتراك' : 'Subscription' }}</dt>
                            <dd class="mt-0.5 font-medium text-ink">
                                <span v-if="u.subscriptions?.length" class="text-success">
                                    {{ planNames(u) }}
                                </span>
                                <span v-else class="text-ink-secondary">{{ locale === 'ar' ? 'غير مشترك' : 'None' }}</span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">{{ locale === 'ar' ? 'الأجهزة المعتمدة' : 'Devices' }}</dt>
                            <dd class="mt-0.5 font-semibold text-ink tabular-nums">
                                <component :is="canDevices ? Link : 'span'" :href="`/devices?search=${encodeURIComponent(u.email)}`" class="text-primary-dark underline underline-offset-4">{{ u.approved_devices_count }} / {{ u.max_devices }}</component>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">{{ locale === 'ar' ? 'آخر دخول' : 'Last Login' }}</dt>
                            <dd class="mt-0.5 text-ink-secondary truncate">
                                {{ u.last_login_at ? new Date(u.last_login_at).toLocaleString(locale === 'ar' ? 'ar-SA' : 'en-US', { dateStyle: 'short', timeStyle: 'short' }) : '—' }}
                            </dd>
                        </div>
                    </dl>

                    <ActionBar wide>
                    <a
                        v-if="whatsappUrl(u.phone)"
                        :href="whatsappUrl(u.phone)"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="is-icon"
                        :title="`${t('واتساب', 'WhatsApp')} ${u.phone}`"
                        :aria-label="t('واتساب', 'WhatsApp')"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-4 h-4 shrink-0 text-[#1B9E4B] dark:text-[#4ADE80]">
                            <path d="M12.031 2C6.51 2 2.02 6.49 2.02 12.011c0 1.766.462 3.49 1.339 5.01L2 22l5.107-1.339a9.963 9.963 0 0 0 4.924 1.298h.004c5.52 0 10.01-4.49 10.01-10.011C22.045 6.49 17.551 2 12.031 2Zm5.834 14.188c-.246.693-1.43 1.326-1.976 1.407-.502.075-1.153.106-1.86-.117-.428-.136-.978-.318-1.685-.622-2.966-1.278-4.902-4.267-5.05-4.464-.148-.197-1.206-1.604-1.206-3.06 0-1.455.763-2.171 1.034-2.467.27-.296.59-.37.787-.37.197 0 .394.002.566.01.182.009.426-.069.666.508.246.592.837 2.048.911 2.196.074.148.123.32.025.518-.099.197-.148.32-.296.493-.148.172-.31.385-.443.517-.148.148-.302.309-.13.605.172.296.766 1.264 1.645 2.048 1.13 1.008 2.083 1.321 2.379 1.469.296.148.468.123.64-.074.172-.197.738-.862.935-1.158.197-.296.394-.246.665-.148.271.099 1.724.813 2.02.961.296.148.493.222.567.345.074.123.074.714-.172 1.407Z" />
                        </svg>
                    </a>
                    <AppButton action="subscribe" variant="secondary" size="sm" @click="openSubscribeModal(u)">
                        {{ locale === 'ar' ? 'اشتراك' : 'Subscribe' }}
                    </AppButton>
                    <Link :href="`/users/${u.id}`">
                        <AppButton action="view" size="sm">{{ locale === 'ar' ? 'تفاصيل' : 'Details' }}</AppButton>
                    </Link>
                    <AppButton :action="u.is_active ? 'disable' : 'enable'" size="sm" class="is-icon" :title="u.is_active ? t('تعطيل', 'Disable') : t('تفعيل', 'Enable')" :aria-label="u.is_active ? t('تعطيل', 'Disable') : t('تفعيل', 'Enable')" @click="toggleStatus(u.id)" />
                    <AppButton action="delete" size="sm" class="is-icon" :title="t('حذف', 'Delete')" :aria-label="t('حذف', 'Delete')" @click="deleteUser(u)" />
                </ActionBar>
                </div>
                <EmptyState v-if="!users.data?.length" icon="users" :text="locale === 'ar' ? 'لا يوجد مستخدمون مطابقون' : 'No matching users'" />
            </div>

            <!-- Desktop Table -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead class="bg-surface-subtle border-b border-border text-ink-secondary">
                        <tr>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'المستخدم' : 'User' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الدور' : 'Role' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الاشتراك' : 'Subscription' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الأجهزة' : 'Devices' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الحالة' : 'Status' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'آخر دخول' : 'Last Login' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'إجراءات' : 'Actions' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        <tr v-for="u in users.data" :key="u.id" class="hover:bg-canvas transition">
                            <td class="px-4 py-3">
                                <Link :href="`/users/${u.id}`" class="font-medium text-primary-dark hover:underline block">{{ u.name }}</Link>
                                <span class="text-xs text-ink-muted">{{ u.email }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <AppBadge variant="primary">{{ u.role ? (locale === 'ar' ? u.role.name_ar : u.role.name_en) : '-' }}</AppBadge>
                            </td>
                            <td class="px-4 py-3">
                                <AppBadge v-if="u.subscriptions?.length" variant="success">
                                    {{ planNames(u) }}
                                </AppBadge>
                                <span v-else class="text-xs text-ink-muted">{{ locale === 'ar' ? 'غير مشترك' : 'None' }}</span>
                            </td>
                            <td class="px-4 py-3"><component :is="canDevices ? Link : 'span'" :href="`/devices?search=${encodeURIComponent(u.email)}`" :title="t('أجهزته', 'Devices')" class="tabular-nums text-primary-dark underline underline-offset-4">{{ u.approved_devices_count }} / {{ u.max_devices }}</component></td>
                            <td class="px-4 py-3">
                                <AppBadge :variant="u.is_active ? 'success' : 'danger'">
                                    {{ u.is_active ? (locale === 'ar' ? 'نشط' : 'Active') : (locale === 'ar' ? 'معطل' : 'Inactive') }}
                                </AppBadge>
                            </td>
                            <td class="px-4 py-3 text-xs text-ink-muted">
                                {{ u.last_login_at ? new Date(u.last_login_at).toLocaleString() : '-' }}
                            </td>
                            <td class="px-4 py-3">
                                <ActionBar class="!flex-nowrap">
                                    <a
                                        v-if="whatsappUrl(u.phone)"
                                        :href="whatsappUrl(u.phone)"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="is-icon"
                                        :title="`${t('واتساب', 'WhatsApp')} ${u.phone}`"
                                        :aria-label="t('واتساب', 'WhatsApp')"
                                    >
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-4 h-4 shrink-0 text-[#1B9E4B] dark:text-[#4ADE80]">
                                            <path d="M12.031 2C6.51 2 2.02 6.49 2.02 12.011c0 1.766.462 3.49 1.339 5.01L2 22l5.107-1.339a9.963 9.963 0 0 0 4.924 1.298h.004c5.52 0 10.01-4.49 10.01-10.011C22.045 6.49 17.551 2 12.031 2Zm5.834 14.188c-.246.693-1.43 1.326-1.976 1.407-.502.075-1.153.106-1.86-.117-.428-.136-.978-.318-1.685-.622-2.966-1.278-4.902-4.267-5.05-4.464-.148-.197-1.206-1.604-1.206-3.06 0-1.455.763-2.171 1.034-2.467.27-.296.59-.37.787-.37.197 0 .394.002.566.01.182.009.426-.069.666.508.246.592.837 2.048.911 2.196.074.148.123.32.025.518-.099.197-.148.32-.296.493-.148.172-.31.385-.443.517-.148.148-.302.309-.13.605.172.296.766 1.264 1.645 2.048 1.13 1.008 2.083 1.321 2.379 1.469.296.148.468.123.64-.074.172-.197.738-.862.935-1.158.197-.296.394-.246.665-.148.271.099 1.724.813 2.02.961.296.148.493.222.567.345.074.123.074.714-.172 1.407Z" />
                                        </svg>
                                    </a>
                                    <AppButton action="subscribe" variant="secondary" size="sm" @click="openSubscribeModal(u)">
                                        {{ locale === 'ar' ? 'اشتراك' : 'Subscribe' }}
                                    </AppButton>
                                    <Link :href="`/users/${u.id}`">
                                        <AppButton action="view" size="sm">{{ locale === 'ar' ? 'تفاصيل' : 'Details' }}</AppButton>
                                    </Link>
                                    <AppButton :action="u.is_active ? 'disable' : 'enable'" size="sm" class="is-icon" :title="u.is_active ? t('تعطيل', 'Disable') : t('تفعيل', 'Enable')" :aria-label="u.is_active ? t('تعطيل', 'Disable') : t('تفعيل', 'Enable')" @click="toggleStatus(u.id)" />
                                    <AppButton action="delete" size="sm" class="is-icon" :title="t('حذف', 'Delete')" :aria-label="t('حذف', 'Delete')" @click="deleteUser(u)" />
                                </ActionBar>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <AppPagination :paginator="users" />
        </AppCard>
        <!-- Quick Activate Subscription Modal -->
        <Transition name="leave">
        <div
            v-if="subscribeTarget"
            role="dialog"
            aria-modal="true"
            :aria-label="locale === 'ar' ? 'تفعيل اشتراك للمستخدم' : 'Activate User Subscription'"
            class="fade-in fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            @click.self="closeSubscribeModal"
        >
            <FormCard
                class="sheet window-in w-full max-w-md max-h-full overflow-y-auto"
                :title="t('تفعيل اشتراك', 'Activate a plan')"
                :note="`${subscribeTarget.name} (${subscribeTarget.email})`"
                :submit="t('تفعيل الاشتراك', 'Activate')"
                :busy="subModalForm.processing"
                :disabled="!subModalForm.plan_id || (needsSubjects && !subModalForm.subjects.length)"
                @submit="submitSubscribeModal"
                @cancel="closeSubscribeModal"
            >
                <FormSection>
                    <AppSelect
                        v-model="subModalForm.plan_id"
                        class="wide"
                        add="plan"
                        :label="t('الباقة', 'Plan')"
                        :options="(plans || []).map((p) => ({
                            value: p.id,
                            label: `${locale === 'ar' ? p.name_ar : p.name_en} (${p.price} ر.س)`,
                        }))"
                        :error="subModalForm.errors.plan_id"
                    />
                    <div v-if="needsSubjects" class="wide"><SubjectPicks v-model="subModalForm.subjects" :plan="chosenPlan" :stages="stages" :available="available" /></div>
                    <AppInput v-model="subModalForm.coupon_code" class="wide" dir="ltr" :label="t('كوبون خصم', 'Coupon')" placeholder="WELCOME20" :error="subModalForm.errors.coupon_code" />
                </FormSection>
            </FormCard>
        </div>
        </Transition>
    </AppLayout>
</template>
