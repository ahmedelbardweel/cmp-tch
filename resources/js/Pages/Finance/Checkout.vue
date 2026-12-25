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

            <!-- Bank Transfer Instructions -->
            <AppCard
                v-if="gateway?.code === 'bank_transfer'"
                :title="locale === 'ar' ? 'بيانات التحويل البنكي' : 'Bank Transfer Instructions'"
            >
                <div class="space-y-4 text-sm">
                    <AppAlert variant="info">
                        {{
                            locale === 'ar'
                                ? 'تم إنشاء فاتورتك واشتراكك بحالة انتظار. بعد إتمام التحويل البنكي، سيقوم مدير النظام بتأكيد السداد وتفعيل اشتراكك فوراً.'
                                : 'Your invoice and subscription are pending. Once you complete the transfer, an administrator will confirm payment and activate your subscription.'
                        }}
                    </AppAlert>

                    <div class="p-4 rounded-[5px] bg-canvas border border-border space-y-2">
                        <div class="flex justify-between">
                            <span class="text-ink-muted">{{ locale === 'ar' ? 'البنك' : 'Bank' }}</span>
                            <span class="font-medium text-ink">{{ gateway.bank_info?.bank_name || '-' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-ink-muted">{{ locale === 'ar' ? 'اسم الحساب' : 'Account Name' }}</span>
                            <span class="font-medium text-ink">{{ gateway.bank_info?.account_name || '-' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-ink-muted">IBAN</span>
                            <span class="font-mono font-medium text-ink">{{ gateway.bank_info?.iban || '-' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-ink-muted">{{ locale === 'ar' ? 'رقم المرجع' : 'Reference' }}</span>
                            <span class="font-mono font-semibold text-accent">{{ transaction.reference }}</span>
                        </div>
                    </div>

                    <Link href="/subscriptions">
                        <AppButton variant="primary">
                            {{ locale === 'ar' ? 'العودة لصفحة الاشتراكات' : 'Back to Subscriptions' }}
                        </AppButton>
                    </Link>
                </div>
            </AppCard>

            <!-- Sandbox Electronic Gateway Checkout -->
            <AppCard
                v-else
                :title="locale === 'ar' ? 'بوابة الدفع التجريبية (Sandbox)' : 'Sandbox Payment Gateway'"
                :subtitle="locale === 'ar' ? 'محاكاة بوابة الدفع لاختبار عملية السداد والـ Callback قبل التفعيل المباشر' : 'Simulated checkout to test payment completion & callback before going Live'"
            >
                <div class="space-y-4">
                    <AppAlert variant="warning">
                        {{
                            locale === 'ar'
                                ? 'البوابة حالياً في الوضع التجريبي (Sandbox). للتحويل للدفع الحقيقي، أضف مفاتيح البوابة واختر الوضع المباشر (Live) من صفحة بوابات الدفع.'
                                : 'This gateway is in Sandbox mode. To accept real payments, add API keys and switch to Live mode in Payment Gateways.'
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
