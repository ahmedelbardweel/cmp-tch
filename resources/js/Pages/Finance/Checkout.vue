<script setup>
import { computed } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import AppAlert from '../../Components/UI/AppAlert.vue';

const props = defineProps({
    transaction: Object,
    gateway: Object,
    canSimulate: { type: Boolean, default: false },
});

const { locale } = useLocale();
const invoice = computed(() => props.transaction.invoice);
const plan = computed(() => invoice.value?.subscription?.plan);

const couponForm = useForm({
    coupon_code: invoice.value?.coupon?.code || '',
});

const applyCoupon = () => {
    couponForm.post(`/checkout/${props.transaction.reference}/coupon`, {
        preserveScroll: true,
    });
};

const simulateCallback = (status) => {
    router.post(`/checkout/${props.transaction.reference}/callback`, {
        status,
        id: `SBX-${Date.now()}`,
    });
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'إتمام الدفع' : 'Complete Payment'" />

    <AppLayout :title="locale === 'ar' ? 'إتمام الدفع' : 'Complete Payment'">
        <div class="max-w-2xl space-y-5">
            <!-- Invoice Summary -->
            <AppCard :title="locale === 'ar' ? 'ملخص الفاتورة' : 'Invoice Summary'">
                <template #header>
                    <AppBadge variant="accent">{{ invoice?.invoice_number }}</AppBadge>
                </template>

                <div class="space-y-4">
                    <div class="space-y-2.5 text-sm">
                        <div class="flex justify-between">
                            <span class="text-ink-muted">{{ locale === 'ar' ? 'الباقة' : 'Plan' }}</span>
                            <span class="font-medium text-ink">{{ locale === 'ar' ? plan?.name_ar : plan?.name_en }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-ink-muted">{{ locale === 'ar' ? 'بوابة الدفع' : 'Payment Gateway' }}</span>
                            <span class="font-medium text-ink">{{ locale === 'ar' ? gateway?.name_ar : gateway?.name_en }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-ink-muted">{{ locale === 'ar' ? 'المبلغ الأساسي' : 'Subtotal' }}</span>
                            <span class="text-ink">{{ invoice?.subtotal }} {{ invoice?.currency }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-ink-muted">{{ locale === 'ar' ? 'كوبون الخصم' : 'Discount Coupon' }}</span>
                            <span v-if="Number(invoice?.discount_amount) > 0" class="text-success font-medium">
                                -{{ invoice?.discount_amount }} {{ invoice?.currency }}
                                <span v-if="invoice?.coupon?.code" class="font-mono text-xs ms-1">({{ invoice.coupon.code }})</span>
                            </span>
                            <span v-else class="text-ink-muted text-xs">
                                {{ locale === 'ar' ? 'لم يتم تطبيق كوبون' : 'None applied' }}
                            </span>
                        </div>
                        <div class="flex justify-between text-xs text-ink-muted">
                            <span>{{ locale === 'ar' ? 'شامل ضريبة القيمة المضافة (15%)' : 'Includes VAT (15%)' }}</span>
                            <span>{{ invoice?.tax_amount }} {{ invoice?.currency }}</span>
                        </div>
                        <div class="pt-3 border-t border-border flex justify-between text-base font-bold text-primary-dark">
                            <span>{{ locale === 'ar' ? 'الإجمالي المستحق' : 'Total Due' }}</span>
                            <span>{{ invoice?.total }} {{ invoice?.currency }}</span>
                        </div>
                    </div>

                    <!-- Coupon Code Box Right on Checkout -->
                    <form
                        v-if="transaction.status === 'pending'"
                        @submit.prevent="applyCoupon"
                        class="pt-4 border-t border-border-subtle flex flex-wrap items-end gap-2.5"
                    >
                        <div class="flex-1 min-w-[200px]">
                            <AppInput
                                v-model="couponForm.coupon_code"
                                :label="locale === 'ar' ? 'كوبون الخصم' : 'Discount Coupon'"
                                :placeholder="locale === 'ar' ? 'أدخل كود الخصم (مثال: WELCOME20)' : 'Enter coupon code (e.g. WELCOME20)'"
                                :error="couponForm.errors.coupon_code"
                            />
                        </div>
                        <AppButton type="submit" variant="accent" :disabled="couponForm.processing || !couponForm.coupon_code">
                            {{ locale === 'ar' ? 'تطبيق الكوبون' : 'Apply Coupon' }}
                        </AppButton>
                    </form>
                </div>
            </AppCard>

            <AppAlert v-if="transaction.status === 'pending' && !canSimulate" variant="info">
                {{
                    locale === 'ar'
                        ? 'طلبك محفوظ، وسيتم تفعيل اشتراكك بعد تأكيد الإدارة لاستلام الدفع.'
                        : 'Your order is saved. Your subscription will be activated once an administrator confirms the payment.'
                }}
            </AppAlert>

            <!-- Payment simulator (local development only) -->
            <AppCard
                v-if="canSimulate"
                :title="locale === 'ar' ? 'بوابة الدفع التجريبية (Paylink Sandbox)' : 'Paylink Sandbox Checkout'"
                :subtitle="locale === 'ar' ? 'محاكاة بوابة الدفع لاختبار عملية السداد قبل إدخال مفاتيح Paylink المباشرة' : 'Simulated checkout to test payment completion before entering Paylink keys'"
            >
                <div class="space-y-4">
                    <AppAlert variant="warning">
                        {{
                            locale === 'ar'
                                ? 'لم يتم إدخال مفاتيح Paylink.sa بعد. للتحويل للدفع الفعلي عبر Paylink، أدخل API ID و Secret Key من صفحة إدارة بوابة الدفع.'
                                : 'Paylink.sa credentials are not configured yet. Enter API ID and Secret Key in Payment Gateway settings to enable live Paylink checkout.'
                        }}
                    </AppAlert>

                    <div class="flex flex-wrap gap-3 pt-1">
                        <AppButton variant="primary" @click="simulateCallback('paid')">
                            {{ locale === 'ar' ? 'إتمام الدفع بنجاح (محاكاة)' : 'Simulate Successful Payment' }}
                        </AppButton>
                        <AppButton variant="danger" @click="simulateCallback('failed')">
                            {{ locale === 'ar' ? 'محاكاة فشل الدفع' : 'Simulate Failed Payment' }}
                        </AppButton>
                        <Link href="/subscriptions">
                            <AppButton variant="secondary">
                                {{ locale === 'ar' ? 'رجوع' : 'Back' }}
                            </AppButton>
                        </Link>
                    </div>
                </div>
            </AppCard>
        </div>
    </AppLayout>
</template>
