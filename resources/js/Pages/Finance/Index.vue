<script setup>
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import SearchBox from '../../Components/UI/SearchBox.vue';
import AppPagination from '../../Components/UI/AppPagination.vue';

const props = defineProps({
    summary: Object,
    invoices: Object,
    transactions: Object,
    filters: Object,
    period: { type: Object, default: null },
});

const { locale, t } = useNames();
const activeTab = ref(props.filters?.tab || 'invoices');
const filterForm = ref({
    search: props.filters?.search || '',
    status: props.filters?.status || '',
    from: props.filters?.from || '',
    to: props.filters?.to || '',
});
const days = () => ({ from: filterForm.value.from || undefined, to: filterForm.value.to || undefined });

const switchTab = (tab) => {
    activeTab.value = tab;
    filterForm.value.status = '';
    filterForm.value.search = '';
    router.get('/finance', { tab, ...days() }, { preserveState: true, replace: true });
};

const applyFilters = () => {
    router.get('/finance', {
        tab: activeTab.value,
        search: filterForm.value.search || undefined,
        status: filterForm.value.status || undefined,
        ...days(),
    }, { preserveState: true, replace: true });
};

const markPaid = (invoiceId) => {
    router.post(`/finance/invoices/${invoiceId}/mark-paid`, {}, { preserveScroll: true });
};

const refundTxn = (txnId) => {
    if (confirm(locale.value === 'ar' ? 'هل أنت متأكد من تنفيذ الاسترداد المالي لهذه العملية؟' : 'Process a refund for this transaction?')) {
        router.post(`/finance/transactions/${txnId}/refund`, {}, { preserveScroll: true });
    }
};

// This month, last month, this year: the days accountants ask for most
const pad = (n) => String(n).padStart(2, '0');
const ranges = computed(() => {
    const now = new Date();
    const [year, month] = [now.getFullYear(), now.getMonth()];
    const range = (y, m, y2, m2) => ({ from: `${y}-${pad(m + 1)}-01`, to: `${y2}-${pad(m2 + 1)}-${pad(new Date(y2, m2 + 1, 0).getDate())}` });
    const last = new Date(year, month - 1, 1);
    return [
        { label: t('هذا الشهر', 'This month'), ...range(year, month, year, month) },
        { label: t('الشهر الماضي', 'Last month'), ...range(last.getFullYear(), last.getMonth(), last.getFullYear(), last.getMonth()) },
        { label: t('هذا العام', 'This year'), ...range(year, 0, year, 11) },
        { label: t('كل الفترات', 'All time'), from: '', to: '' },
    ];
});
const isRange = (range) => filterForm.value.from === range.from && filterForm.value.to === range.to;
const pickRange = ({ from, to }) => {
    Object.assign(filterForm.value, { from, to });
    applyFilters();
};

// The file holds the invoices of the chosen days and status
const exportUrl = computed(() => {
    const query = new URLSearchParams(Object.entries({ ...days(), status: activeTab.value === 'invoices' ? filterForm.value.status : '' }).filter(([, value]) => value));
    return `/finance/export${query.size ? `?${query}` : ''}`;
});

const statusLabel = (status) => {
    const ar = {
        paid: 'مدفوعة',
        completed: 'مكتملة',
        pending: 'معلقة',
        refunded: 'مستردة',
        failed: 'فاشلة',
    };
    const en = {
        paid: 'Paid',
        completed: 'Completed',
        pending: 'Pending',
        refunded: 'Refunded',
        failed: 'Failed',
    };
    return (locale.value === 'ar' ? ar[status] : en[status]) || status;
};

const typeLabel = (type) => {
    if (type === 'refund') return locale.value === 'ar' ? 'استرداد' : 'Refund';
    if (type === 'payment') return locale.value === 'ar' ? 'دفع' : 'Payment';
    return type;
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'الفواتير والإيرادات' : 'Invoices & Revenue'" />

    <AppLayout
        :title="locale === 'ar' ? 'الفواتير والإيرادات' : 'Invoices & Revenue'"
        :intro="locale === 'ar' ? 'ما دخل من الاشتراكات والمتجر، وفاتورة كل عملية.' : 'What came in from plans and the store, with every invoice.'"
    >
        <template #actions>
            <a :href="exportUrl" data-tour="export" class="w-full sm:w-auto">
                <AppButton variant="secondary" size="sm" class="w-full sm:w-auto min-h-[42px]">{{ t('تنزيل Excel', 'Download Excel') }}</AppButton>
            </a>
        </template>
        <template #toolbar>
            <div role="tablist" :aria-label="locale === 'ar' ? 'أقسام المالية' : 'Finance Sections'" class="w-full grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 ">
                <button
                    type="button"
                    role="tab"
                    :aria-selected="activeTab === 'invoices'"
                    @click="switchTab('invoices')"
                    :class="[
                        'min-h-[44px] sm:min-h-0 px-3 sm:px-4 py-2 text-xs sm:text-sm font-semibold rounded-[5px] border transition cursor-pointer inline-flex items-center justify-center gap-2',
                        activeTab === 'invoices'
                            ? 'bg-primary text-white border-primary'
                            : 'bg-canvas text-ink-secondary border-border hover:text-ink hover:bg-surface-subtle',
                    ]"
                >
                    <span>{{ locale === 'ar' ? 'الفواتير' : 'Invoices' }}</span>
                    <span :class="['px-1.5 py-0.5 rounded-[4px] text-xs tabular-nums', activeTab === 'invoices' ? 'bg-white/20 text-white' : 'bg-surface-subtle text-ink']">{{ invoices.total }}</span>
                </button>

                <button
                    type="button"
                    role="tab"
                    :aria-selected="activeTab === 'transactions'"
                    @click="switchTab('transactions')"
                    :class="[
                        'min-h-[44px] sm:min-h-0 px-3 sm:px-4 py-2 text-xs sm:text-sm font-semibold rounded-[5px] border transition cursor-pointer inline-flex items-center justify-center gap-2',
                        activeTab === 'transactions'
                            ? 'bg-primary text-white border-primary'
                            : 'bg-canvas text-ink-secondary border-border hover:text-ink hover:bg-surface-subtle',
                    ]"
                >
                    <span>{{ locale === 'ar' ? 'المعاملات المالية' : 'Transactions' }}</span>
                    <span :class="['px-1.5 py-0.5 rounded-[4px] text-xs tabular-nums', activeTab === 'transactions' ? 'bg-white/20 text-white' : 'bg-surface-subtle text-ink']">{{ transactions.total }}</span>
                </button>
            </div>

            <div data-tour="period" class="w-full space-y-3">
                <div class="grid grid-cols-2 gap-2.5 sm:max-w-md">
                    <label v-for="[key, label] in [['from', t('من تاريخ', 'From')], ['to', t('إلى تاريخ', 'To')]]" :key="key" class="min-w-0 block space-y-1.5 text-sm font-medium text-ink">
                        <span class="block">{{ label }}</span>
                        <input v-model="filterForm[key]" type="date" class="w-full min-w-0 min-h-[44px] rounded-[5px] border border-border bg-surface px-3 text-[16px] font-normal text-ink focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/15" @change="applyFilters" />
                    </label>
                </div>
                <div class="grid grid-cols-2 sm:flex sm:flex-wrap gap-2">
                    <button v-for="range in ranges" :key="range.label" type="button" :aria-pressed="isRange(range)" :class="['min-h-[40px] px-3.5 rounded-[5px] border text-sm transition-colors cursor-pointer', isRange(range) ? 'border-primary bg-primary-soft text-primary-dark font-semibold' : 'border-border bg-surface text-ink-secondary hover:text-ink']" @click="pickRange(range)">{{ range.label }}</button>
                </div>
                <p v-if="period" class="text-sm text-ink">{{ t('المدفوع في هذه الفترة:', 'Paid in these days:') }} <strong class="tabular-nums">{{ period.total.toLocaleString('en-US', { minimumFractionDigits: 2 }) }} {{ t('ر.س', 'SAR') }}</strong> · {{ t('الفواتير المدفوعة:', 'Paid invoices:') }} <strong class="tabular-nums">{{ period.count }}</strong></p>
            </div>

            <SearchBox v-model="filterForm.search" class="w-full sm:flex-1" :label="t('ابحث في القائمة', 'Search the list')" :placeholder="t('رقم الفاتورة أو اسم المشترك', 'Invoice number or subscriber')" @search="applyFilters" />
            <form data-tour="status" @submit.prevent="applyFilters" class="max-sm:w-full [&_label]:sr-only sm:[&>*]:min-w-44">
                <div class="space-y-1.5">
                    <label for="finance-status-filter" class="block text-sm font-medium text-ink">{{ locale === 'ar' ? 'الحالة' : 'Status' }}</label>
                    <select id="finance-status-filter" v-model="filterForm.status" @change="applyFilters" class="w-full min-h-[42px] rounded-[5px] border border-border bg-surface px-3 py-2 text-[16px] text-ink">
                        <option value="">{{ locale === 'ar' ? 'كل الحالات' : 'All statuses' }}</option>
                        <template v-if="activeTab === 'invoices'">
                            <option value="paid">{{ locale === 'ar' ? 'مدفوعة' : 'Paid' }}</option>
                            <option value="pending">{{ locale === 'ar' ? 'معلقة' : 'Pending' }}</option>
                            <option value="refunded">{{ locale === 'ar' ? 'مستردة' : 'Refunded' }}</option>
                            <option value="failed">{{ locale === 'ar' ? 'فاشلة' : 'Failed' }}</option>
                        </template>
                        <template v-else>
                            <option value="completed">{{ locale === 'ar' ? 'مكتملة' : 'Completed' }}</option>
                            <option value="pending">{{ locale === 'ar' ? 'معلقة' : 'Pending' }}</option>
                            <option value="refunded">{{ locale === 'ar' ? 'مستردة' : 'Refunded' }}</option>
                            <option value="failed">{{ locale === 'ar' ? 'فاشلة' : 'Failed' }}</option>
                        </template>
                    </select>
                </div>
            </form>
        </template>

        <!-- Compact & Readable KPI Summary -->
        <div data-tour="totals" class="grid grid-cols-1 min-[360px]:grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
            <div class="bg-surface border border-border rounded-[5px] p-3.5 sm:p-4 flex flex-col justify-between gap-1.5">
                <p class="text-xs sm:text-sm font-medium text-ink-secondary">{{ locale === 'ar' ? 'صافي الإيرادات' : 'Net Revenue' }}</p>
                <p class="text-xl sm:text-2xl font-bold text-primary-dark tabular-nums leading-tight">
                    {{ summary.net_revenue }}
                    <span class="text-xs sm:text-sm font-semibold text-ink-secondary">SAR</span>
                </p>
                <p class="text-xs font-medium text-success">
                    {{ locale === 'ar' ? `المدفوعة: ${summary.paid_invoices}` : `Paid: ${summary.paid_invoices}` }}
                </p>
            </div>

            <div class="bg-surface border border-border rounded-[5px] p-3.5 sm:p-4 flex flex-col justify-between gap-1.5">
                <p class="text-xs sm:text-sm font-medium text-ink-secondary">{{ locale === 'ar' ? 'إيرادات الشهر' : 'Monthly Revenue' }}</p>
                <p class="text-xl sm:text-2xl font-bold text-primary-dark tabular-nums leading-tight">
                    {{ summary.monthly_revenue }}
                    <span class="text-xs sm:text-sm font-semibold text-ink-secondary">SAR</span>
                </p>
                <p class="text-xs text-ink-secondary">
                    {{ locale === 'ar' ? `المعلقة: ${summary.pending_invoices}` : `Pending: ${summary.pending_invoices}` }}
                </p>
            </div>

            <div class="bg-surface border border-border rounded-[5px] p-3.5 sm:p-4 flex flex-col justify-between gap-1.5">
                <p class="text-xs sm:text-sm font-medium text-ink-secondary">{{ locale === 'ar' ? 'الاستردادات' : 'Total Refunds' }}</p>
                <p class="text-xl sm:text-2xl font-bold text-danger tabular-nums leading-tight">
                    {{ summary.total_refunds }}
                    <span class="text-xs sm:text-sm font-semibold text-ink-secondary">SAR</span>
                </p>
                <p class="text-xs text-ink-secondary">
                    {{ locale === 'ar' ? `الخصومات: ${summary.total_discounts} SAR` : `Discounts: ${summary.total_discounts} SAR` }}
                </p>
            </div>

            <div class="bg-surface border border-border rounded-[5px] p-3.5 sm:p-4 flex flex-col justify-between gap-1.5">
                <p class="text-xs sm:text-sm font-medium text-ink-secondary">{{ locale === 'ar' ? 'ضريبة القيمة المضافة (15%)' : 'VAT Collected (15%)' }}</p>
                <p class="text-xl sm:text-2xl font-bold text-accent tabular-nums leading-tight">
                    {{ summary.total_vat }}
                    <span class="text-xs sm:text-sm font-semibold text-ink-secondary">SAR</span>
                </p>
                <p class="text-xs text-ink-secondary">
                    {{ locale === 'ar' ? 'مشمولة بالمدفوعة' : 'In paid invoices' }}
                </p>
            </div>
        </div>


        <!-- Invoices Tab -->
        <AppCard v-if="activeTab === 'invoices'" :padding="false">
            <!-- Mobile Cards -->
            <div class="md:hidden divide-y divide-border-subtle">
                <div v-for="inv in invoices.data" data-tour="row" :key="`m-inv-${inv.id}`" class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-mono text-sm font-bold text-primary-dark break-all" dir="ltr">{{ inv.invoice_number }}</p>
                            <p class="font-medium text-sm text-ink mt-0.5 truncate">{{ inv.user?.name || '—' }}</p>
                            <p v-if="inv.user?.email" class="text-xs text-ink-secondary truncate" dir="ltr">{{ inv.user.email }}</p>
                        </div>
                        <AppBadge :variant="inv.status === 'paid' ? 'success' : inv.status === 'pending' ? 'accent' : 'danger'" class="shrink-0">
                            {{ statusLabel(inv.status) }}
                        </AppBadge>
                    </div>

                    <dl class="grid grid-cols-3 gap-2 text-xs bg-canvas border border-border-subtle rounded-[5px] p-3">
                        <div>
                            <dt class="text-ink-muted">{{ locale === 'ar' ? 'الإجمالي' : 'Total' }}</dt>
                            <dd class="mt-0.5 font-bold text-ink tabular-nums">{{ inv.total }} {{ inv.currency }}</dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">{{ locale === 'ar' ? 'الضريبة' : 'VAT' }}</dt>
                            <dd class="mt-0.5 font-medium text-ink-secondary tabular-nums">{{ inv.tax_amount }}</dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">{{ locale === 'ar' ? 'الخصم' : 'Discount' }}</dt>
                            <dd class="mt-0.5 font-medium text-ink-secondary tabular-nums">
                                {{ Number(inv.discount_amount) > 0 ? `-${inv.discount_amount}` : '—' }}
                            </dd>
                        </div>
                    </dl>

                    <div class="flex items-center justify-between gap-2 pt-1">
                        <AppButton v-if="inv.status === 'pending'" variant="primary" size="sm" class="w-full min-h-[42px]" @click="markPaid(inv.id)">
                            {{ locale === 'ar' ? 'تأكيد السداد' : 'Mark Paid' }}
                        </AppButton>
                        <p v-else class="text-xs text-ink-secondary">
                            {{ locale === 'ar' ? 'طريقة الدفع:' : 'Method:' }} <span class="font-medium text-ink">{{ inv.payment_method || '—' }}</span>
                        </p>
                    </div>
                </div>

                <div v-if="!invoices.data.length" class="py-8 px-4 text-center space-y-2">
                    <p class="text-sm font-semibold text-ink">
                        {{ locale === 'ar' ? 'لا توجد فواتير مطابقة حالياً' : 'No matching invoices found' }}
                    </p>
                    <p class="text-xs text-ink-secondary">
                        {{ locale === 'ar' ? 'ستظهر فواتير الاشتراكات هنا تلقائياً عند إتمام أي طلب اشتراك.' : 'Subscription invoices will appear here automatically once created.' }}
                    </p>
                    <AppButton v-if="filterForm.search || filterForm.status" variant="secondary" size="sm" @click="clearFilters">
                        {{ locale === 'ar' ? 'إعادة ضبط التصفية' : 'Reset Filters' }}
                    </AppButton>
                </div>
            </div>

            <!-- Desktop Table -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead class="bg-surface-subtle border-b border-border text-ink-secondary">
                        <tr>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'رقم الفاتورة' : 'Invoice #' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'العميل' : 'Customer' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الخصم' : 'Discount' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الضريبة' : 'VAT' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الإجمالي' : 'Total' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الحالة' : 'Status' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'إجراء' : 'Action' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        <tr v-for="inv in invoices.data" :key="inv.id" class="hover:bg-canvas transition">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-primary-dark">{{ inv.invoice_number }}</td>
                            <td class="px-4 py-3">
                                <span class="font-medium text-ink block">{{ inv.user?.name }}</span>
                                <span class="text-xs text-ink-muted">{{ inv.user?.email }}</span>
                            </td>
                            <td class="px-4 py-3 text-ink-secondary">
                                {{ Number(inv.discount_amount) > 0 ? `-${inv.discount_amount}` : '-' }}
                            </td>
                            <td class="px-4 py-3 text-ink-secondary">{{ inv.tax_amount }}</td>
                            <td class="px-4 py-3 font-semibold text-ink">{{ inv.total }} {{ inv.currency }}</td>
                            <td class="px-4 py-3">
                                <AppBadge :variant="inv.status === 'paid' ? 'success' : inv.status === 'pending' ? 'accent' : 'danger'">
                                    {{ statusLabel(inv.status) }}
                                </AppBadge>
                            </td>
                            <td class="px-4 py-3">
                                <AppButton v-if="inv.status === 'pending'" variant="primary" size="sm" @click="markPaid(inv.id)">
                                    {{ locale === 'ar' ? 'تأكيد السداد' : 'Mark Paid' }}
                                </AppButton>
                                <span v-else class="text-xs text-ink-muted">{{ inv.payment_method || '-' }}</span>
                            </td>
                        </tr>
                        <tr v-if="!invoices.data.length">
                            <td colspan="7" class="px-4 py-8 text-center text-ink-secondary">
                                {{ locale === 'ar' ? 'لا توجد فواتير مطابقة حالياً.' : 'No matching invoices.' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <AppPagination :paginator="invoices" />
        </AppCard>

        <!-- Transactions Tab -->
        <AppCard v-else :padding="false">
            <!-- Mobile Cards -->
            <div class="md:hidden divide-y divide-border-subtle">
                <div v-for="txn in transactions.data" data-tour="row" :key="`m-txn-${txn.id}`" class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-mono text-xs font-semibold text-ink break-all" dir="ltr">{{ txn.reference }}</p>
                            <p class="font-medium text-sm text-ink mt-0.5 truncate">{{ txn.user?.name || '—' }}</p>
                            <p v-if="txn.user?.email" class="text-xs text-ink-secondary truncate" dir="ltr">{{ txn.user.email }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-1 shrink-0">
                            <AppBadge :variant="txn.type === 'refund' ? 'danger' : 'primary'">{{ typeLabel(txn.type) }}</AppBadge>
                            <AppBadge :variant="txn.status === 'completed' ? 'success' : txn.status === 'refunded' ? 'accent' : 'danger'">
                                {{ statusLabel(txn.status) }}
                            </AppBadge>
                        </div>
                    </div>

                    <dl class="grid grid-cols-2 gap-2.5 text-xs bg-canvas border border-border-subtle rounded-[5px] p-3">
                        <div>
                            <dt class="text-ink-muted">{{ locale === 'ar' ? 'المبلغ' : 'Amount' }}</dt>
                            <dd class="mt-0.5 font-bold text-ink tabular-nums">{{ txn.amount }} {{ txn.currency }}</dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">{{ locale === 'ar' ? 'بوابة الدفع' : 'Gateway' }}</dt>
                            <dd class="mt-0.5 font-medium text-ink-secondary">{{ txn.gateway_code || '—' }}</dd>
                        </div>
                    </dl>

                    <div v-if="txn.type === 'payment' && txn.status === 'completed'" class="pt-1">
                        <AppButton variant="soft" size="sm" class="w-full min-h-[42px]" @click="refundTxn(txn.id)">
                            {{ locale === 'ar' ? 'تنفيذ استرداد مالي' : 'Process Refund' }}
                        </AppButton>
                    </div>
                </div>

                <div v-if="!transactions.data.length" class="py-8 px-4 text-center space-y-2">
                    <p class="text-sm font-semibold text-ink">
                        {{ locale === 'ar' ? 'لا توجد معاملات مالية مطابقة حالياً' : 'No matching transactions found' }}
                    </p>
                    <p class="text-xs text-ink-secondary">
                        {{ locale === 'ar' ? 'ستظهر عمليات الدفع والاسترداد هنا فور تسجيلها عبر بوابات الدفع.' : 'Payment and refund transactions will appear here once recorded.' }}
                    </p>
                    <AppButton v-if="filterForm.search || filterForm.status" variant="secondary" size="sm" @click="clearFilters">
                        {{ locale === 'ar' ? 'إعادة ضبط التصفية' : 'Reset Filters' }}
                    </AppButton>
                </div>
            </div>

            <!-- Desktop Table -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead class="bg-surface-subtle border-b border-border text-ink-secondary">
                        <tr>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'المرجع' : 'Reference' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'العميل' : 'Customer' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'النوع' : 'Type' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'البوابة' : 'Gateway' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'المبلغ' : 'Amount' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الحالة' : 'Status' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'إجراء' : 'Action' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        <tr v-for="txn in transactions.data" :key="txn.id" class="hover:bg-canvas transition">
                            <td class="px-4 py-3 font-mono text-xs text-ink">{{ txn.reference }}</td>
                            <td class="px-4 py-3">
                                <span class="font-medium text-ink block">{{ txn.user?.name }}</span>
                                <span class="text-xs text-ink-muted">{{ txn.user?.email }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <AppBadge :variant="txn.type === 'refund' ? 'danger' : 'primary'">{{ typeLabel(txn.type) }}</AppBadge>
                            </td>
                            <td class="px-4 py-3 text-xs text-ink-secondary">{{ txn.gateway_code || '-' }}</td>
                            <td class="px-4 py-3 font-semibold text-ink">{{ txn.amount }} {{ txn.currency }}</td>
                            <td class="px-4 py-3">
                                <AppBadge :variant="txn.status === 'completed' ? 'success' : txn.status === 'refunded' ? 'accent' : 'danger'">
                                    {{ statusLabel(txn.status) }}
                                </AppBadge>
                            </td>
                            <td class="px-4 py-3">
                                <AppButton
                                    v-if="txn.type === 'payment' && txn.status === 'completed'"
                                    variant="soft"
                                    size="sm"
                                    @click="refundTxn(txn.id)"
                                >
                                    {{ locale === 'ar' ? 'استرداد' : 'Refund' }}
                                </AppButton>
                                <span v-else class="text-xs text-ink-muted">-</span>
                            </td>
                        </tr>
                        <tr v-if="!transactions.data.length">
                            <td colspan="7" class="px-4 py-8 text-center text-ink-secondary">
                                {{ locale === 'ar' ? 'لا توجد معاملات مالية مطابقة حالياً.' : 'No matching transactions.' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <AppPagination :paginator="transactions" />
        </AppCard>
    </AppLayout>
</template>
