<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowRight, CheckCircle2, ExternalLink, FileText, ShieldCheck, ShoppingBag } from 'lucide-vue-next';
import { useLocale } from '../../composables/useLocale';
import ThemeLocaleControls from '../../Components/UI/ThemeLocaleControls.vue';
import AppAlert from '../../Components/UI/AppAlert.vue';

const props = defineProps({
    product: Object,
    related: { type: Array, default: () => [] },
});

const page = usePage();
const { locale, t } = useLocale();
const authUser = page.props.auth?.user;

const form = useForm({
    buyer_name: authUser?.name || '',
    buyer_email: authUser?.email || '',
    buyer_phone: '',
    coupon_code: '',
});

const submitCheckout = () => {
    form.post(`/store/${props.product.id}/checkout`);
};
</script>

<template>
    <Head :title="`${locale === 'ar' ? product.title_ar : (product.title_en || product.title_ar)} — ${t('brand.name')}`" />

    <div class="min-h-screen bg-canvas flex flex-col">
        <!-- Header -->
        <header class="sticky top-0 z-20 bg-surface/95 backdrop-blur border-b border-border">
            <div class="max-w-6xl mx-auto px-3 sm:px-6 h-16 flex items-center justify-between gap-2 sm:gap-4">
                <Link href="/" class="inline-flex items-center gap-1.5 select-none min-w-0">
                    <img src="/images/logo.png" alt="" width="36" height="36" class="h-8 w-8 sm:h-9 sm:w-9 object-contain shrink-0" />
                    <span class="font-semibold text-sm sm:text-base text-accent tracking-tight whitespace-nowrap truncate">
                        {{ t('brand.name') }}
                    </span>
                </Link>

                <div class="flex items-center gap-1.5 shrink-0">
                    <ThemeLocaleControls />
                    <Link
                        href="/store"
                        class="h-9 sm:h-8 px-3 inline-flex items-center gap-1 text-xs font-medium rounded-[5px] border border-border bg-surface text-ink-secondary hover:text-ink hover:bg-surface-subtle transition whitespace-nowrap"
                    >
                        <ArrowRight class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                        <span>{{ locale === 'ar' ? 'العودة للمتجر' : 'Back to Store' }}</span>
                    </Link>
                </div>
            </div>
        </header>

        <main class="flex-1 py-8 sm:py-12">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 space-y-10">
                <AppAlert v-if="$page.props.flash?.error" variant="danger">
                    {{ $page.props.flash.error }}
                </AppAlert>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    <!-- Product Details -->
                    <div class="lg:col-span-7 space-y-5">
                        <div class="bg-surface border border-border rounded-[5px] overflow-hidden">
                            <div class="aspect-[16/9] bg-canvas border-b border-border-subtle overflow-hidden">
                                <img
                                    v-if="product.cover_image_url"
                                    :src="product.cover_image_url"
                                    :alt="locale === 'ar' ? product.title_ar : (product.title_en || product.title_ar)"
                                    class="w-full h-full object-cover"
                                />
                                <div v-else class="w-full h-full flex flex-col items-center justify-center gap-2.5 text-ink-muted p-6">
                                    <FileText class="w-14 h-14 text-accent/80" :stroke-width="1.4" />
                                    <span class="text-xs font-mono font-semibold uppercase px-2.5 py-1 rounded-[4px] bg-surface border border-border">
                                        {{ product.file_format || 'PPTX' }}
                                    </span>
                                </div>
                            </div>

                            <div class="p-5 sm:p-6 space-y-4">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span v-if="product.category" class="px-2.5 py-1 rounded-[5px] bg-surface-subtle border border-border-subtle text-ink-secondary font-medium">
                                        {{ locale === 'ar' ? product.category.name_ar : (product.category.name_en || product.category.name_ar) }}
                                    </span>
                                    <span v-if="product.file_format" class="px-2.5 py-1 rounded-[5px] bg-accent-soft text-accent font-mono font-semibold uppercase">
                                        {{ product.file_format }}
                                    </span>
                                    <span class="px-2.5 py-1 rounded-[5px] bg-canvas border border-border-subtle text-ink-muted">
                                        {{ locale === 'ar' ? `حتى ${product.max_downloads} مرات تحميل` : `Up to ${product.max_downloads} downloads` }}
                                    </span>
                                </div>

                                <h1 class="text-xl sm:text-2xl font-bold text-primary-dark leading-snug">
                                    {{ locale === 'ar' ? product.title_ar : (product.title_en || product.title_ar) }}
                                </h1>

                                <p v-if="locale === 'ar' ? product.summary_ar : (product.summary_en || product.summary_ar)" class="text-sm sm:text-base text-ink-secondary leading-relaxed">
                                    {{ locale === 'ar' ? product.summary_ar : (product.summary_en || product.summary_ar) }}
                                </p>

                                <div v-if="locale === 'ar' ? product.description_ar : (product.description_en || product.description_ar)" class="pt-4 border-t border-border-subtle space-y-2">
                                    <h2 class="text-sm font-semibold text-primary-dark">
                                        {{ locale === 'ar' ? 'تفاصيل ومحتويات العرض' : 'What is included' }}
                                    </h2>
                                    <p class="text-sm text-ink-secondary leading-relaxed whitespace-pre-line">
                                        {{ locale === 'ar' ? product.description_ar : (product.description_en || product.description_ar) }}
                                    </p>
                                </div>

                                <div v-if="product.preview_url" class="pt-2">
                                    <a
                                        :href="product.preview_url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="min-h-[42px] px-4 inline-flex items-center gap-2 rounded-[5px] border border-border bg-canvas hover:bg-surface-subtle text-sm font-medium text-ink transition"
                                    >
                                        <ExternalLink class="w-4 h-4 text-accent shrink-0" :stroke-width="1.75" />
                                        <span>{{ locale === 'ar' ? 'معاينة عينة من العرض' : 'Preview Sample' }}</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Instant Checkout Card (Guest or Logged-in) -->
                    <div class="lg:col-span-5">
                        <div class="bg-surface border border-border rounded-[5px] p-5 sm:p-6 space-y-5 lg:sticky lg:top-24">
                            <div class="flex items-baseline justify-between gap-3 pb-4 border-b border-border-subtle">
                                <div>
                                    <p class="text-xs text-ink-muted">{{ locale === 'ar' ? 'السعر شامل التحميل الفوري' : 'Instant Download Price' }}</p>
                                    <div class="flex items-baseline gap-2 mt-1">
                                        <span class="text-3xl font-bold text-primary-dark tabular-nums">{{ product.price }}</span>
                                        <span class="text-sm font-medium text-ink-secondary">{{ product.currency }}</span>
                                        <span v-if="product.compare_at_price && Number(product.compare_at_price) > Number(product.price)" class="text-sm text-ink-muted line-through tabular-nums">
                                            {{ product.compare_at_price }}
                                        </span>
                                    </div>
                                </div>
                                <span class="px-2.5 py-1 rounded-[5px] bg-success-soft text-success text-xs font-medium">
                                    {{ locale === 'ar' ? 'تسليم فوري' : 'Instant Delivery' }}
                                </span>
                            </div>

                            <div class="p-3 rounded-[5px] bg-canvas border border-border-subtle text-xs text-ink-secondary flex items-start gap-2 leading-relaxed">
                                <CheckCircle2 class="w-4 h-4 text-success shrink-0 mt-0.5" :stroke-width="2" />
                                <span>
                                    {{
                                        locale === 'ar'
                                            ? 'لا يشترط إنشاء حساب — بعد الدفع عبر Paylink ستنتقل مباشرة لصفحة التحميل ويصلك الرابط على بريدك الإلكتروني.'
                                            : 'No account required — after paying via Paylink, you get immediate download access plus an email copy.'
                                    }}
                                </span>
                            </div>

                            <form class="space-y-3.5" @submit.prevent="submitCheckout">
                                <div class="space-y-1.5">
                                    <label for="buyer-name" class="block text-sm font-medium text-ink">
                                        {{ locale === 'ar' ? 'الاسم الكامل' : 'Full Name' }} <span class="text-danger">*</span>
                                    </label>
                                    <input
                                        id="buyer-name"
                                        v-model="form.buyer_name"
                                        type="text"
                                        required
                                        autocomplete="name"
                                        :placeholder="locale === 'ar' ? 'أدخل اسمك' : 'Your full name'"
                                        class="w-full min-h-[44px] rounded-[5px] border border-border bg-canvas px-3.5 text-[16px] text-ink focus:outline-none focus:border-primary"
                                    />
                                    <p v-if="form.errors.buyer_name" class="text-xs text-danger">{{ form.errors.buyer_name }}</p>
                                </div>

                                <div class="space-y-1.5">
                                    <label for="buyer-email" class="block text-sm font-medium text-ink">
                                        {{ locale === 'ar' ? 'البريد الإلكتروني (لإرسال رابط التحميل)' : 'Email (for download link)' }} <span class="text-danger">*</span>
                                    </label>
                                    <input
                                        id="buyer-email"
                                        v-model="form.buyer_email"
                                        type="email"
                                        dir="ltr"
                                        inputmode="email"
                                        autocomplete="email"
                                        required
                                        placeholder="you@example.com"
                                        class="w-full min-h-[44px] rounded-[5px] border border-border bg-canvas px-3.5 text-[16px] text-ink focus:outline-none focus:border-primary"
                                    />
                                    <p v-if="form.errors.buyer_email" class="text-xs text-danger">{{ form.errors.buyer_email }}</p>
                                </div>

                                <div class="space-y-1.5">
                                    <label for="buyer-phone" class="block text-sm font-medium text-ink">
                                        {{ locale === 'ar' ? 'رقم الجوال' : 'Mobile Number' }} <span class="text-danger">*</span>
                                    </label>
                                    <input
                                        id="buyer-phone"
                                        v-model="form.buyer_phone"
                                        type="tel"
                                        dir="ltr"
                                        inputmode="tel"
                                        autocomplete="tel"
                                        required
                                        placeholder="05xxxxxxxx"
                                        class="w-full min-h-[44px] rounded-[5px] border border-border bg-canvas px-3.5 text-[16px] text-ink focus:outline-none focus:border-primary"
                                    />
                                    <p v-if="form.errors.buyer_phone" class="text-xs text-danger">{{ form.errors.buyer_phone }}</p>
                                </div>

                                <div class="space-y-1.5">
                                    <label for="buyer-coupon" class="block text-sm font-medium text-ink">
                                        {{ locale === 'ar' ? 'كود خصم (اختياري)' : 'Coupon Code (optional)' }}
                                    </label>
                                    <input
                                        id="buyer-coupon"
                                        v-model="form.coupon_code"
                                        type="text"
                                        dir="ltr"
                                        :placeholder="locale === 'ar' ? 'أدخل الكوبون إن وجد' : 'Optional promo code'"
                                        class="w-full min-h-[44px] rounded-[5px] border border-border bg-canvas px-3.5 text-[16px] text-ink focus:outline-none focus:border-primary"
                                    />
                                    <p v-if="form.errors.coupon_code" class="text-xs text-danger">{{ form.errors.coupon_code }}</p>
                                </div>

                                <button
                                    type="submit"
                                    :disabled="form.processing"
                                    class="w-full min-h-[46px] px-5 inline-flex items-center justify-center gap-2 rounded-[5px] bg-[#A65E18] hover:bg-[#8F5013] disabled:opacity-60 text-white text-sm sm:text-base font-semibold transition cursor-pointer"
                                >
                                    <ShoppingBag class="w-4 h-4 shrink-0" :stroke-width="2" />
                                    <span>
                                        {{
                                            form.processing
                                                ? (locale === 'ar' ? 'جاري التحويل للدفع...' : 'Redirecting to Paylink...')
                                                : (locale === 'ar' ? 'اشترِ الآن عبر Paylink' : 'Buy Now with Paylink')
                                        }}
                                    </span>
                                </button>

                                <p class="inline-flex items-center gap-1.5 text-xs text-ink-muted">
                                    <ShieldCheck class="w-4 h-4 text-success shrink-0" :stroke-width="1.8" />
                                    <span>{{ locale === 'ar' ? 'دفع إلكتروني آمن عبر Paylink.sa (مدى / فيزا / Apple Pay).' : 'Secure checkout via Paylink.sa (Mada / Visa / Apple Pay).' }}</span>
                                </p>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Related Products -->
                <div v-if="related.length" class="space-y-4 pt-6 border-t border-border">
                    <h2 class="text-lg font-bold text-primary-dark">
                        {{ locale === 'ar' ? 'عروض أخرى قد تهمك' : 'Related Presentations' }}
                    </h2>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <Link
                            v-for="item in related"
                            :key="item.id"
                            :href="`/store/${item.slug}`"
                            class="bg-surface border border-border hover:border-primary/40 rounded-[5px] p-4 flex flex-col justify-between gap-3 transition"
                        >
                            <div class="space-y-1.5">
                                <span v-if="item.file_format" class="text-[11px] font-mono text-accent font-semibold uppercase">{{ item.file_format }}</span>
                                <h3 class="text-sm font-bold text-primary-dark leading-snug line-clamp-2">
                                    {{ locale === 'ar' ? item.title_ar : (item.title_en || item.title_ar) }}
                                </h3>
                            </div>
                            <div class="text-sm font-bold text-ink tabular-nums">{{ item.price }} {{ item.currency }}</div>
                        </Link>
                    </div>
                </div>
            </div>
        </main>
    </div>
</template>
