<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { CheckCircle2, ExternalLink, Mail, RotateCcw, Search, ShoppingBag } from 'lucide-vue-next';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppPagination from '../../Components/UI/AppPagination.vue';

const props = defineProps({
    orders: Object,
    stats: Object,
    filters: Object,
});

const { locale } = useLocale();
const search = ref(props.filters?.search || '');
const currentStatus = ref(props.filters?.status || 'all');

const applyFilters = (status = currentStatus.value) => {
    currentStatus.value = status;
    router.get(
        '/store-orders',
        { status, search: search.value || undefined },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

const resendEmail = (order) => {
    router.post(`/store-orders/${order.id}/resend-email`, {}, { preserveScroll: true });
};

const resetDownloads = (order) => {
    router.post(`/store-orders/${order.id}/reset-downloads`, {}, { preserveScroll: true });
};

const markPaid = (order) => {
    const msg = locale.value === 'ar'
        ? `تأكيد سداد الطلب ${order.order_number} وإرسال رابط التحميل للمشتري؟`
        : `Confirm payment for order ${order.order_number} and send download link?`;
    if (window.confirm(msg)) {
        router.post(`/store-orders/${order.id}/mark-paid`, {}, { preserveScroll: true });
    }
};

const statusVariant = (status) => {
    if (status === 'paid') return 'success';
    if (status === 'pending') return 'warning';
    return 'danger';
};

const statusLabel = (status) => {
    if (locale.value === 'ar') {
        if (status === 'paid') return 'مدفوع';
        if (status === 'pending') return 'بانتظار الدفع';
        return 'فشل';
    }
    return status;
};

const tabs = [
    { key: 'all', ar: 'الكل', en: 'All' },
    { key: 'paid', ar: 'مدفوع', en: 'Paid' },
    { key: 'pending', ar: 'بانتظار الدفع', en: 'Pending' },
    { key: 'failed', ar: 'فشل', en: 'Failed' },
];
</script>

<template>
    <Head :title="locale === 'ar' ? 'طلبات المتجر' : 'Store Orders'" />

    <AppLayout
        :title="locale === 'ar' ? 'طلبات المتجر' : 'Store Orders'"
        :intro="locale === 'ar' ? 'كل ما طُلب من المتجر وحالة دفعه.' : 'Every store order and its payment.'"
    >
        <template #actions>
            <Link href="/store-management">
                <AppButton variant="secondary" size="sm" class="min-h-[42px] sm:min-h-0">
                    {{ locale === 'ar' ? 'إدارة المنتجات' : 'Manage Products' }}
                </AppButton>
            </Link>
        </template>
        <template #toolbar>
                <div class="w-full flex flex-wrap items-center gap-2">
                    <button
                        v-for="tab in tabs"
                        :key="tab.key"
                        type="button"
                        @click="applyFilters(tab.key)"
                        :class="[
                            'min-h-[40px] px-3.5 rounded-[5px] text-sm font-medium border transition inline-flex items-center gap-2 cursor-pointer',
                            currentStatus === tab.key
                                ? 'bg-primary text-white border-primary'
                                : 'bg-canvas text-ink-secondary border-border hover:bg-surface-subtle hover:text-ink',
                        ]"
                    >
                        <span>{{ locale === 'ar' ? tab.ar : tab.en }}</span>
                        <span class="text-xs opacity-80 tabular-nums">({{ stats?.[tab.key] ?? 0 }})</span>
                    </button>
                </div>

                <form class="w-full flex flex-col sm:flex-row gap-2" @submit.prevent="applyFilters(currentStatus)">
                    <div class="relative flex-1">
                        <Search class="w-4 h-4 text-ink-muted absolute top-1/2 -translate-y-1/2 start-3 pointer-events-none" :stroke-width="1.75" />
                        <input
                            v-model="search"
                            type="search"
                            :placeholder="locale === 'ar' ? 'رقم الطلب أو الاسم، مثال: أحمد' : 'Order # or name, e.g. Ahmed'"
                            class="w-full min-h-[44px] rounded-[5px] border border-border bg-canvas ps-9 pe-3 text-[16px] text-ink focus:outline-none focus:border-primary"
                        />
                    </div>
                    <AppButton type="submit" variant="primary" class="min-h-[44px] sm:w-auto w-full">
                        {{ locale === 'ar' ? 'بحث' : 'Search' }}
                    </AppButton>
                </form>
        </template>

        <div class="space-y-5">
            <!-- Summary KPIs -->
            <div data-tour="totals" class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <div class="bg-surface border border-border rounded-[5px] p-4 space-y-1">
                    <p class="text-xs text-ink-muted">{{ locale === 'ar' ? 'إجمالي مبيعات المتجر' : 'Store Revenue' }}</p>
                    <p class="text-xl sm:text-2xl font-bold text-primary-dark tabular-nums">{{ stats?.revenue ?? 0 }} <span class="text-xs font-medium text-ink-muted">SAR</span></p>
                </div>
                <div class="bg-surface border border-border rounded-[5px] p-4 space-y-1">
                    <p class="text-xs text-ink-muted">{{ locale === 'ar' ? 'الطلبات المدفوعة' : 'Paid Orders' }}</p>
                    <p class="text-xl sm:text-2xl font-bold text-success tabular-nums">{{ stats?.paid ?? 0 }}</p>
                </div>
                <div class="bg-surface border border-border rounded-[5px] p-4 space-y-1">
                    <p class="text-xs text-ink-muted">{{ locale === 'ar' ? 'بانتظار الدفع' : 'Pending' }}</p>
                    <p class="text-xl sm:text-2xl font-bold text-accent tabular-nums">{{ stats?.pending ?? 0 }}</p>
                </div>
                <div class="bg-surface border border-border rounded-[5px] p-4 space-y-1">
                    <p class="text-xs text-ink-muted">{{ locale === 'ar' ? 'إجمالي الطلبات' : 'Total Orders' }}</p>
                    <p class="text-xl sm:text-2xl font-bold text-ink tabular-nums">{{ stats?.all ?? 0 }}</p>
                </div>
            </div>


            <!-- Orders List -->
            <div v-if="orders?.data?.length" class="space-y-3">
                <article
                    v-for="order in orders.data"
                    :key="order.id"
                    class="bg-surface border border-border rounded-[5px] p-4 sm:p-5 space-y-3.5"
                >
                    <div class="flex items-start justify-between gap-2 pb-3 border-b border-border-subtle">
                        <div class="space-y-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-sm font-bold text-primary-dark" dir="ltr">{{ order.order_number }}</span>
                                <AppBadge v-if="!order.user_id" variant="neutral">{{ locale === 'ar' ? 'زائر بدون حساب' : 'Guest' }}</AppBadge>
                            </div>
                            <p class="text-sm font-semibold text-ink">
                                {{ locale === 'ar' ? order.product?.title_ar : (order.product?.title_en || order.product?.title_ar) }}
                            </p>
                        </div>

                        <div class="text-end shrink-0">
                            <AppBadge :variant="statusVariant(order.status)" class="mb-1.5">{{ statusLabel(order.status) }}</AppBadge>
                            <p class="text-lg font-bold text-primary-dark tabular-nums">{{ order.total }} {{ order.currency }}</p>
                            <p class="text-xs text-ink-muted">
                                {{ locale === 'ar' ? `التحميلات: ${order.download_count} / ${order.max_downloads}` : `Downloads: ${order.download_count} / ${order.max_downloads}` }}
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs sm:text-sm text-ink-secondary">
                        <div><span class="text-ink-muted">{{ locale === 'ar' ? 'المشتري:' : 'Buyer:' }}</span> <span class="font-medium text-ink">{{ order.buyer_name }}</span></div>
                        <div dir="ltr" class="sm:text-center font-mono break-all">{{ order.buyer_email }}</div>
                        <div dir="ltr" class="sm:text-end font-mono">{{ order.buyer_phone }}</div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-border-subtle">
                        <a :href="`/store/orders/${order.download_token}`" target="_blank" rel="noopener noreferrer">
                            <AppButton variant="secondary" size="sm" class="min-h-[40px]">
                                <ExternalLink class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                                <span>{{ locale === 'ar' ? 'صفحة التحميل' : 'Order Page' }}</span>
                            </AppButton>
                        </a>

                        <AppButton
                            v-if="order.status === 'paid'"
                            variant="secondary"
                            size="sm"
                            class="min-h-[40px]"
                            @click="resendEmail(order)"
                        >
                            <Mail class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                            <span>{{ locale === 'ar' ? 'إعادة إرسال الرابط' : 'Resend Link' }}</span>
                        </AppButton>

                        <AppButton
                            v-if="order.status === 'paid' && order.download_count > 0"
                            variant="soft"
                            size="sm"
                            class="min-h-[40px]"
                            @click="resetDownloads(order)"
                        >
                            <RotateCcw class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                            <span>{{ locale === 'ar' ? 'تصفير التحميلات' : 'Reset Downloads' }}</span>
                        </AppButton>

                        <AppButton
                            v-if="order.status !== 'paid'"
                            variant="primary"
                            size="sm"
                            class="min-h-[40px]"
                            @click="markPaid(order)"
                        >
                            <CheckCircle2 class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                            <span>{{ locale === 'ar' ? 'تأكيد السداد يدوياً' : 'Mark Paid' }}</span>
                        </AppButton>
                    </div>
                </article>
            </div>

            <div v-else class="bg-surface border border-border rounded-[5px] p-10 text-center space-y-2">
                <ShoppingBag class="w-8 h-8 text-ink-muted mx-auto" :stroke-width="1.5" />
                <p class="text-sm font-medium text-ink">{{ locale === 'ar' ? 'لا توجد طلبات متجر بعد.' : 'No store orders yet.' }}</p>
            </div>
            <AppPagination :paginator="orders" />
        </div>
    </AppLayout>
</template>
