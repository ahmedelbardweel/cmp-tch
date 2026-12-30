<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { Download, ShoppingBag } from 'lucide-vue-next';
import { useLocale } from '../../composables/useLocale';
import { downloadsOf } from '../../utils/fileFormats';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppPagination from '../../Components/UI/AppPagination.vue';

defineProps({
    orders: Object,
});

const { locale } = useLocale();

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
</script>

<template>
    <Head :title="locale === 'ar' ? 'مشترياتي من المتجر' : 'My Store Purchases'" />

    <AppLayout
        :title="locale === 'ar' ? 'مشترياتي من المتجر' : 'My Store Purchases'"
        :intro="locale === 'ar' ? 'ما اشتريته من المتجر، وتحمّله من هنا مباشرة.' : 'What you bought from the store, ready to download here.'"
    >
        <template #actions>
            <Link href="/store">
                <AppButton variant="primary" size="sm" class="min-h-[42px] sm:min-h-0">
                    <ShoppingBag class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                    <span>{{ locale === 'ar' ? 'تصفح المتجر' : 'Browse Store' }}</span>
                </AppButton>
            </Link>
        </template>

        <div v-if="orders?.data?.length" class="space-y-3">
            <div
                v-for="order in orders.data" data-tour="row"
                :key="order.id"
                class="bg-surface border border-border rounded-[5px] p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
            >
                <div class="flex-1 space-y-1 min-w-0">
                    <div class="flex items-start justify-between gap-2">
                        <h3 class="text-base font-bold text-primary-dark">
                            {{ locale === 'ar' ? order.product?.title_ar : (order.product?.title_en || order.product?.title_ar) }}
                        </h3>
                        <AppBadge class="shrink-0" :variant="statusVariant(order.status)">{{ statusLabel(order.status) }}</AppBadge>
                    </div>
                    <p class="text-xs text-ink-muted">
                        <span class="font-mono" dir="ltr">{{ order.order_number }}</span>
                        <span class="mx-1.5">•</span>
                        <span class="tabular-nums font-medium text-ink">{{ order.total }} ر.س</span>
                        <span class="mx-1.5">•</span>
                        <span>{{ locale === 'ar' ? `التحميلات: ${order.download_count} / ${order.max_downloads}` : `Downloads: ${order.download_count} / ${order.max_downloads}` }}</span>
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <Link :href="`/store/orders/${order.download_token}`">
                        <AppButton variant="secondary" size="sm" class="min-h-[40px]">
                            {{ locale === 'ar' ? 'تفاصيل الطلب' : 'Order Details' }}
                        </AppButton>
                    </Link>
                    <a
                        v-for="file in order.status === 'paid' && order.download_count < order.max_downloads ? downloadsOf(order) : []"
                        :key="file.href"
                        :href="file.href"
                        class="min-h-[40px] px-3.5 inline-flex items-center gap-1.5 rounded-[5px] bg-[#A65E18] hover:bg-[#8F5013] text-white text-xs font-medium transition"
                    >
                        <Download class="w-3.5 h-3.5 shrink-0" :stroke-width="2" />
                        <span>{{ file.name ? `تحميل ${file.name}` : 'تحميل' }}</span>
                    </a>
                </div>
            </div>
        </div>

        <div v-else class="bg-surface border border-border rounded-[5px] p-10 text-center space-y-3">
            <ShoppingBag class="w-8 h-8 text-ink-muted mx-auto" :stroke-width="1.5" />
            <p class="text-sm font-medium text-ink">
                {{ locale === 'ar' ? 'لم تقم بشراء أي عروض تقديمية من المتجر بعد.' : 'You have no store purchases yet.' }}
            </p>
            <Link href="/store" class="inline-flex">
                <AppButton variant="primary">{{ locale === 'ar' ? 'تصفح متجر العروض' : 'Explore Store' }}</AppButton>
            </Link>
        </div>
        <AppPagination :paginator="orders" />
    </AppLayout>
</template>
