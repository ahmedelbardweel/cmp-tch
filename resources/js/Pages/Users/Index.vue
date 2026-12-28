<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { wantsAdd } from '../../utils/quickAdd';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppSelect from '../../Components/UI/AppSelect.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppPagination from '../../Components/UI/AppPagination.vue';
import SubjectPicks from '../../Components/Content/SubjectPicks.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';

const props = defineProps({
    users: Object,
    roles: Array,
    plans: Array,
    stages: Array,
    available: Array,
    filters: Object,
});

const { locale } = useLocale();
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
const deleteUser = (user) => {
    const label = user?.name ? `${user.name} (${user.email})` : `#${user?.id ?? user}`;
    const id = user?.id ?? user;
    if (confirm(locale.value === 'ar' ? `تحذير: هل أنت متأكد من حذف الحساب «${label}» نهائياً؟ لا يمكن التراجع عن هذا الإجراء.` : `Warning: Permanently delete user "${label}"? This cannot be undone.`)) {
        router.delete(`/users/${id}`);
    }
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'المستخدمون' : 'Users'" />

    <AppLayout
        :title="locale === 'ar' ? 'المستخدمون' : 'Users'"
        :intro="locale === 'ar' ? 'ابحث عن معلم لتفعّل اشتراكه أو تعدّل حسابه.' : 'Find a teacher to give a plan or edit the account.'"
    >
        <template #actions>
            <AppButton data-tour="add" variant="primary" size="sm" @click="showCreate = !showCreate">
                {{ showCreate ? (locale === 'ar' ? 'إغلاق' : 'Close') : (locale === 'ar' ? '+ إضافة مستخدم' : '+ Add User') }}
            </AppButton>
        </template>
        <template #toolbar>
            <form @submit.prevent="applyFilters" class="w-full flex flex-col sm:flex-row gap-2.5 [&_label]:sr-only sm:[&>*:first-child]:flex-1 sm:[&>*:not(:first-child)]:min-w-36">
                <AppInput v-model="filterForm.search" :label="locale === 'ar' ? 'بحث' : 'Search'" :placeholder="locale === 'ar' ? 'الاسم أو البريد، مثال: أحمد' : 'Name or email, e.g. Ahmed'" />
                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-ink">{{ locale === 'ar' ? 'الدور' : 'Role' }}</label>
                    <select v-model="filterForm.role" class="w-full rounded-[5px] border border-border bg-surface px-3 py-2 text-[16px] text-ink">
                        <option value="">{{ locale === 'ar' ? 'كل الأدوار' : 'All roles' }}</option>
                        <option v-for="r in roles" :key="r.slug" :value="r.slug">{{ locale === 'ar' ? r.name_ar : r.name_en }}</option>
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-ink">{{ locale === 'ar' ? 'الحالة' : 'Status' }}</label>
                    <select v-model="filterForm.status" class="w-full rounded-[5px] border border-border bg-surface px-3 py-2 text-[16px] text-ink">
                        <option value="">{{ locale === 'ar' ? 'كل الحالات' : 'All statuses' }}</option>
                        <option value="active">{{ locale === 'ar' ? 'نشط' : 'Active' }}</option>
                        <option value="inactive">{{ locale === 'ar' ? 'معطل' : 'Inactive' }}</option>
                    </select>
                </div>
                <AppButton type="submit" variant="secondary">{{ locale === 'ar' ? 'تصفية' : 'Filter' }}</AppButton>
            </form>
        </template>

        <!-- Create User Panel -->
        <AppCard data-tour="form" v-if="showCreate" :title="locale === 'ar' ? 'إضافة مستخدم جديد' : 'Add New User'">
            <form @submit.prevent="submitCreate" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <AppInput v-model="createForm.name" :placeholder="locale === 'ar' ? 'مثال: أحمد محمد' : 'e.g. Ahmed Mohammed'" :label="locale === 'ar' ? 'الاسم' : 'Name'" :error="createForm.errors.name" required />
                <AppInput v-model="createForm.email" type="email" placeholder="name@example.com" :label="locale === 'ar' ? 'البريد الإلكتروني' : 'Email'" :error="createForm.errors.email" required />
                <AppInput v-model="createForm.password" type="password" :placeholder="locale === 'ar' ? '8 أحرف على الأقل' : 'At least 8 characters'" :label="locale === 'ar' ? 'كلمة المرور' : 'Password'" :error="createForm.errors.password" required />
                <AppSelect
                    v-model="createForm.role_id"
                    :label="locale === 'ar' ? 'الدور' : 'Role'"
                    :options="roles.map((r) => ({ value: r.id, label: locale === 'ar' ? r.name_ar : r.name_en }))"
                />
                <AppInput v-model="createForm.max_devices" type="number" :placeholder="locale === 'ar' ? 'مثال: 2' : 'e.g. 2'" :label="locale === 'ar' ? 'الحد الأقصى للأجهزة' : 'Max Devices'" />
                <div class="flex items-end">
                    <AppButton type="submit" variant="primary" :disabled="createForm.processing" class="w-full">
                        {{ locale === 'ar' ? 'حفظ المستخدم' : 'Create User' }}
                    </AppButton>
                </div>
            </form>
        </AppCard>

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

                    <dl class="grid grid-cols-2 gap-2.5 text-xs bg-canvas border border-border-subtle rounded-[5px] p-3">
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
                                {{ u.approved_devices_count }} / {{ u.max_devices }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">{{ locale === 'ar' ? 'آخر دخول' : 'Last Login' }}</dt>
                            <dd class="mt-0.5 text-ink-secondary truncate">
                                {{ u.last_login_at ? new Date(u.last_login_at).toLocaleString(locale === 'ar' ? 'ar-SA' : 'en-US', { dateStyle: 'short', timeStyle: 'short' }) : '—' }}
                            </dd>
                        </div>
                    </dl>

                    <div class="grid grid-cols-2 gap-2">
                        <a
                            v-if="whatsappUrl(u.phone)"
                            :href="whatsappUrl(u.phone)"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center justify-center gap-1.5 min-h-[42px] px-3 text-xs font-medium rounded-[5px] border border-[#25D366]/35 bg-[#25D366]/15 text-[#1B9E4B] dark:text-[#4ADE80] hover:bg-[#25D366]/25 transition"
                            :title="u.phone"
                        >
                            <span>{{ locale === 'ar' ? 'تواصل واتساب' : 'WhatsApp' }}</span>
                        </a>
                        <AppButton variant="soft" size="sm" class="min-h-[42px] w-full" @click="openSubscribeModal(u)">
                            {{ locale === 'ar' ? 'تفعيل اشتراك' : 'Subscribe' }}
                        </AppButton>
                        <Link :href="`/users/${u.id}`" class="w-full">
                            <AppButton variant="secondary" size="sm" class="min-h-[42px] w-full">{{ locale === 'ar' ? 'عرض التفاصيل' : 'Details' }}</AppButton>
                        </Link>
                        <AppButton variant="soft" size="sm" class="min-h-[42px] w-full" @click="toggleStatus(u.id)">
                            {{ u.is_active ? (locale === 'ar' ? 'تعطيل الحساب' : 'Disable') : (locale === 'ar' ? 'تفعيل الحساب' : 'Enable') }}
                        </AppButton>
                    </div>

                    <div class="pt-2 border-t border-border-subtle">
                        <AppButton variant="danger" size="sm" class="min-h-[42px] w-full" @click="deleteUser(u)">
                            {{ locale === 'ar' ? 'حذف المستخدم نهائياً' : 'Delete User Permanently' }}
                        </AppButton>
                    </div>
                </div>
                <p v-if="!users.data?.length" class="p-6 text-center text-sm text-ink-secondary">
                    {{ locale === 'ar' ? 'لا يوجد مستخدمون مطابقون.' : 'No matching users.' }}
                </p>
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
                            <td class="px-4 py-3 text-ink-secondary">{{ u.approved_devices_count }} / {{ u.max_devices }}</td>
                            <td class="px-4 py-3">
                                <AppBadge :variant="u.is_active ? 'success' : 'danger'">
                                    {{ u.is_active ? (locale === 'ar' ? 'نشط' : 'Active') : (locale === 'ar' ? 'معطل' : 'Inactive') }}
                                </AppBadge>
                            </td>
                            <td class="px-4 py-3 text-xs text-ink-muted">
                                {{ u.last_login_at ? new Date(u.last_login_at).toLocaleString() : '-' }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1.5">
                                    <a
                                        v-if="whatsappUrl(u.phone)"
                                        :href="whatsappUrl(u.phone)"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center justify-center gap-1.5 h-8 px-2.5 text-xs font-medium rounded-[5px] border border-[#25D366]/35 bg-[#25D366]/15 text-[#1B9E4B] dark:text-[#4ADE80] hover:bg-[#25D366]/25 transition"
                                        :title="u.phone"
                                    >
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-3.5 h-3.5 shrink-0">
                                            <path d="M12.031 2C6.51 2 2.02 6.49 2.02 12.011c0 1.766.462 3.49 1.339 5.01L2 22l5.107-1.339a9.963 9.963 0 0 0 4.924 1.298h.004c5.52 0 10.01-4.49 10.01-10.011C22.045 6.49 17.551 2 12.031 2Zm5.834 14.188c-.246.693-1.43 1.326-1.976 1.407-.502.075-1.153.106-1.86-.117-.428-.136-.978-.318-1.685-.622-2.966-1.278-4.902-4.267-5.05-4.464-.148-.197-1.206-1.604-1.206-3.06 0-1.455.763-2.171 1.034-2.467.27-.296.59-.37.787-.37.197 0 .394.002.566.01.182.009.426-.069.666.508.246.592.837 2.048.911 2.196.074.148.123.32.025.518-.099.197-.148.32-.296.493-.148.172-.31.385-.443.517-.148.148-.302.309-.13.605.172.296.766 1.264 1.645 2.048 1.13 1.008 2.083 1.321 2.379 1.469.296.148.468.123.64-.074.172-.197.738-.862.935-1.158.197-.296.394-.246.665-.148.271.099 1.724.813 2.02.961.296.148.493.222.567.345.074.123.074.714-.172 1.407Z" />
                                        </svg>
                                        <span>{{ locale === 'ar' ? 'واتساب' : 'WhatsApp' }}</span>
                                    </a>
                                    <AppButton variant="soft" size="sm" @click="openSubscribeModal(u)">
                                        {{ locale === 'ar' ? 'تفعيل اشتراك' : 'Subscribe' }}
                                    </AppButton>
                                    <Link :href="`/users/${u.id}`">
                                        <AppButton variant="secondary" size="sm">{{ locale === 'ar' ? 'تفاصيل' : 'Details' }}</AppButton>
                                    </Link>
                                    <AppButton variant="soft" size="sm" @click="toggleStatus(u.id)">
                                        {{ u.is_active ? (locale === 'ar' ? 'تعطيل' : 'Disable') : (locale === 'ar' ? 'تفعيل' : 'Enable') }}
                                    </AppButton>
                                    <AppButton variant="danger" size="sm" @click="deleteUser(u)">
                                        {{ locale === 'ar' ? 'حذف' : 'Delete' }}
                                    </AppButton>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <AppPagination :paginator="users" />
        </AppCard>
        <!-- Quick Activate Subscription Modal -->
        <div
            v-if="subscribeTarget"
            role="dialog"
            aria-modal="true"
            :aria-label="locale === 'ar' ? 'تفعيل اشتراك للمستخدم' : 'Activate User Subscription'"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            @click.self="closeSubscribeModal"
        >
            <div class="w-full max-w-md max-h-full overflow-y-auto bg-surface border border-border rounded-[5px] p-5 space-y-4">
                <div class="flex items-center justify-between gap-2 border-b border-border-subtle pb-3">
                    <div>
                        <h3 class="text-base font-semibold text-ink">
                            {{ locale === 'ar' ? 'تفعيل اشتراك للمستخدم' : 'Activate User Subscription' }}
                        </h3>
                        <p class="text-xs text-ink-muted mt-0.5">
                            {{ subscribeTarget.name }} ({{ subscribeTarget.email }})
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="closeSubscribeModal"
                        class="text-ink-muted hover:text-ink text-lg leading-none cursor-pointer"
                    >
                        ×
                    </button>
                </div>

                <form @submit.prevent="submitSubscribeModal" class="space-y-4">
                    <AppSelect
                        v-model="subModalForm.plan_id"
                        add="plan"
                        :label="locale === 'ar' ? 'اختر الباقة' : 'Select Plan'"
                        :options="(plans || []).map((p) => ({
                            value: p.id,
                            label: `${locale === 'ar' ? p.name_ar : p.name_en} (${p.price} ${p.currency})`,
                        }))"
                    />
                    <SubjectPicks v-if="needsSubjects" v-model="subModalForm.subjects" :plan="chosenPlan" :stages="stages" :available="available" />
                    <AppInput
                        v-model="subModalForm.coupon_code"
                        :label="locale === 'ar' ? 'كوبون خصم (اختياري)' : 'Coupon Code (optional)'"
                        placeholder="WELCOME20"
                    />

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <AppButton type="button" variant="secondary" @click="closeSubscribeModal">
                            {{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}
                        </AppButton>
                        <AppButton type="submit" variant="primary" :disabled="subModalForm.processing || !subModalForm.plan_id || (needsSubjects && !subModalForm.subjects.length)">
                            {{ locale === 'ar' ? 'تفعيل الاشتراك' : 'Activate' }}
                        </AppButton>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
