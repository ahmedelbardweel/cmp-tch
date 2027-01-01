<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { CheckCircle2, Download, Mail, XCircle } from 'lucide-vue-next';
import { useLocale } from '../../composables/useLocale';
import { downloadsOf } from '../../utils/fileFormats';
import FileFacts from '../../Components/Content/FileFacts.vue';
import SiteHeader from '../../Components/UI/SiteHeader.vue';
import AppAlert from '../../Components/UI/AppAlert.vue';
import AppButton from '../../Components/UI/AppButton.vue';

const props = defineProps({
    order: Object,
    fileSizes: { type: Array, default: () => [] },
    canDownload: Boolean,
    remainingDownloads: Number,
    isSandboxSimulator: Boolean,
});

const { locale, t } = useLocale();

const simulatePayment = (status) => {
    router.post(`/store/orders/${props.order.download_token}/callback`, { status });
};
</script>

<template>
    <Head :title="locale === 'ar' ? `الطلب #${order.order_number}` : `Order #${order.order_number}`" />

    <div class="min-h-screen flex flex-col">
        <SiteHeader class="sticky top-0 z-30" :back="$page.props.storeOpen ? { href: '/store', label: locale === 'ar' ? 'العودة للمتجر' : 'Back to store' } : { href: '/', label: locale === 'ar' ? 'الرئيسية' : 'Home' }" />

        <main class="flex-1 py-10">
            <div class="max-w-2xl mx-auto px-4 sm:px-6 space-y-4 sm:space-y-5">
                <AppAlert v-if="$page.props.flash?.success" variant="success">
                    {{ $page.props.flash.success }}
                </AppAlert>
                <AppAlert v-if="$page.props.flash?.error" variant="danger">
                    {{ $page.props.flash.error }}
                </AppAlert>

                <!-- Paid & Ready to Download -->
                <div v-if="order.status === 'paid'" class="bg-surface border border-border rounded-card p-6 space-y-4 sm:space-y-5">
                    <div class="flex items-start gap-3">
                        <CheckCircle2 class="w-7 h-7 text-success shrink-0 mt-0.5" :stroke-width="2" />
                        <div class="space-y-1">
                            <h1 class="text-xl font-bold text-primary-dark">
                                {{ locale === 'ar' ? 'تم تأكيد طلبك بنجاح!' : 'Your Order is Confirmed!' }}
                            </h1>
                            <p class="text-sm text-ink-secondary">
                                {{ locale === 'ar' ? 'حمّل ملفك من هنا، وأرسلنا الرابط إلى بريدك.' : 'Download your file below. A copy of this link was also sent to your email.' }}
                            </p>
                        </div>
                    </div>

                    <div class="bg-canvas border border-border-subtle rounded-card p-4 space-y-2 text-sm">
                        <div class="flex justify-between gap-2">
                            <span class="text-ink-muted">{{ locale === 'ar' ? 'المنتج' : 'Product' }}</span>
                            <span class="font-semibold text-ink text-end">{{ locale === 'ar' ? order.product?.title_ar : (order.product?.title_en || order.product?.title_ar) }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-ink-muted">{{ locale === 'ar' ? 'رقم الطلب' : 'Order #' }}</span>
                            <span class="font-mono font-semibold text-ink" dir="ltr">{{ order.order_number }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-ink-muted">{{ locale === 'ar' ? 'المشتري' : 'Buyer' }}</span>
                            <span class="text-ink">{{ order.buyer_name }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-ink-muted">{{ locale === 'ar' ? 'الإجمالي المدفوع' : 'Total Paid' }}</span>
                            <span class="font-bold text-primary-dark tabular-nums">{{ order.total }} ر.س</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-ink-muted">{{ locale === 'ar' ? 'التحميلات المتبقية' : 'Remaining Downloads' }}</span>
                            <span class="font-semibold text-accent tabular-nums">{{ remainingDownloads }} / {{ order.max_downloads }}</span>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <div v-if="canDownload" class="grid gap-3 sm:grid-flow-col sm:auto-cols-fr">
                            <div v-for="file in downloadsOf(order, fileSizes)" :key="file.href" class="space-y-2">
                                <a
                                    :href="file.href"
                                    class="w-full min-h-[48px] px-6 inline-flex items-center justify-center gap-2 rounded-full bg-[#A65E18] hover:bg-[#8F5013] text-white text-base font-semibold transition"
                                >
                                    <Download class="w-5 h-5 shrink-0" :stroke-width="2" />
                                    <span>{{ file.name ? `تحميل نسخة ${file.name}` : 'تحميل الملف الآن' }}</span>
                                </a>
                                <FileFacts class="justify-center" :size="file.size" :downloads="fileSizes.length > 1 ? null : order.download_count" />
                            </div>
                        </div>
                        <FileFacts v-if="canDownload && fileSizes.length > 1" class="justify-center" :downloads="order.download_count" />
                        <AppAlert v-if="!canDownload" variant="warning">
                            {{ locale === 'ar' ? 'انتهت مرات التحميل. تواصل معنا لتجديدها.' : 'Download limit reached for this order. Contact support if you need help.' }}
                        </AppAlert>

                        <p class="text-xs text-ink-muted flex items-center gap-1.5">
                            <Mail class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                            <span>{{ locale === 'ar' ? `تم إرسال رابط هذه الصفحة إلى: ${order.buyer_email}` : `A copy was sent to: ${order.buyer_email}` }}</span>
                        </p>
                    </div>
                </div>

                <!-- Pending (Sandbox Simulator when Paylink keys not configured) -->
                <div v-else-if="order.status === 'pending'" class="bg-surface border border-border rounded-card p-6 space-y-4 sm:space-y-5">
                    <div class="space-y-1">
                        <h1 class="text-xl font-bold text-primary-dark">
                            {{ locale === 'ar' ? 'إتمام الدفع للطلب' : 'Complete Order Payment' }}
                        </h1>
                        <p class="text-sm text-ink-secondary">
                            {{ locale === 'ar' ? `رقم الطلب: ${order.order_number} — الإجمالي: ${order.total} ر.س` : `Order #${order.order_number} — Total: ${order.total} ر.س` }}
                        </p>
                    </div>

                    <template v-if="isSandboxSimulator">
                        <AppAlert variant="warning">
                            {{
                                locale === 'ar'
                                    ? 'بوابة Paylink في الوضع التجريبي (لم يتم إدخال مفاتيح API بعد). يمكنك محاكاة نجاح الدفع لاختبار تجربة التحميل.'
                                    : 'Paylink is in sandbox mode (no API credentials yet). Simulate payment below to test delivery.'
                            }}
                        </AppAlert>

                        <div class="flex flex-wrap gap-3">
                            <AppButton action="subscribe" variant="primary" class="min-h-[44px]" @click="simulatePayment('paid')">
                                {{ locale === 'ar' ? 'إتمام الدفع بنجاح (محاكاة)' : 'Simulate Successful Payment' }}
                            </AppButton>
                            <AppButton action="cancel" variant="danger" class="min-h-[44px]" @click="simulatePayment('failed')">
                                {{ locale === 'ar' ? 'محاكاة فشل الدفع' : 'Simulate Failed Payment' }}
                            </AppButton>
                        </div>
                    </template>
                    <AppAlert v-else variant="info">
                        {{ locale === 'ar' ? 'الطلب بانتظار تأكيد الدفع من بوابة Paylink.sa.' : 'Awaiting payment confirmation from Paylink.sa.' }}
                    </AppAlert>
                </div>

                <!-- Failed -->
                <div v-else class="bg-surface border border-border rounded-card p-6 space-y-4">
                    <div class="flex items-start gap-3">
                        <XCircle class="w-7 h-7 text-danger shrink-0" :stroke-width="2" />
                        <div class="space-y-1">
                            <h1 class="text-lg font-bold text-primary-dark">
                                {{ locale === 'ar' ? 'لم تكتمل عملية الدفع' : 'Payment Not Completed' }}
                            </h1>
                            <p class="text-sm text-ink-secondary">
                                {{ locale === 'ar' ? 'يمكنك إعادة المحاولة لشراء المنتج في أي وقت.' : 'You can try purchasing the product again anytime.' }}
                            </p>
                        </div>
                    </div>
                    <Link v-if="order.product?.slug && $page.props.storeOpen" :href="`/store/${order.product.slug}`" class="inline-flex">
                        <AppButton action="reset">
                            <span>{{ locale === 'ar' ? 'إعادة محاولة الشراء' : 'Try Again' }}</span>
                        </AppButton>
                    </Link>
                </div>
            </div>
        </main>
    </div>
</template>
