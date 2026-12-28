<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import AppPagination from '../../Components/UI/AppPagination.vue';

const props = defineProps({
    subscriptions: Object,
    canViewAll: Boolean,
    filters: Object,
});

const { locale } = useLocale();

const filterForm = ref({
    search: props.filters?.search || '',
    status: props.filters?.status || '',
});

const applyFilters = () => {
    router.get('/subscriptions/history', filterForm.value, { preserveState: true, replace: true });
};

const clearFilters = () => {
    filterForm.value.search = '';
    filterForm.value.status = '';
    router.get('/subscriptions/history', {}, { preserveState: true, replace: true });
};

const cancelSub = (id) => {
    if (confirm(locale.value === 'ar' ? 'هل تريد إلغاء هذا الاشتراك؟' : 'Cancel this subscription?')) {
        router.post(`/subscriptions/${id}/cancel`, {}, { preserveScroll: true });
    }
};

const statusVariant = (status) => {
    if (status === 'active') return 'success';
    if (status === 'pending') return 'accent';
    return 'neutral';
};

const statusLabel = (status) => {
    const ar = {
        active: 'نشط',
        pending: 'بانتظار الدفع',
        cancelled: 'ملغي',
        expired: 'منتهي',
    };
    const en = {
        active: 'Active',
        pending: 'Pending Payment',
        cancelled: 'Cancelled',
        expired: 'Expired',
    };
    return (locale.value === 'ar' ? ar[status] : en[status]) || status;
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'المشتركون' : 'Subscribers'" />

    <AppLayout
        :title="canViewAll ? (locale === 'ar' ? 'المشتركون' : 'Subscribers') : (locale === 'ar' ? 'اشتراكاتي السابقة' : 'Past subscriptions')"
        :intro="canViewAll ? (locale === 'ar' ? 'كل اشتراكات المعلمين مع حالتها وتاريخها.' : 'Every subscription with its status and dates.') : (locale === 'ar' ? 'كل ما اشتركت فيه مع المبلغ والتاريخ.' : 'Everything you subscribed to, with amounts and dates.')"
        :back="{ href: '/subscriptions', label: canViewAll ? (locale === 'ar' ? 'الباقات' : 'Plans') : (locale === 'ar' ? 'اشتراكي' : 'My subscription') }"
    >
        <template v-if="canViewAll" #toolbar>
            <form @submit.prevent="applyFilters" class="w-full flex flex-col sm:flex-row gap-2.5 [&_label]:sr-only sm:[&>*:first-child]:flex-1 sm:[&>*:not(:first-child)]:min-w-36">
                <AppInput
                    v-model="filterForm.search"
                    :label="locale === 'ar' ? 'بحث' : 'Search'"
                    :placeholder="
                        canViewAll
                            ? (locale === 'ar' ? 'المستخدم أو البريد أو الباقة، مثال: أحمد' : 'User, email or plan, e.g. Ahmed')
                            : (locale === 'ar' ? 'مثال: باقة المهارات الرقمية' : 'e.g. Digital Skills plan')
                    "
                />
                <div class="space-y-1.5">
                    <label for="sub-history-status" class="block text-sm font-medium text-ink">{{ locale === 'ar' ? 'الحالة' : 'Status' }}</label>
                    <select id="sub-history-status" v-model="filterForm.status" class="w-full min-h-[42px] rounded-[5px] border border-border bg-surface px-3 py-2 text-[16px] text-ink">
                        <option value="">{{ locale === 'ar' ? 'كل الحالات' : 'All statuses' }}</option>
                        <option value="active">{{ locale === 'ar' ? 'نشط' : 'Active' }}</option>
                        <option value="pending">{{ locale === 'ar' ? 'بانتظار الدفع' : 'Pending' }}</option>
                        <option value="cancelled">{{ locale === 'ar' ? 'ملغي' : 'Cancelled' }}</option>
                        <option value="expired">{{ locale === 'ar' ? 'منتهي' : 'Expired' }}</option>
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <AppButton type="submit" variant="primary" class="flex-1 min-h-[42px]">{{ locale === 'ar' ? 'تصفية' : 'Filter' }}</AppButton>
                    <AppButton v-if="filterForm.search || filterForm.status" type="button" variant="secondary" class="min-h-[42px]" @click="clearFilters">
                        {{ locale === 'ar' ? 'مسح' : 'Clear' }}
                    </AppButton>
                </div>
            </form>
        </template>
        <!-- Search & Filter -->

        <!-- Subscriptions Log Cards (Mobile) + Table (Desktop) -->
        <AppCard :padding="false">
            <div class="md:hidden divide-y divide-border-subtle">
                <div v-for="sub in subscriptions.data" data-tour="row" :key="`m-${sub.id}`" class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-semibold text-base text-ink">
                                {{ locale === 'ar' ? sub.plan?.name_ar : sub.plan?.name_en }}
                            </p>
                            <template v-if="canViewAll && sub.user">
                                <Link :href="`/users/${sub.user.id}`" class="text-xs font-medium text-primary-dark hover:underline block truncate mt-0.5">
                                    {{ sub.user.name }}
                                </Link>
                                <p class="text-xs text-ink-secondary truncate" dir="ltr">{{ sub.user.email }}</p>
                            </template>
                        </div>
                        <AppBadge :variant="statusVariant(sub.status)" class="shrink-0">{{ statusLabel(sub.status) }}</AppBadge>
                    </div>

                    <dl class="grid grid-cols-2 gap-2.5 text-xs bg-canvas border border-border-subtle rounded-[5px] p-3">
                        <div>
                            <dt class="text-ink-muted">{{ locale === 'ar' ? 'المبلغ المدفوع' : 'Amount' }}</dt>
                            <dd class="mt-0.5 font-bold text-ink tabular-nums">
                                {{ sub.final_price }} {{ sub.currency }}
                                <span v-if="Number(sub.discount_amount) > 0" class="block text-[11px] font-medium text-success">
                                    {{ locale === 'ar' ? `خصم -${sub.discount_amount}` : `Discount -${sub.discount_amount}` }}
                                </span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">{{ locale === 'ar' ? 'كوبون الخصم' : 'Coupon' }}</dt>
                            <dd class="mt-0.5">
                                <AppBadge v-if="sub.coupon" variant="accent">{{ sub.coupon.code }}</AppBadge>
                                <span v-else class="text-ink-secondary">—</span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">{{ locale === 'ar' ? 'تاريخ البداية' : 'Starts' }}</dt>
                            <dd class="mt-0.5 text-ink-secondary">{{ sub.starts_at ? new Date(sub.starts_at).toLocaleDateString() : '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">{{ locale === 'ar' ? 'تاريخ الانتهاء' : 'Ends' }}</dt>
                            <dd class="mt-0.5 text-ink-secondary">{{ sub.ends_at ? new Date(sub.ends_at).toLocaleDateString() : '—' }}</dd>
                        </div>
                    </dl>

                    <div v-if="sub.status === 'active'" class="pt-1">
                        <AppButton variant="soft" size="sm" class="w-full min-h-[42px]" @click="cancelSub(sub.id)">
                            {{ locale === 'ar' ? 'إلغاء الاشتراك' : 'Cancel Subscription' }}
                        </AppButton>
                    </div>
                </div>

                <div v-if="!subscriptions.data?.length" class="py-8 px-4 text-center space-y-2.5">
                    <p class="text-sm font-semibold text-ink">
                        {{ locale === 'ar' ? 'لا توجد اشتراكات مسجلة حالياً' : 'No subscriptions recorded yet' }}
                    </p>
                    <p class="text-xs text-ink-secondary max-w-sm mx-auto leading-relaxed">
                        {{ locale === 'ar' ? 'سيظهر هنا سجل جميع الاشتراكات وتواريخها وحالاتها فور إتمام أول اشتراك.' : 'All subscription records, dates, and statuses will appear here once created.' }}
                    </p>
                    <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                        <AppButton v-if="filterForm.search || filterForm.status" variant="secondary" size="sm" @click="clearFilters">
                            {{ locale === 'ar' ? 'إعادة ضبط التصفية' : 'Reset Filters' }}
                        </AppButton>
                        <Link href="/subscriptions">
                            <AppButton variant="primary" size="sm">
                                {{ locale === 'ar' ? 'استعراض الباقات' : 'Browse Plans' }}
                            </AppButton>
                        </Link>
                    </div>
                </div>
            </div>

            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead class="bg-surface-subtle border-b border-border text-ink-secondary">
                        <tr>
                            <th v-if="canViewAll" class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'المستخدم' : 'User' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الباقة' : 'Plan' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الكوبون' : 'Coupon' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'المبلغ' : 'Amount' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الحالة' : 'Status' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'تاريخ البداية' : 'Starts' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'تاريخ الانتهاء' : 'Ends' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'إجراء' : 'Action' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        <tr v-for="sub in subscriptions.data" :key="sub.id" class="hover:bg-canvas transition">
                            <td v-if="canViewAll" class="px-4 py-3">
                                <Link v-if="sub.user" :href="`/users/${sub.user.id}`" class="font-medium text-primary-dark hover:underline block">
                                    {{ sub.user.name }}
                                </Link>
                                <span class="text-xs text-ink-muted">{{ sub.user?.email }}</span>
                            </td>
                            <td class="px-4 py-3 font-medium text-ink">
                                {{ locale === 'ar' ? sub.plan?.name_ar : sub.plan?.name_en }}
                            </td>
                            <td class="px-4 py-3">
                                <AppBadge v-if="sub.coupon" variant="accent">{{ sub.coupon.code }}</AppBadge>
                                <span v-else class="text-xs text-ink-muted">-</span>
                            </td>
                            <td class="px-4 py-3 text-ink">
                                <span class="font-semibold">{{ sub.final_price }} {{ sub.currency }}</span>
                                <span v-if="Number(sub.discount_amount) > 0" class="block text-xs text-success">
                                    -{{ sub.discount_amount }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <AppBadge :variant="statusVariant(sub.status)">{{ statusLabel(sub.status) }}</AppBadge>
                            </td>
                            <td class="px-4 py-3 text-xs text-ink-muted">
                                {{ sub.starts_at ? new Date(sub.starts_at).toLocaleDateString() : '-' }}
                            </td>
                            <td class="px-4 py-3 text-xs text-ink-muted">
                                {{ sub.ends_at ? new Date(sub.ends_at).toLocaleDateString() : '-' }}
                            </td>
                            <td class="px-4 py-3">
                                <AppButton
                                    v-if="sub.status === 'active'"
                                    variant="soft"
                                    size="sm"
                                    @click="cancelSub(sub.id)"
                                >
                                    {{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}
                                </AppButton>
                                <span v-else class="text-xs text-ink-muted">-</span>
                            </td>
                        </tr>
                        <tr v-if="!subscriptions.data.length">
                            <td :colspan="canViewAll ? 8 : 7" class="px-4 py-6 text-center text-ink-muted">
                                {{ locale === 'ar' ? 'لا توجد اشتراكات مسجلة.' : 'No subscriptions found.' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <AppPagination :paginator="subscriptions" />
        </AppCard>
    </AppLayout>
</template>
