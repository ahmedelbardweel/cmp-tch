<script setup>
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowDown,
    ChevronLeft,
    ChevronRight,
    Megaphone,
} from 'lucide-vue-next';
import { useLocale } from '../composables/useLocale';
import SiteHeader from '../Components/UI/SiteHeader.vue';
import AppButton from '../Components/UI/AppButton.vue';
import ContactSection from '../Components/Landing/ContactSection.vue';

const props = defineProps({
    landing: Object,
    plans: Array,
    reviews: { type: Array, default: () => [] },
    news: { type: Array, default: () => [] },
    reviewsSummary: { type: Object, default: () => ({ count: 0, average: 0 }) },
    stats: Object,
});

const { locale, t } = useLocale();
const openFaq = ref(0);

const scrollToPricing = () => {
    const el = document.getElementById('pricing');
    if (el) {
        el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
};

const formatNewsDate = (value) => {
    if (!value) return '';
    try {
        return new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-SA' : 'en-US', {
            dateStyle: 'medium',
        }).format(new Date(value));
    } catch {
        return value;
    }
};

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
const isScrolled = ref(false);
const videoReady = ref(false);

const field = (base) => {
    const key = `${base}_${locale.value === 'en' ? 'en' : 'ar'}`;
    return props.landing?.[key] || props.landing?.[`${base}_ar`] || '';
};

const fullHeroTitle = computed(() => field('hero_title'));

const visibleSections = computed(() => {
    const order = [];
    if (props.landing?.show_pricing && props.plans?.length) order.push('pricing');
    if (props.landing?.show_about ?? true) order.push('about');
    if ((props.landing?.show_reviews ?? true) && props.reviews?.length) order.push('reviews');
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

const activeNewsIndex = ref(0);
let newsTimer = null;

const activeNews = computed(() => {
    if (!props.news?.length) return null;
    return props.news[activeNewsIndex.value % props.news.length];
});

const nextNews = () => {
    if (!props.news?.length) return;
    activeNewsIndex.value = (activeNewsIndex.value + 1) % props.news.length;
};

const prevNews = () => {
    if (!props.news?.length) return;
    activeNewsIndex.value = (activeNewsIndex.value - 1 + props.news.length) % props.news.length;
};

const handleScroll = () => {
    isScrolled.value = window.scrollY > 40;
};

onMounted(() => {
    handleScroll();
    window.addEventListener('scroll', handleScroll, { passive: true });

    if (props.news?.length > 1) {
        newsTimer = setInterval(nextNews, 6000);
    }

    // Load background video on desktop after paint; phones, data-saver and reduced-motion visitors keep the still image
    const saveData = navigator.connection?.saveData;
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (window.innerWidth >= 768 && !saveData && !reducedMotion) {
        setTimeout(() => {
            videoReady.value = true;
        }, 1200);
    }
});

onUnmounted(() => {
    window.removeEventListener('scroll', handleScroll);
    if (newsTimer) clearInterval(newsTimer);
});
</script>

<template>
    <Head :title="t('brand.name')" />

    <div class="min-h-screen bg-canvas flex flex-col">
        <!-- Top News Bar + Navbar -->
        <div class="fixed top-0 inset-x-0 z-30">
            <!-- Compact Site News Announcement Bar -->
            <div
                v-if="activeNews"
                class="bg-[#141919] text-white border-b border-white/10"
            >
                <div class="max-w-6xl mx-auto px-3 sm:px-6 min-h-[38px] py-1 flex items-center justify-between gap-2 text-xs">
                    <div class="flex items-center gap-2 min-w-0 flex-1">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-[4px] bg-[#A65E18] text-white text-[11px] font-semibold shrink-0">
                            <Megaphone class="w-3 h-3 shrink-0" :stroke-width="2" />
                            <span>{{ locale === 'ar' ? 'أخبار الموقع' : 'News' }}</span>
                        </span>
                        <Link
                            :href="`/news/${activeNews.slug}`"
                            class="truncate max-sm:py-2 text-white/95 hover:text-[#E39A4E] transition font-medium"
                        >
                            {{ locale === 'ar' ? activeNews.title_ar : (activeNews.title_en || activeNews.title_ar) }}
                        </Link>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <template v-if="news.length > 1">
                            <button
                                type="button"
                                @click="prevNews"
                                :aria-label="locale === 'ar' ? 'الخبر السابق' : 'Previous news'"
                                class="w-9 h-9 sm:w-6 sm:h-6 inline-flex items-center justify-center rounded-[4px] bg-white/10 hover:bg-white/20 text-white transition cursor-pointer"
                            >
                                <ChevronRight v-if="locale === 'ar'" class="w-3.5 h-3.5" :stroke-width="2" />
                                <ChevronLeft v-else class="w-3.5 h-3.5" :stroke-width="2" />
                            </button>
                            <button
                                type="button"
                                @click="nextNews"
                                :aria-label="locale === 'ar' ? 'الخبر التالي' : 'Next news'"
                                class="w-9 h-9 sm:w-6 sm:h-6 inline-flex items-center justify-center rounded-[4px] bg-white/10 hover:bg-white/20 text-white transition cursor-pointer"
                            >
                                <ChevronLeft v-if="locale === 'ar'" class="w-3.5 h-3.5" :stroke-width="2" />
                                <ChevronRight v-else class="w-3.5 h-3.5" :stroke-width="2" />
                            </button>
                        </template>
                        <Link
                            href="/news"
                            class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-[4px] border border-white/15 text-[11px] text-white/85 hover:text-white hover:bg-white/10 transition whitespace-nowrap"
                        >
                            {{ locale === 'ar' ? 'كل الأخبار' : 'All news' }}
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Navbar (Transparent over Hero, Solid Surface on Scroll) -->
            <SiteHeader :overlay="!isScrolled" />
        </div>

        <main class="flex-1">
            <!-- 1. Hero Section (Full 100dvh for Mobile Chrome/Safari + Bottom Stats Cards) -->
            <section :class="['relative min-h-[100dvh] flex flex-col justify-between overflow-hidden bg-primary-dark', activeNews ? 'pt-26' : 'pt-16']">
                <!-- Still image shown immediately, and instead of the video on phones -->
                <img
                    v-if="landing.hero_video_url"
                    src="/images/hero-poster.webp"
                    srcset="/images/hero-poster-768.webp 768w, /images/hero-poster.webp 1600w"
                    sizes="100vw"
                    width="1600"
                    height="900"
                    alt=""
                    fetchpriority="high"
                    class="absolute inset-0 w-full h-full object-cover"
                />

                <!-- Background Video (Deferred after initial paint for fast LCP) -->
                <video
                    v-if="landing.hero_video_url && videoReady"
                    :src="landing.hero_video_url"
                    autoplay
                    muted
                    loop
                    playsinline
                    preload="none"
                    aria-hidden="true"
                    class="absolute inset-0 w-full h-full object-cover"
                />

                <!-- Calm Brand Slate Overlay for Crisp Legibility -->
                <div class="absolute inset-0 bg-gradient-to-b from-[#242E2E]/70 via-[#242E2E]/60 to-[#141919]/90" />

                <!-- Centered Title & Subtitle -->
                <div class="relative z-10 flex-1 flex flex-col items-center justify-center max-w-6xl mx-auto px-4 sm:px-6 pt-8 pb-6 sm:pt-14 sm:pb-10 text-center space-y-4 sm:space-y-5">
                    <h1 class="text-[22px] sm:text-3xl md:text-4xl lg:text-[42px] font-bold text-white tracking-tight leading-snug md:whitespace-nowrap">
                        {{ fullHeroTitle }}
                    </h1>

                    <p class="text-[15px] sm:text-lg text-white/92 max-w-2xl mx-auto leading-relaxed">
                        {{ field('hero_subtitle') }}
                    </p>

                    <div
                        v-if="(landing.show_pricing && plans?.length) || !$page.props.auth?.user"
                        class="pt-1 sm:pt-2 w-full sm:w-auto flex flex-wrap items-center justify-center gap-3"
                    >
                        <a
                            v-if="landing.show_pricing && plans?.length"
                            href="#pricing"
                            @click.prevent="scrollToPricing"
                            class="max-sm:flex-1 inline-flex items-center justify-center gap-2 min-h-[44px] px-7 rounded-[5px] bg-[#A65E18] hover:bg-[#8F5013] text-white text-sm sm:text-base font-medium border border-[#E39A4E]/40 shadow-sm transition-colors"
                        >
                            <span>{{ locale === 'ar' ? 'الاشتراكات' : 'Subscriptions' }}</span>
                            <ArrowDown class="w-4 h-4 shrink-0" :stroke-width="2" />
                        </a>

                        <template v-if="!$page.props.auth?.user">
                            <a
                                v-if="landing.login_url && landing.login_url.startsWith('http')"
                                :href="landing.login_url"
                                class="max-sm:flex-1 inline-flex items-center justify-center min-h-[44px] px-7 rounded-[5px] bg-[#1B2222]/85 hover:bg-[#242E2E] text-white text-sm sm:text-base font-medium border border-white/25 shadow-sm transition-colors"
                            >
                                {{ t('nav.login') }}
                            </a>
                            <Link
                                v-else
                                :href="landing.login_url || '/login'"
                                class="max-sm:flex-1 inline-flex items-center justify-center min-h-[44px] px-7 rounded-[5px] bg-[#1B2222]/85 hover:bg-[#242E2E] text-white text-sm sm:text-base font-medium border border-white/25 shadow-sm transition-colors"
                            >
                                {{ t('nav.login') }}
                            </Link>
                            <div class="w-full flex justify-center">
                                <Link href="/students" class="max-sm:w-full inline-flex items-center justify-center min-h-[44px] px-7 rounded-[5px] bg-[#1B2222]/85 hover:bg-[#242E2E] text-white text-sm sm:text-base font-medium border border-white/25 shadow-sm transition-colors">
                                    {{ locale === 'ar' ? 'ملفات الطلاب' : 'Student files' }}
                                </Link>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Bottom Numbers / Stats Cards Inside Hero (Instant Render, No Scroll Animation) -->
                <div v-if="stats" class="relative z-10 w-full max-w-6xl mx-auto px-3 sm:px-6 pb-[calc(1.25rem+env(safe-area-inset-bottom))] sm:pb-10">
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
                        <div class="bg-[#1B2222]/80 backdrop-blur-sm border border-white/15 rounded-[5px] px-3 py-3.5 sm:px-5 sm:py-4 text-center space-y-1">
                            <p class="text-2xl sm:text-3xl font-bold text-white tabular-nums">{{ stats.users || 0 }}+</p>
                            <p class="text-xs sm:text-sm font-medium text-white/95 leading-snug">
                                {{ locale === 'ar' ? 'المعلمون والمستخدمون' : 'Teachers & Users' }}
                            </p>
                        </div>

                        <div class="bg-[#1B2222]/80 backdrop-blur-sm border border-white/15 rounded-[5px] px-3 py-3.5 sm:px-5 sm:py-4 text-center space-y-1">
                            <p class="text-2xl sm:text-3xl font-bold text-[#E39A4E] tabular-nums">{{ stats.plans || 0 }}</p>
                            <p class="text-xs sm:text-sm font-medium text-white/95 leading-snug">
                                {{ locale === 'ar' ? 'باقات الاشتراك المتاحة' : 'Subscription Plans' }}
                            </p>
                        </div>

                        <div class="bg-[#1B2222]/80 backdrop-blur-sm border border-white/15 rounded-[5px] px-3 py-3.5 sm:px-5 sm:py-4 text-center space-y-1">
                            <p class="text-2xl sm:text-3xl font-bold text-white tabular-nums">{{ stats.subscriptions || 0 }}+</p>
                            <p class="text-xs sm:text-sm font-medium text-white/95 leading-snug">
                                {{ locale === 'ar' ? 'الاشتراكات النشطة' : 'Active Subscriptions' }}
                            </p>
                        </div>

                        <div class="bg-[#1B2222]/80 backdrop-blur-sm border border-white/15 rounded-[5px] px-3 py-3.5 sm:px-5 sm:py-4 text-center space-y-1">
                            <p class="text-2xl sm:text-3xl font-bold text-[#E39A4E] tabular-nums">{{ stats.devices || 0 }}+</p>
                            <p class="text-xs sm:text-sm font-medium text-white/95 leading-snug">
                                {{ locale === 'ar' ? 'الأجهزة المعتمدة' : 'Approved Devices' }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 2. Pricing & Subscriptions Section -->
            <section v-if="landing.show_pricing && plans?.length" id="pricing" :class="['scroll-mt-10 py-16 sm:py-20', sectionBgClass('pricing')]">
                <div class="max-w-6xl mx-auto px-4 sm:px-6 space-y-10">
                    <div class="text-center max-w-2xl mx-auto space-y-2">
                        <h2 class="text-2xl sm:text-3xl font-bold text-primary-dark">{{ field('pricing_title') }}</h2>
                        <p class="text-sm sm:text-base text-ink-secondary">{{ field('pricing_subtitle') }}</p>
                    </div>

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
                                            <span class="text-3xl font-bold text-accent tabular-nums">{{ Number(couponResults[plan.id].final_price).toFixed(2) }}</span>
                                            <span class="text-sm font-medium text-ink-secondary">{{ plan.currency }}</span>
                                            <span class="text-sm text-ink-muted line-through tabular-nums">{{ plan.price }}</span>
                                        </div>
                                        <span class="inline-block text-xs font-medium text-success bg-success-soft px-2 py-0.5 rounded-[5px]">
                                            {{ locale === 'ar'
                                                ? `وفّرت ${Number(couponResults[plan.id].discount_amount).toFixed(2)} ${plan.currency}`
                                                : `You save ${Number(couponResults[plan.id].discount_amount).toFixed(2)} ${plan.currency}` }}
                                        </span>
                                    </template>
                                    <template v-else>
                                        <div class="flex items-baseline gap-1.5">
                                            <span class="text-3xl font-bold text-primary-dark tabular-nums">{{ plan.price }}</span>
                                            <span class="text-sm font-medium text-ink-secondary">{{ plan.currency }}</span>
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
                                        <AppButton
                                            type="button"
                                            size="sm"
                                            variant="secondary"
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
                                    <AppButton variant="primary" class="w-full">
                                        {{ locale === 'ar' ? 'اشترك الآن' : 'Subscribe Now' }}
                                    </AppButton>
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 2.2 About Us Section -->
            <section v-if="landing.show_about ?? true" id="about" :class="['scroll-mt-10 py-16 sm:py-20', sectionBgClass('about')]">
                <div class="max-w-6xl mx-auto px-4 sm:px-6 space-y-10">
                    <!-- Centered Header (Consistent with all other sections) -->
                    <div class="text-center max-w-3xl mx-auto space-y-3">
                        <h2 class="text-2xl sm:text-3xl font-bold text-primary-dark">
                            {{ field('about_badge') || (locale === 'ar' ? 'من نحن' : 'About Us') }}
                        </h2>

                        <p v-if="field('about_title')" class="text-base sm:text-lg font-semibold text-ink">
                            {{ field('about_title') }}
                        </p>

                        <p v-if="field('about_body')" class="text-sm sm:text-base text-ink-secondary leading-relaxed">
                            {{ field('about_body') }}
                        </p>
                    </div>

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
                            class="min-h-[42px] px-6 inline-flex items-center justify-center rounded-[5px] bg-[#A65E18] hover:bg-[#8F5013] text-white text-sm font-medium transition"
                        >
                            {{ locale === 'ar' ? 'تواصل معنا' : 'Contact Us' }}
                        </a>
                    </div>
                </div>
            </section>

            <!-- 2.5 Teacher Reviews Section -->
            <section
                v-if="(landing.show_reviews ?? true) && reviews?.length"
                id="reviews"
                :class="['scroll-mt-10 py-16 sm:py-20', sectionBgClass('reviews')]"
            >
                <div class="max-w-6xl mx-auto px-4 sm:px-6 space-y-10">
                    <div class="text-center max-w-2xl mx-auto space-y-2.5">
                        <h2 class="text-2xl sm:text-3xl font-bold text-primary-dark">
                            {{ locale === 'ar' ? 'آراء المعلمين' : 'What Teachers Say' }}
                        </h2>
                        <p class="text-sm sm:text-base text-ink-secondary">
                            {{ locale === 'ar' ? 'تجارب حقيقية لمعلمين يعتمدون على منصة معلم الحاسب في تحضير وإدارة دروسهم.' : 'Real feedback from educators using cmp-tch daily.' }}
                        </p>
                    </div>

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

            <!-- 3. FAQ Section -->
            <section v-if="landing.show_faq && landing.faqs?.length" id="faq" :class="['scroll-mt-10 py-16 sm:py-20', sectionBgClass('faq')]">
                <div class="max-w-3xl mx-auto px-4 sm:px-6 space-y-8">
                    <h2 class="text-2xl sm:text-3xl font-bold text-primary-dark text-center">
                        {{ field('faq_title') }}
                    </h2>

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
                            <div v-if="openFaq === idx" class="px-4 sm:px-5 pb-4 text-sm text-ink-secondary leading-relaxed border-t border-border-subtle pt-3.5">
                                {{ locale === 'ar' ? faq.a_ar : faq.a_en }}
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 4. Contact Us Section -->
            <section v-if="landing.show_contact ?? true" id="contact" :class="['scroll-mt-10 py-16 sm:py-20', sectionBgClass('contact')]">
                <ContactSection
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
            <div class="max-w-6xl mx-auto px-4 sm:px-6 pt-12 pb-8 space-y-10">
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
                            <li>
                                <Link href="/news" class="min-h-[44px] sm:min-h-[36px] inline-flex items-center hover:text-white transition">
                                    {{ locale === 'ar' ? 'أخبار الموقع' : 'Site News' }}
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
    </div>
</template>
