<script setup>
import AppNumber from '../Components/UI/AppNumber.vue';
import Unfold from '../Components/UI/Unfold.vue';
import { computed, reactive, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, MessageCircle } from 'lucide-vue-next';
import { useLocale } from '../composables/useLocale';
import SiteHeader from '../Components/UI/SiteHeader.vue';
import AppButton from '../Components/UI/AppButton.vue';
import ContactSection from '../Components/Landing/ContactSection.vue';
import HomeCta from '../Components/Landing/HomeCta.vue';
import HomeDoors from '../Components/Landing/HomeDoors.vue';
import HomeFeatures from '../Components/Landing/HomeFeatures.vue';
import HomeHero from '../Components/Landing/HomeHero.vue';
import HomeLicense from '../Components/Landing/HomeLicense.vue';
import SectionTitle from '../Components/Landing/SectionTitle.vue';

const props = defineProps({
    landing: Object,
    plans: Array,
    reviews: { type: Array, default: () => [] },
    reviewsSummary: { type: Object, default: () => ({ count: 0, average: 0 }) },
    services: { type: Object, default: () => ({ count: 0, shown: [] }) },
    license: { type: Object, default: null },
});

const { locale, t } = useLocale();
const openFaq = ref(0);

// Per-card Coupon State on Landing Page
const couponCodes = reactive({});
const couponResults = reactive({});
const couponLoading = reactive({});

const applyPlanCoupon = async (plan) => {
    const code = (couponCodes[plan.id] || '').trim();
    if (!code) return;
    couponLoading[plan.id] = true;
    try {
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const res = await fetch('/coupons/preview', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': token,
            },
            body: JSON.stringify({ code, plan_id: plan.id }),
        });
        if (res.ok) {
            couponResults[plan.id] = await res.json();
        } else {
            couponResults[plan.id] = {
                valid: false,
                message: locale.value === 'ar' ? 'تعذر التحقق من الكوبون.' : 'Could not validate coupon.',
            };
        }
    } finally {
        couponLoading[plan.id] = false;
    }
};

const clearPlanCoupon = (planId) => {
    couponCodes[planId] = '';
    delete couponResults[planId];
};

// One line saying what the plan sells
const planSells = (plan) => {
    const ar = locale.value === 'ar';
    const parts = [];
    if (plan.covers_content !== false) {
        parts.push(plan.subjects_limit
            ? (ar ? `ملفات مقررات تختارها (حتى ${plan.subjects_limit})` : `Files of up to ${plan.subjects_limit} subjects you pick`)
            : (ar ? 'ملفات المواد' : 'Subject files'));
    }
    if (plan.includes_courses !== false) parts.push(ar ? 'الرخصة المهنية' : 'Professional licence');
    return (ar ? 'تشمل: ' : 'Includes: ') + parts.join(ar ? '، ' : ', ');
};

const subscribeHref = (planId, isLoggedIn) => {
    const base = isLoggedIn ? '/subscriptions' : '/register';
    const applied = couponResults[planId]?.valid ? (couponCodes[planId] || '').trim() : '';
    return applied ? `${base}?coupon=${encodeURIComponent(applied)}` : base;
};

const field = (base) => {
    const key = `${base}_${locale.value === 'en' ? 'en' : 'ar'}`;
    return props.landing?.[key] || props.landing?.[`${base}_ar`] || '';
};

const hasPlans = computed(() => Boolean(props.landing?.show_pricing && props.plans?.length));
const hasFeatures = computed(() => Boolean(props.landing?.show_features && props.landing?.features?.length));
// Said above the page only while a plan of the subjects really brings the licence course with it
const licenseWithPlan = computed(() => Boolean(props.license && props.plans?.some((plan) => plan.covers_content !== false && plan.includes_courses)));

const visibleSections = computed(() => {
    const order = ['start'];
    if ((props.landing?.show_reviews ?? true) && props.reviews?.length) order.push('reviews');
    if (hasFeatures.value) order.push('features');
    if (hasPlans.value) order.push('pricing');
    if (props.landing?.show_about ?? true) order.push('about');
    if (props.landing?.show_faq && props.landing?.faqs?.length) order.push('faq');
    if (props.landing?.show_contact ?? true) order.push('contact');
    return order;
});

const isAltSection = (key) => {
    const idx = visibleSections.value.indexOf(key);
    return idx >= 0 && idx % 2 === 1;
};

const sectionBgClass = (key) => (isAltSection(key) ? 'bg-surface border-t border-border' : 'bg-canvas border-t border-border');
const cardBgClass = (key) => (isAltSection(key) ? 'bg-canvas' : 'bg-surface');

const aboutPoints = computed(() => {
    return Array.isArray(props.landing?.about_points) ? props.landing.about_points : [];
});

const whatsappDigits = computed(() => {
    const raw = props.landing?.contact_whatsapp || props.landing?.contact_phone || '';
    // wa.me wants 9665…, however the number was written in the settings
    return String(raw).replace(/\D+/g, '').replace(/^00/, '').replace(/^0?5(?=\d{8}$)/, '9665');
});

const whatsappHref = computed(() => {
    if (props.landing?.social_whatsapp) return props.landing.social_whatsapp;
    if (whatsappDigits.value) return `https://wa.me/${whatsappDigits.value}`;
    return '';
});

const socialLinks = computed(() => {
    const items = [
        { key: 'whatsapp', label: 'WhatsApp', url: props.landing?.social_whatsapp || (whatsappDigits.value ? `https://wa.me/${whatsappDigits.value}` : '') },
        { key: 'twitter', label: 'X / Twitter', url: props.landing?.social_twitter || '' },
        { key: 'instagram', label: 'Instagram', url: props.landing?.social_instagram || '' },
        { key: 'youtube', label: 'YouTube', url: props.landing?.social_youtube || '' },
        { key: 'telegram', label: 'Telegram', url: props.landing?.social_telegram || '' },
        { key: 'tiktok', label: 'TikTok', url: props.landing?.social_tiktok || '' },
    ];
    return items.filter((item) => Boolean(item.url && item.url.trim()));
});

</script>

<template>
    <Head :title="t('brand.name')" />

    <div class="min-h-screen bg-canvas flex flex-col">
        <a v-if="licenseWithPlan" href="#license" class="logo-panel night min-h-[44px] px-4 py-2 flex items-center justify-center gap-2.5 text-white text-[13px] sm:text-[15px]">
            <span class="rounded-full bg-logo text-on-accent text-xs font-bold px-3 py-1 shrink-0">جديد</span>
            <span class="min-w-0"><b>الرخصة المهنية</b> مشمولة مع اشتراك المواد</span>
            <ArrowLeft class="w-4 h-4 shrink-0" :stroke-width="2" aria-hidden="true" />
        </a>
        <SiteHeader class="sticky top-0 z-30" />

        <main class="flex-1">
            <HomeHero
                :badge="field('hero_badge')"
                :title="field('hero_title')"
                :text="field('hero_subtitle')"
                :primary="field('hero_cta_primary')"
                :secondary="field('hero_cta_secondary')"
                :has-plans="hasPlans"
                :services="services"
                :reviews="reviewsSummary"
            />

            <section id="start" :class="['scroll-mt-16 py-14 sm:py-20', sectionBgClass('start')]">
                <HomeDoors :has-plans="hasPlans" :license="license" :services-count="services.count" />
            </section>

            <!-- Teacher Reviews Section -->
            <section
                v-if="(landing.show_reviews ?? true) && reviews?.length"
                id="reviews"
                :class="['scroll-mt-10 py-16 sm:py-20', sectionBgClass('reviews')]"
            >
                <div class="max-w-6xl mx-auto px-4 sm:px-6 space-y-10">
                    <SectionTitle badge="آراء المعلمين" title="ماذا يقول المعلمون؟" text="كلمات من زملاء جرّبوا المنصة." />

                    <!-- One swipeable row on phones instead of a very long column -->
                    <div class="reviews-row md:grid md:grid-cols-3 gap-3 md:gap-5 max-md:flex max-md:overflow-x-auto max-md:snap-x max-md:snap-mandatory max-md:-mx-4 max-md:px-4 max-md:scroll-px-4" tabindex="0" role="region" :aria-label="locale === 'ar' ? 'آراء المعلمين' : 'Teacher reviews'">
                        <div
                            v-for="rev in reviews"
                            :key="rev.id"
                            :class="[cardBgClass('reviews'), 'border border-border rounded-[5px] p-5 md:p-6 flex flex-col justify-between gap-5 max-md:w-[85%] max-md:shrink-0 max-md:snap-start']"
                        >
                            <div class="space-y-3">
                                <div class="flex items-center gap-0.5 text-base">
                                    <span
                                        v-for="s in 5"
                                        :key="s"
                                        :class="s <= rev.rating ? 'text-accent' : 'text-border-strong'"
                                    >
                                        ★
                                    </span>
                                </div>
                                <p class="text-sm text-ink-secondary leading-relaxed">
                                    «{{ rev.content }}»
                                </p>
                            </div>

                            <div class="pt-3 border-t border-border-subtle">
                                <div class="font-semibold text-sm text-ink">{{ rev.author_name }}</div>
                                <div v-if="rev.author_title" class="text-xs text-ink-muted mt-0.5">{{ rev.author_title }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section v-if="license" id="license" class="scroll-mt-10 py-10 sm:py-14">
                <HomeLicense :license="license" :has-plans="hasPlans" />
            </section>

            <section v-if="hasFeatures" id="features" :class="['scroll-mt-16 py-14 sm:py-20', sectionBgClass('features')]">
                <HomeFeatures :title="field('features_title')" :text="field('features_subtitle')" :features="landing.features" :card-class="cardBgClass('features')" />
            </section>

            <!-- Pricing & Subscriptions Section -->
            <section v-if="landing.show_pricing && plans?.length" id="pricing" :class="['scroll-mt-10 py-16 sm:py-20', sectionBgClass('pricing')]">
                <div class="max-w-6xl mx-auto px-4 sm:px-6 space-y-10">
                    <SectionTitle badge="الأسعار" :title="field('pricing_title')" :text="field('pricing_subtitle')" />

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        <div
                            v-for="plan in plans"
                            :key="plan.id"
                            :class="[cardBgClass('pricing'), 'border border-border rounded-[5px] p-5 sm:p-6 flex flex-col justify-between space-y-5']"
                        >
                            <div class="space-y-4">
                                <div>
                                    <h3 class="text-lg sm:text-xl font-bold text-primary-dark">
                                        {{ locale === 'ar' ? plan.name_ar : plan.name_en }}
                                    </h3>
                                    <p v-if="locale === 'ar' ? plan.description_ar : plan.description_en" class="text-sm text-ink-secondary mt-1 leading-relaxed">
                                        {{ locale === 'ar' ? plan.description_ar : plan.description_en }}
                                    </p>
                                </div>

                                <div class="py-3.5 border-y border-border-subtle space-y-2.5">
                                    <template v-if="couponResults[plan.id]?.valid">
                                        <div class="flex items-baseline gap-2 flex-wrap">
                                            <span class="text-3xl font-bold text-accent tabular-nums"><AppNumber :value="Number(couponResults[plan.id].final_price).toFixed(2)" :from="plan.price" /></span>
                                            <span class="text-sm font-medium text-ink-secondary">ر.س</span>
                                            <span class="text-sm text-ink-muted line-through tabular-nums">{{ plan.price }}</span>
                                        </div>
                                        <span class="inline-block text-xs font-medium text-success bg-success-soft px-2 py-0.5 rounded-[5px]">
                                            {{ locale === 'ar'
                                                ? `وفّرت ${Number(couponResults[plan.id].discount_amount).toFixed(2)} ر.س`
                                                : `You save ${Number(couponResults[plan.id].discount_amount).toFixed(2)} ر.س` }}
                                        </span>
                                    </template>
                                    <template v-else>
                                        <div class="flex items-baseline gap-1.5">
                                            <span class="text-3xl font-bold text-primary-dark tabular-nums">{{ plan.price }}</span>
                                            <span class="text-sm font-medium text-ink-secondary">ر.س</span>
                                        </div>
                                    </template>
                                    <div class="flex flex-wrap items-center gap-1.5 text-xs font-medium text-ink-secondary">
                                        <span class="px-2.5 py-1 rounded-[5px] bg-surface-subtle border border-border-subtle">
                                            {{ locale === 'ar' ? `المدة: ${plan.duration_days} يوماً` : `Duration: ${plan.duration_days} days` }}
                                        </span>
                                        <span class="px-2.5 py-1 rounded-[5px] bg-surface-subtle border border-border-subtle">
                                            {{ locale === 'ar' ? `حتى ${plan.max_devices} أجهزة` : `Up to ${plan.max_devices} devices` }}
                                        </span>
                                    </div>
                                </div>

                                <p class="text-sm font-medium text-ink">{{ planSells(plan) }}</p>

                                <ul v-if="(locale === 'ar' ? plan.features_ar : plan.features_en)?.length" class="space-y-2.5 text-sm text-ink-secondary leading-relaxed">
                                    <li v-for="item in (locale === 'ar' ? plan.features_ar : plan.features_en)" :key="item" class="flex items-start gap-2">
                                        <span class="text-accent font-bold mt-0.5 shrink-0">✓</span>
                                        <span>{{ item }}</span>
                                    </li>
                                </ul>
                            </div>

                            <div class="space-y-2.5 pt-2 border-t border-border-subtle">
                                <!-- Per-Card Coupon Input -->
                                <div class="space-y-1.5">
                                    <div class="flex items-center gap-1.5 min-w-0">
                                        <input
                                            v-model="couponCodes[plan.id]"
                                            type="text"
                                            :aria-label="locale === 'ar' ? 'كود الخصم' : 'Coupon code'"
                                            :placeholder="locale === 'ar' ? 'كود خصم مثل SAVE25' : 'Coupon, e.g. SAVE25'"
                                            class="flex-1 min-w-0 min-h-[42px] sm:h-9 rounded-[5px] border border-border bg-canvas px-3 text-[16px] text-ink focus:outline-none focus:border-primary"
                                            @keyup.enter.prevent="applyPlanCoupon(plan)"
                                        />
                                        <AppButton action="save"
                                            type="button"
                                            size="sm"
                                            class="min-h-[42px] sm:h-9 shrink-0"
                                            :loading="couponLoading[plan.id]"
                                            @click="applyPlanCoupon(plan)"
                                        >
                                            {{ locale === 'ar' ? 'تطبيق' : 'Apply' }}
                                        </AppButton>
                                        <button
                                            v-if="couponResults[plan.id]"
                                            type="button"
                                            @click="clearPlanCoupon(plan.id)"
                                            class="h-9 px-2 rounded-[5px] border border-border text-xs text-ink-muted hover:text-ink cursor-pointer shrink-0"
                                        >
                                            ×
                                        </button>
                                    </div>
                                    <p
                                        v-if="couponResults[plan.id]"
                                        :class="['text-xs', couponResults[plan.id].valid ? 'text-success' : 'text-danger']"
                                    >
                                        {{ couponResults[plan.id].message }}
                                    </p>
                                </div>

                                <Link :href="subscribeHref(plan.id, Boolean($page.props.auth?.user))" class="block">
                                    <AppButton action="subscribe" class="w-full">
                                        {{ locale === 'ar' ? 'اشترك الآن' : 'Subscribe Now' }}
                                    </AppButton>
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- About Us Section -->
            <section v-if="landing.show_about ?? true" id="about" :class="['scroll-mt-10 py-16 sm:py-20', sectionBgClass('about')]">
                <div class="max-w-6xl mx-auto px-4 sm:px-6 space-y-10">
                    <SectionTitle :badge="field('about_badge') || 'من نحن'" :title="field('about_title')" :text="field('about_body')" />

                    <!-- Core Pillars / Cards -->
                    <div v-if="aboutPoints.length" class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        <div
                            v-for="(point, idx) in aboutPoints"
                            :key="idx"
                            :class="[cardBgClass('about'), 'border border-border rounded-[5px] p-5 sm:p-6 space-y-2.5']"
                        >
                            <div class="flex items-center gap-2.5">
                                <span class="w-8 h-8 rounded-[5px] bg-accent-soft text-accent border border-accent/20 inline-flex items-center justify-center text-xs font-bold tabular-nums shrink-0">
                                    0{{ idx + 1 }}
                                </span>
                                <h3 class="text-base font-bold text-primary-dark leading-snug">
                                    {{ locale === 'ar' ? point.title_ar : (point.title_en || point.title_ar) }}
                                </h3>
                            </div>
                            <p class="text-sm text-ink-secondary leading-relaxed">
                                {{ locale === 'ar' ? point.desc_ar : (point.desc_en || point.desc_ar) }}
                            </p>
                        </div>
                    </div>

                    <div v-if="landing.show_contact ?? true" class="flex justify-center">
                        <a
                            href="#contact"
                            class="min-h-[42px] px-6 inline-flex items-center justify-center rounded-[5px] bg-logo hover:bg-logo-hover text-on-accent text-sm font-medium transition"
                        >
                            {{ locale === 'ar' ? 'تواصل معنا' : 'Contact Us' }}
                        </a>
                    </div>
                </div>
            </section>

            <!-- FAQ Section -->
            <section v-if="landing.show_faq && landing.faqs?.length" id="faq" :class="['scroll-mt-10 py-16 sm:py-20', sectionBgClass('faq')]">
                <div class="max-w-3xl mx-auto px-4 sm:px-6 space-y-8">
                    <SectionTitle badge="أسئلة" :title="field('faq_title')" />

                    <div class="space-y-2.5">
                        <div
                            v-for="(faq, idx) in landing.faqs"
                            :key="idx"
                            :class="[cardBgClass('faq'), 'border border-border rounded-[5px] overflow-hidden']"
                        >
                            <button
                                type="button"
                                @click="openFaq = openFaq === idx ? -1 : idx"
                                :aria-expanded="openFaq === idx"
                                class="w-full min-h-[48px] px-4 sm:px-5 py-3.5 sm:py-4 flex items-center justify-between gap-3 text-start text-sm sm:text-base font-semibold text-ink hover:bg-surface-subtle transition cursor-pointer"
                            >
                                <span class="leading-snug">{{ locale === 'ar' ? faq.q_ar : faq.q_en }}</span>
                                <span class="w-7 h-7 rounded-[5px] border border-border-subtle bg-surface inline-flex items-center justify-center text-ink-secondary shrink-0 text-base leading-none">{{ openFaq === idx ? '−' : '+' }}</span>
                            </button>
                            <Unfold>
                            <div v-if="openFaq === idx" class="px-4 sm:px-5 pb-4 text-sm text-ink-secondary leading-relaxed border-t border-border-subtle pt-3.5">
                                {{ locale === 'ar' ? faq.a_ar : faq.a_en }}
                            </div>
                            </Unfold>
                        </div>
                    </div>
                </div>
            </section>

            <section v-if="landing.show_cta && field('cta_title')" class="py-14 sm:py-20">
                <HomeCta :title="field('cta_title')" :text="field('cta_subtitle')" :has-plans="hasPlans" />
            </section>

            <!-- Contact Us Section -->
            <section v-if="landing.show_contact ?? true" id="contact" :class="['scroll-mt-10 py-16 sm:py-20', sectionBgClass('contact')]">
                <ContactSection
                    :badge="field('contact_badge')"
                    :title="field('contact_title')"
                    :subtitle="field('contact_subtitle')"
                    :location="field('contact_location')"
                    :email="landing.contact_email || ''"
                    :phone="landing.contact_phone || ''"
                    :whatsapp="whatsappHref"
                    :card-class="cardBgClass('contact')"
                />
            </section>
        </main>

        <!-- Professional Footer (Distinct Deep Brand Slate) -->
        <footer class="bg-[#1F2929] dark:bg-[#0F1313] text-white border-t border-white/10">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 pt-12 pb-24 sm:pb-8 space-y-10">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-8">
                    <!-- Brand & Summary -->
                    <div class="md:col-span-4 space-y-4">
                        <Link href="/" class="inline-flex items-center gap-1.5 select-none">
                            <img src="/images/logo.png" alt="" width="40" height="40" loading="lazy" class="h-10 w-10 object-contain shrink-0" />
                            <div>
                                <span class="block font-bold text-[#E39A4E] text-base leading-tight">
                                    {{ t('brand.name') }}
                                </span>
                                <span class="block text-xs text-white/80 mt-0.5">
                                    {{ locale === 'ar' ? 'منصة تعليمية تقنية' : 'Tech Education Platform' }}
                                </span>
                            </div>
                        </Link>

                        <p class="text-sm text-white/85 leading-relaxed max-w-sm">
                            {{ field('hero_subtitle') }}
                        </p>
                    </div>

                    <!-- Quick Links (2 Columns) -->
                    <div class="md:col-span-4 space-y-2.5">
                        <h3 class="text-sm font-semibold text-white">
                            {{ locale === 'ar' ? 'روابط سريعة' : 'Quick Links' }}
                        </h3>
                        <ul class="grid grid-cols-2 gap-x-4 gap-y-0.5 text-sm text-white/90">
                            <li v-if="landing.show_pricing && plans?.length">
                                <a href="#pricing" class="min-h-[44px] sm:min-h-[36px] inline-flex items-center hover:text-white transition">
                                    {{ locale === 'ar' ? 'الباقات والاشتراكات' : 'Plans & Subscriptions' }}
                                </a>
                            </li>
                            <li v-if="landing.show_about ?? true">
                                <a href="#about" class="min-h-[44px] sm:min-h-[36px] inline-flex items-center hover:text-white transition">
                                    {{ locale === 'ar' ? 'من نحن' : 'About Us' }}
                                </a>
                            </li>
                            <li>
                                <Link href="/students" class="min-h-[44px] sm:min-h-[36px] inline-flex items-center hover:text-white transition">
                                    {{ locale === 'ar' ? 'قسم الطلاب' : 'Students' }}
                                </Link>
                            </li>
                            <li>
                                <Link href="/store" class="min-h-[44px] sm:min-h-[36px] inline-flex items-center hover:text-white transition">
                                    {{ locale === 'ar' ? 'المتجر' : 'Store' }}
                                </Link>
                            </li>
                            <li v-if="landing.show_faq && landing.faqs?.length">
                                <a href="#faq" class="min-h-[44px] sm:min-h-[36px] inline-flex items-center hover:text-white transition">
                                    {{ locale === 'ar' ? 'الأسئلة الشائعة' : 'FAQ' }}
                                </a>
                            </li>
                            <li v-if="landing.show_contact ?? true">
                                <a href="#contact" class="min-h-[44px] sm:min-h-[36px] inline-flex items-center hover:text-white transition">
                                    {{ locale === 'ar' ? 'تواصل معنا' : 'Contact Us' }}
                                </a>
                            </li>
                            <li>
                                <Link href="/login" class="min-h-[44px] sm:min-h-[36px] inline-flex items-center hover:text-white transition">
                                    {{ t('nav.login') }}
                                </Link>
                            </li>
                            <li>
                                <Link href="/register" class="min-h-[44px] sm:min-h-[36px] inline-flex items-center hover:text-white transition">
                                    {{ t('nav.register') }}
                                </Link>
                            </li>
                        </ul>
                    </div>

                    <!-- Contact & Support -->
                    <div class="md:col-span-4 space-y-3">
                        <h3 class="text-sm font-semibold text-white">
                            {{ locale === 'ar' ? 'التواصل والدعم' : 'Contact & Support' }}
                        </h3>
                        <p class="text-sm text-white/80 leading-relaxed">
                            {{
                                locale === 'ar'
                                    ? 'للاستفسارات أو الدعم الفني أو تفعيل الاشتراكات، يسعدنا تواصلك معنا عبر البريد الإلكتروني.'
                                    : 'For inquiries, technical support, or subscription assistance, reach out via email.'
                            }}
                        </p>

                        <a
                            v-if="landing.contact_email"
                            :href="`mailto:${landing.contact_email}`"
                            class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2.5 rounded-[5px] border border-white/20 bg-white/5 text-sm text-white hover:bg-white/10 transition"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 text-[#E39A4E] shrink-0">
                                <rect width="20" height="16" x="2" y="4" rx="2" />
                                <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                            </svg>
                            <span class="font-mono text-xs">{{ landing.contact_email }}</span>
                        </a>

                        <!-- Social Media Icons (Under Email) -->
                        <div v-if="socialLinks.length" class="flex flex-wrap items-center gap-2 pt-1">
                            <a
                                v-for="soc in socialLinks"
                                :key="soc.key"
                                :href="soc.url"
                                target="_blank"
                                rel="noopener noreferrer"
                                :aria-label="soc.label"
                                :title="soc.label"
                                class="w-10 h-10 rounded-full border border-white/15 bg-white/5 hover:bg-[#A65E18] hover:border-[#E39A4E]/50 text-white/80 hover:text-white inline-flex items-center justify-center transition"
                            >
                                <!-- WhatsApp -->
                                <svg v-if="soc.key === 'whatsapp'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-[18px] h-[18px]">
                                    <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z" />
                                </svg>
                                <!-- Twitter / X -->
                                <svg v-else-if="soc.key === 'twitter'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-[17px] h-[17px]">
                                    <path d="M22.46 6c-.77.35-1.6.58-2.46.69a4.3 4.3 0 0 0 1.88-2.38 8.59 8.59 0 0 1-2.72 1.04 4.28 4.28 0 0 0-7.29 3.9A12.14 12.14 0 0 1 3.15 4.9a4.28 4.28 0 0 0 1.32 5.71 4.24 4.24 0 0 1-1.94-.54v.05a4.28 4.28 0 0 0 3.43 4.2 4.3 4.3 0 0 1-1.93.07 4.28 4.28 0 0 0 4 2.97A8.58 8.58 0 0 1 2 19.54a12.1 12.1 0 0 0 6.56 1.92c7.88 0 12.2-6.53 12.2-12.2 0-.19 0-.37-.01-.56A8.72 8.72 0 0 0 22.46 6z" />
                                </svg>
                                <!-- Instagram -->
                                <svg v-else-if="soc.key === 'instagram'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-[18px] h-[18px]">
                                    <rect width="20" height="20" x="2" y="2" rx="5" ry="5" />
                                    <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z" />
                                    <line x1="17.5" x2="17.51" y1="6.5" y2="6.5" />
                                </svg>
                                <!-- YouTube -->
                                <svg v-else-if="soc.key === 'youtube'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-[19px] h-[19px]">
                                    <path d="M2.5 17a24.12 24.12 0 0 1 0-10 2 2 0 0 1 1.4-1.4 49.56 49.56 0 0 1 16.2 0A2 2 0 0 1 21.5 7a24.12 24.12 0 0 1 0 10 2 2 0 0 1-1.4 1.4 49.55 49.55 0 0 1-16.2 0A2 2 0 0 1 2.5 17" />
                                    <path d="m10 15 5-3-5-3z" />
                                </svg>
                                <!-- Telegram -->
                                <svg v-else-if="soc.key === 'telegram'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-[18px] h-[18px]">
                                    <path d="m22 2-7 20-4-9-9-4Z" />
                                    <path d="M22 2 11 13" />
                                </svg>
                                <!-- TikTok -->
                                <svg v-else-if="soc.key === 'tiktok'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-[18px] h-[18px]">
                                    <path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5" />
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Bottom Copyright Bar -->
                <div class="pt-6 border-t border-white/10 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-white/55">
                    <p>© {{ new Date().getFullYear() }} {{ field('footer_text') }}</p>
                    <div class="flex items-center gap-4">
                        <Link v-if="$page.props.auth?.user" href="/dashboard" class="hover:text-white transition">
                            {{ t('nav.dashboard') }}
                        </Link>
                    </div>
                </div>
            </div>
        </footer>

        <a v-if="whatsappHref" :href="whatsappHref" target="_blank" rel="noopener noreferrer" aria-label="راسلنا على واتساب" class="fixed z-20 end-4 sm:end-6 bottom-[calc(1rem+env(safe-area-inset-bottom))] sm:bottom-6 w-13 h-13 rounded-full bg-[#2F7D5B] text-white shadow-lg inline-flex items-center justify-center transition hover:scale-105">
            <MessageCircle class="w-6 h-6" :stroke-width="1.75" aria-hidden="true" />
        </a>
    </div>
</template>
