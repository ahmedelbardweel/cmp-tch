<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import AppPagination from '../../Components/UI/AppPagination.vue';

const props = defineProps({
    summary: Object,
    invoices: Object,
    transactions: Object,
    filters: Object,
});

const { locale } = useLocale();
const activeTab = ref(props.filters?.tab || 'invoices');
const filterForm = ref({
    search: props.filters?.search || '',
    status: props.filters?.status || '',
});

const switchTab = (tab) => {
    activeTab.value = tab;
    filterForm.value.status = '';
    filterForm.value.search = '';
    router.get('/finance', { tab }, { preserveState: true, replace: true });
};

const applyFilters = () => {
    router.get('/finance', {
        tab: activeTab.value,
        search: filterForm.value.search,
        status: filterForm.value.status,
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
</script>

<template>
    <Head :title="locale === 'ar' ? 'المالية والفواتير' : 'Finance & Invoices'" />

    <AppLayout :title="locale === 'ar' ? 'المالية والفواتير' : 'Finance & Invoices'">
        <template #actions>
            <a href="/finance/export">
                <AppButton variant="secondary" size="sm">
                    {{ locale === 'ar' ? 'تصدير CSV' : 'Export CSV' }}
                </AppButton>
            </a>
        </template>

        <!-- KPI Summary -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <AppCard>
                <p class="text-xs text-ink-muted">{{ locale === 'ar' ? 'صافي الإيرادات' : 'Net Revenue' }}</p>
                <p class="text-2xl font-bold text-primary-dark mt-1">{{ summary.net_revenue }} <span class="text-xs font-normal text-ink-muted">SAR</span></p>
                <p class="text-xs text-success mt-1">
                    {{ locale === 'ar' ? `الفواتير المدفوعة: ${summary.paid_invoices}` : `Paid invoices: ${summary.paid_invoices}` }}
                </p>
            </AppCard>

            <AppCard>
                <p class="text-xs text-ink-muted">{{ locale === 'ar' ? 'إيرادات هذا الشهر' : 'Monthly Revenue' }}</p>
                <p class="text-2xl font-bold text-primary-dark mt-1">{{ summary.monthly_revenue }} <span class="text-xs font-normal text-ink-muted">SAR</span></p>
                <p class="text-xs text-ink-muted mt-1">
                    {{ locale === 'ar' ? `فواتير معلقة: ${summary.pending_invoices}` : `Pending invoices: ${summary.pending_invoices}` }}
                </p>
            </AppCard>

            <AppCard>
                <p class="text-xs text-ink-muted">{{ locale === 'ar' ? 'إجمالي الاستردادات' : 'Total Refunds' }}</p>
                <p class="text-2xl font-bold text-danger mt-1">{{ summary.total_refunds }} <span class="text-xs font-normal text-ink-muted">SAR</span></p>
                <p class="text-xs text-ink-muted mt-1">
                    {{ locale === 'ar' ? `إجمالي الخصومات: ${summary.total_discounts} SAR` : `Discounts: ${summary.total_discounts} SAR` }}
                </p>
            </AppCard>

            <AppCard>
                <p class="text-xs text-ink-muted">{{ locale === 'ar' ? 'ضريبة القيمة المضافة (15%)' : 'VAT Collected (15%)' }}</p>
                <p class="text-2xl font-bold text-accent mt-1">{{ summary.total_vat }} <span class="text-xs font-normal text-ink-muted">SAR</span></p>
                <p class="text-xs text-ink-muted mt-1">
                    {{ locale === 'ar' ? 'مشمولة في الفواتير المدفوعة' : 'Included in paid invoices' }}
                </p>
            </AppCard>
        </div>

        <!-- Tabs + Filters Bar -->
        <div class="bg-surface border border-border rounded-[5px] p-4 space-y-4">
            <div class="flex flex-wrap items-center gap-2 border-b border-border-subtle pb-3">
                <button
                    type="button"
                    @click="switchTab('invoices')"
                    :class="[
                        'px-4 py-2 text-sm font-medium rounded-[5px] border transition cursor-pointer inline-flex items-center gap-2',
                        activeTab === 'invoices'
                            ? 'bg-primary text-white border-primary'
                            : 'bg-canvas text-ink-secondary border-border hover:text-ink',
                    ]"
                >
                    <span>{{ locale === 'ar' ? 'الفواتير' : 'Invoices' }}</span>
                    <span class="text-xs opacity-80">({{ invoices.total }})</span>
                </button>

                <button
                    type="button"
                    @click="switchTab('transactions')"
                    :class="[
                        'px-4 py-2 text-sm font-medium rounded-[5px] border transition cursor-pointer inline-flex items-center gap-2',
                        activeTab === 'transactions'
                            ? 'bg-primary text-white border-primary'
                            : 'bg-canvas text-ink-secondary border-border hover:text-ink',
                    ]"
                >
                    <span>{{ locale === 'ar' ? 'المعاملات المالية' : 'Transactions' }}</span>
                    <span class="text-xs opacity-80">({{ transactions.total }})</span>
                </button>
            </div>

            <form @submit.prevent="applyFilters" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                <AppInput
                    v-model="filterForm.search"
                    :label="locale === 'ar' ? 'بحث' : 'Search'"
                    :placeholder="
                        activeTab === 'invoices'
                            ? (locale === 'ar' ? 'رقم الفاتورة أو المستخدم...' : 'Invoice # or user...')
                            : (locale === 'ar' ? 'رقم المرجع أو البوابة أو المستخدم...' : 'Reference, gateway, or user...')
                    "
                />
                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-ink">{{ locale === 'ar' ? 'الحالة' : 'Status' }}</label>
                    <select v-model="filterForm.status" class="w-full rounded-[5px] border border-border bg-surface px-3 py-2 text-[16px] text-ink">
                        <option value="">{{ locale === 'ar' ? 'الكل' : 'All' }}</option>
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
                <AppButton type="submit" variant="secondary">{{ locale === 'ar' ? 'تصفية' : 'Filter' }}</AppButton>
            </form>
        </div>

        <!-- Invoices Tab -->
        <AppCard v-if="activeTab === 'invoices'" :padding="false">
            <div class="overflow-x-auto">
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
                                    {{ inv.status }}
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
                            <td colspan="7" class="px-4 py-6 text-center text-ink-muted">
                                {{ locale === 'ar' ? 'لا توجد فواتير مطابقة.' : 'No matching invoices.' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <AppPagination :paginator="invoices" />
        </AppCard>

        <!-- Transactions Tab -->
        <AppCard v-else :padding="false">
            <div class="overflow-x-auto">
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
                                <AppBadge :variant="txn.type === 'refund' ? 'danger' : 'primary'">{{ txn.type }}</AppBadge>
                            </td>
                            <td class="px-4 py-3 text-xs text-ink-secondary">{{ txn.gateway_code || '-' }}</td>
                            <td class="px-4 py-3 font-semibold text-ink">{{ txn.amount }} {{ txn.currency }}</td>
                            <td class="px-4 py-3">
                                <AppBadge :variant="txn.status === 'completed' ? 'success' : txn.status === 'refunded' ? 'accent' : 'danger'">
                                    {{ txn.status }}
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
                            <td colspan="7" class="px-4 py-6 text-center text-ink-muted">
                                {{ locale === 'ar' ? 'لا توجد معاملات مطابقة.' : 'No matching transactions.' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <AppPagination :paginator="transactions" />
        </AppCard>
    </AppLayout>
</template>
