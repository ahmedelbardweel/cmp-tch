<script setup>
import { computed, onMounted, onUnmounted, reactive, ref, watch } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowDown, ArrowLeft, ArrowRight, Calendar, Pin } from 'lucide-vue-next';
import { useLocale } from '../composables/useLocale';
import ThemeLocaleControls from '../Components/UI/ThemeLocaleControls.vue';
import AppButton from '../Components/UI/AppButton.vue';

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
const typedTitle = ref('');
const isTyping = ref(true);
let typingTimer = null;

const startTyping = (text) => {
    if (typingTimer) clearTimeout(typingTimer);
    typedTitle.value = '';
    isTyping.value = true;
    let index = 0;

    const tick = () => {
        if (index <= text.length) {
            typedTitle.value = text.slice(0, index);
            index += 1;
            typingTimer = setTimeout(tick, 22);
        } else {
            isTyping.value = false;
        }
    };

    tick();
};

watch(fullHeroTitle, (val) => startTyping(val || ''), { immediate: false });

const handleScroll = () => {
    isScrolled.value = window.scrollY > 40;
};

const animatedStats = reactive({
    users: 0,
    plans: 0,
    subscriptions: 0,
    devices: 0,
});

const cardsVisible = ref(true);

const animateCount = (key, target, delay = 0, duration = 550) => {
    const end = Number(target) || 0;
    if (end <= 0) {
        animatedStats[key] = 0;
        return;
    }

    setTimeout(() => {
        const startTime = performance.now();
        const step = (now) => {
            const progress = Math.min((now - startTime) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 2);
            animatedStats[key] = Math.floor(eased * end);
            if (progress < 1) {
                requestAnimationFrame(step);
            } else {
                animatedStats[key] = end;
            }
        };
        requestAnimationFrame(step);
    }, delay);
};

onMounted(() => {
    handleScroll();
    window.addEventListener('scroll', handleScroll, { passive: true });
    startTyping(fullHeroTitle.value || '');

    requestAnimationFrame(() => {
        cardsVisible.value = true;
    });

    // Load background video cleanly without blocking mobile Speed Index
    const enableVideo = () => {
        videoReady.value = true;
    };
    if (typeof window !== 'undefined') {
        if (window.innerWidth >= 768) {
            setTimeout(enableVideo, 1500);
        } else {
            window.addEventListener('touchstart', enableVideo, { once: true, passive: true });
            window.addEventListener('scroll', enableVideo, { once: true, passive: true });
        }
    }

    if (props.stats) {
        animateCount('users', props.stats.users, 150, 900);
        animateCount('plans', props.stats.plans, 300, 900);
        animateCount('subscriptions', props.stats.subscriptions, 450, 900);
        animateCount('devices', props.stats.devices, 600, 900);
    }
});

onUnmounted(() => {
    window.removeEventListener('scroll', handleScroll);
    if (typingTimer) clearTimeout(typingTimer);
});
</script>

<template>
    <Head :title="t('brand.name')" />

    <div class="min-h-screen bg-canvas flex flex-col">
        <!-- Navbar (Transparent over Hero, Solid Surface on Scroll) -->
        <header
            :class="[
                'fixed top-0 inset-x-0 z-30 transition-all duration-300',
                isScrolled
                    ? 'bg-surface/95 backdrop-blur shadow-xs'
                    : 'bg-gradient-to-b from-black/90 via-black/65 to-transparent',
            ]"
        >
            <div class="max-w-6xl mx-auto px-3 sm:px-6 h-16 flex items-center justify-between gap-2 sm:gap-4">
                <Link href="/" class="inline-flex items-center gap-1.5 select-none min-w-0">
                    <img src="/images/logo.png" alt="" width="40" height="40" class="h-8 w-8 sm:h-10 sm:w-10 object-contain shrink-0" />
                    <span
                        :class="[
                            'font-semibold text-sm sm:text-base tracking-tight leading-none pt-1 transition-colors whitespace-nowrap truncate',
                            isScrolled ? 'text-accent' : 'text-[#E39A4E]',
                        ]"
                    >
                        {{ t('brand.name') }}
                    </span>
                </Link>

                <nav
                    :aria-label="locale === 'ar' ? 'التنقل الرئيسي' : 'Main Navigation'"
                    :class="[
                        'hidden md:flex items-center gap-6 text-sm transition-colors',
                        isScrolled ? 'text-ink-secondary' : 'text-white/85',
                    ]"
                >
                    <a
                        v-if="landing.show_pricing && plans?.length"
                        href="#pricing"
                        :class="isScrolled ? 'hover:text-ink transition' : 'hover:text-white transition'"
                    >
                        {{ locale === 'ar' ? 'الباقات والاشتراكات' : 'Plans & Pricing' }}
                    </a>
                    <a
                        v-if="(landing.show_reviews ?? true) && reviews?.length"
                        href="#reviews"
                        :class="isScrolled ? 'hover:text-ink transition' : 'hover:text-white transition'"
                    >
                        {{ locale === 'ar' ? 'آراء المعلمين' : 'Reviews' }}
                    </a>
                    <a
                        v-if="landing.show_faq && landing.faqs?.length"
                        href="#faq"
                        :class="isScrolled ? 'hover:text-ink transition' : 'hover:text-white transition'"
                    >
                        {{ locale === 'ar' ? 'الأسئلة الشائعة' : 'FAQ' }}
                    </a>
                    <a
                        v-if="news?.length"
                        href="#news"
                        :class="isScrolled ? 'hover:text-ink transition' : 'hover:text-white transition'"
                    >
                        {{ locale === 'ar' ? 'أخبار الموقع' : 'News' }}
                    </a>
                    <Link
                        v-else
                        href="/news"
                        :class="isScrolled ? 'hover:text-ink transition' : 'hover:text-white transition'"
                    >
                        {{ locale === 'ar' ? 'أخبار الموقع' : 'News' }}
                    </Link>
                    <a
                        v-if="landing.blog_url"
                        :href="landing.blog_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        :class="isScrolled ? 'hover:text-ink transition' : 'hover:text-white transition'"
                    >
                        {{ locale === 'ar' ? 'المدونة' : 'Blog' }}
                    </a>
                </nav>

                <div class="flex items-center gap-1 sm:gap-1.5 shrink-0">
                    <ThemeLocaleControls :force-dark="!isScrolled" />
                    <Link
                        v-if="$page.props.auth?.user"
                        href="/dashboard"
                        :class="[
                            'h-9 sm:h-8 px-2.5 sm:px-3 inline-flex items-center justify-center text-xs font-medium rounded-[5px] border transition whitespace-nowrap shrink-0',
                            !isScrolled
                                ? 'border-[#2D3838] bg-[#1B2222]/85 text-[#D1D8D8] hover:text-white hover:bg-[#242E2E]'
                                : 'border-border bg-surface text-ink-secondary hover:text-ink hover:bg-surface-subtle',
                        ]"
                    >
                        {{ t('nav.dashboard') }}
                    </Link>
                    <a
                        v-else-if="landing.login_url && landing.login_url.startsWith('http')"
                        :href="landing.login_url"
                        :class="[
                            'h-9 sm:h-8 px-2.5 sm:px-3 inline-flex items-center justify-center text-xs font-medium rounded-[5px] border transition whitespace-nowrap shrink-0',
                            !isScrolled
                                ? 'border-[#2D3838] bg-[#1B2222]/85 text-[#D1D8D8] hover:text-white hover:bg-[#242E2E]'
                                : 'border-border bg-surface text-ink-secondary hover:text-ink hover:bg-surface-subtle',
                        ]"
                    >
                        {{ t('nav.login') }}
                    </a>
                    <Link
                        v-else
                        :href="landing.login_url || '/login'"
                        :class="[
                            'h-9 sm:h-8 px-2.5 sm:px-3 inline-flex items-center justify-center text-xs font-medium rounded-[5px] border transition whitespace-nowrap shrink-0',
                            !isScrolled
                                ? 'border-[#2D3838] bg-[#1B2222]/85 text-[#D1D8D8] hover:text-white hover:bg-[#242E2E]'
                                : 'border-border bg-surface text-ink-secondary hover:text-ink hover:bg-surface-subtle',
                        ]"
                    >
                        {{ t('nav.login') }}
                    </Link>
                </div>
            </div>
        </header>

        <main class="flex-1">
            <!-- 1. Hero Section (Full 100dvh for Mobile Chrome/Safari + Bottom Stats Cards) -->
            <section class="relative min-h-[100dvh] pt-16 flex flex-col justify-between overflow-hidden bg-primary-dark">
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
                    <h1 class="text-[22px] sm:text-3xl md:text-4xl lg:text-[42px] font-bold text-white tracking-tight leading-snug min-h-[1.3em] md:whitespace-nowrap">
                        {{ typedTitle }}
                    </h1>

                    <p class="text-[15px] sm:text-lg text-white/92 max-w-2xl mx-auto leading-relaxed">
                        {{ field('hero_subtitle') }}
                    </p>

                    <div v-if="landing.show_pricing && plans?.length" class="pt-1 sm:pt-2 w-full sm:w-auto flex justify-center">
                        <a
                            href="#pricing"
                            @click.prevent="scrollToPricing"
                            class="inline-flex items-center justify-center gap-2 min-h-[44px] px-7 rounded-[5px] bg-[#A65E18] hover:bg-[#8F5013] text-white text-sm sm:text-base font-medium border border-[#E39A4E]/40 shadow-sm transition-colors"
                        >
                            <span>{{ locale === 'ar' ? 'الاشتراكات' : 'Subscriptions' }}</span>
                            <ArrowDown class="w-4 h-4 shrink-0" :stroke-width="2" />
                        </a>
                    </div>
                </div>

                <!-- Bottom Numbers / Stats Cards Inside Hero -->
                <div v-if="stats" class="relative z-10 w-full max-w-6xl mx-auto px-3 sm:px-6 pb-[calc(1.25rem+env(safe-area-inset-bottom))] sm:pb-10">
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
                        <div
                            :class="[
                                'bg-[#1B2222]/80 backdrop-blur-sm border border-white/15 rounded-[5px] px-3 py-3.5 sm:px-5 sm:py-4 text-center space-y-1 transition-all duration-500 hover:-translate-y-0.5',
                                cardsVisible ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-4',
                            ]"
                            style="transition-delay: 100ms"
                        >
                            <p class="text-2xl sm:text-3xl font-bold text-white tabular-nums">{{ animatedStats.users }}+</p>
                            <p class="text-xs sm:text-sm font-medium text-white/95 leading-snug">
                                {{ locale === 'ar' ? 'المعلمون والمستخدمون' : 'Teachers & Users' }}
                            </p>
                        </div>

                        <div
                            :class="[
                                'bg-[#1B2222]/80 backdrop-blur-sm border border-white/15 rounded-[5px] px-3 py-3.5 sm:px-5 sm:py-4 text-center space-y-1 transition-all duration-500 hover:-translate-y-0.5',
                                cardsVisible ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-4',
                            ]"
                            style="transition-delay: 220ms"
                        >
                            <p class="text-2xl sm:text-3xl font-bold text-[#E39A4E] tabular-nums">{{ animatedStats.plans }}</p>
                            <p class="text-xs sm:text-sm font-medium text-white/95 leading-snug">
                                {{ locale === 'ar' ? 'باقات الاشتراك المتاحة' : 'Subscription Plans' }}
                            </p>
                        </div>

                        <div
                            :class="[
                                'bg-[#1B2222]/80 backdrop-blur-sm border border-white/15 rounded-[5px] px-3 py-3.5 sm:px-5 sm:py-4 text-center space-y-1 transition-all duration-500 hover:-translate-y-0.5',
                                cardsVisible ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-4',
                            ]"
                            style="transition-delay: 340ms"
                        >
                            <p class="text-2xl sm:text-3xl font-bold text-white tabular-nums">{{ animatedStats.subscriptions }}+</p>
                            <p class="text-xs sm:text-sm font-medium text-white/95 leading-snug">
                                {{ locale === 'ar' ? 'الاشتراكات النشطة' : 'Active Subscriptions' }}
                            </p>
                        </div>

                        <div
                            :class="[
                                'bg-[#1B2222]/80 backdrop-blur-sm border border-white/15 rounded-[5px] px-3 py-3.5 sm:px-5 sm:py-4 text-center space-y-1 transition-all duration-500 hover:-translate-y-0.5',
                                cardsVisible ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-4',
                            ]"
                            style="transition-delay: 460ms"
                        >
                            <p class="text-2xl sm:text-3xl font-bold text-[#E39A4E] tabular-nums">{{ animatedStats.devices }}+</p>
                            <p class="text-xs sm:text-sm font-medium text-white/95 leading-snug">
                                {{ locale === 'ar' ? 'الأجهزة المعتمدة' : 'Approved Devices' }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 2. Pricing & Subscriptions Section -->
            <section v-if="landing.show_pricing && plans?.length" id="pricing" class="py-16 sm:py-20">
                <div class="max-w-6xl mx-auto px-4 sm:px-6 space-y-10">
                    <div class="text-center max-w-2xl mx-auto space-y-2">
                        <h2 class="text-2xl sm:text-3xl font-bold text-primary-dark">{{ field('pricing_title') }}</h2>
                        <p class="text-sm sm:text-base text-ink-secondary">{{ field('pricing_subtitle') }}</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        <div
                            v-for="plan in plans"
                            :key="plan.id"
                            class="bg-surface border border-border rounded-[5px] p-5 sm:p-6 flex flex-col justify-between space-y-5"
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
                                            :placeholder="locale === 'ar' ? 'كود خصم (اختياري)' : 'Coupon code (optional)'"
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

            <!-- 2.5 Teacher Reviews Section -->
            <section
                v-if="(landing.show_reviews ?? true) && reviews?.length"
                id="reviews"
                class="py-16 sm:py-20 bg-surface border-t border-border"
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

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        <div
                            v-for="rev in reviews"
                            :key="rev.id"
                            class="bg-canvas border border-border rounded-[5px] p-6 flex flex-col justify-between gap-5"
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

            <!-- 2.8 Site News Section -->
            <section
                v-if="news?.length"
                id="news"
                class="py-16 sm:py-20 bg-canvas border-t border-border"
            >
                <div class="max-w-6xl mx-auto px-4 sm:px-6 space-y-10">
                    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                        <div class="space-y-2 max-w-2xl">
                            <h2 class="text-2xl sm:text-3xl font-bold text-primary-dark">
                                {{ locale === 'ar' ? 'أخبار الموقع' : 'Latest News & Updates' }}
                            </h2>
                            <p class="text-sm sm:text-base text-ink-secondary">
                                {{
                                    locale === 'ar'
                                        ? 'أحدث الإعلانات والتحديثات الرسمية وإضافات المناهج على المنصة.'
                                        : 'Latest official announcements, updates, and curriculum releases on the platform.'
                                }}
                            </p>
                        </div>

                        <Link
                            href="/news"
                            class="inline-flex items-center gap-1.5 text-sm font-medium text-accent hover:text-accent-hover transition shrink-0"
                        >
                            <span>{{ locale === 'ar' ? 'عرض جميع الأخبار' : 'View all news' }}</span>
                            <ArrowLeft v-if="locale === 'ar'" class="w-4 h-4" :stroke-width="1.75" />
                            <ArrowRight v-else class="w-4 h-4" :stroke-width="1.75" />
                        </Link>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        <Link
                            v-for="post in news"
                            :key="post.id"
                            :href="`/news/${post.slug}`"
                            class="group bg-surface border border-border rounded-[5px] overflow-hidden flex flex-col justify-between hover:border-border-strong transition"
                        >
                            <div>
                                <div v-if="post.image_url" class="aspect-[16/9] w-full overflow-hidden bg-surface-subtle border-b border-border">
                                    <img
                                        :src="post.image_url"
                                        :alt="locale === 'ar' ? post.title_ar : (post.title_en || post.title_ar)"
                                        loading="lazy"
                                        class="w-full h-full object-cover group-hover:scale-[1.02] transition-transform duration-300"
                                    />
                                </div>

                                <div class="p-5 space-y-2.5">
                                    <div class="flex flex-wrap items-center gap-2 text-xs text-ink-muted">
                                        <span
                                            v-if="post.is_pinned"
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-[5px] bg-accent-soft text-accent font-medium"
                                        >
                                            <Pin class="w-3 h-3" :stroke-width="1.75" />
                                            {{ locale === 'ar' ? 'مثبّت' : 'Pinned' }}
                                        </span>
                                        <span v-if="post.published_at" class="inline-flex items-center gap-1">
                                            <Calendar class="w-3.5 h-3.5" :stroke-width="1.75" />
                                            {{ formatNewsDate(post.published_at) }}
                                        </span>
                                    </div>

                                    <h3 class="font-semibold text-base text-ink group-hover:text-accent transition line-clamp-2">
                                        {{ locale === 'ar' ? post.title_ar : (post.title_en || post.title_ar) }}
                                    </h3>

                                    <p
                                        v-if="locale === 'ar' ? post.excerpt_ar : (post.excerpt_en || post.excerpt_ar)"
                                        class="text-sm text-ink-secondary leading-relaxed line-clamp-3"
                                    >
                                        {{ locale === 'ar' ? post.excerpt_ar : (post.excerpt_en || post.excerpt_ar) }}
                                    </p>
                                </div>
                            </div>

                            <div class="px-5 pb-4 pt-3 border-t border-border-subtle flex items-center justify-between text-xs font-medium text-accent">
                                <span>{{ locale === 'ar' ? 'اقرأ التفاصيل' : 'Read more' }}</span>
                                <ArrowLeft v-if="locale === 'ar'" class="w-3.5 h-3.5 group-hover:-translate-x-0.5 transition-transform" :stroke-width="1.75" />
                                <ArrowRight v-else class="w-3.5 h-3.5 group-hover:translate-x-0.5 transition-transform" :stroke-width="1.75" />
                            </div>
                        </Link>
                    </div>
                </div>
            </section>

            <!-- 3. FAQ Section -->
            <section v-if="landing.show_faq && landing.faqs?.length" id="faq" class="py-16 sm:py-20 bg-surface border-t border-border">
                <div class="max-w-3xl mx-auto px-4 sm:px-6 space-y-8">
                    <h2 class="text-2xl sm:text-3xl font-bold text-primary-dark text-center">
                        {{ field('faq_title') }}
                    </h2>

                    <div class="space-y-2.5">
                        <div
                            v-for="(faq, idx) in landing.faqs"
                            :key="idx"
                            class="bg-canvas border border-border rounded-[5px] overflow-hidden"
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
        </main>

        <!-- Professional Footer (Distinct Deep Brand Slate) -->
        <footer class="bg-[#1F2929] dark:bg-[#0F1313] text-white border-t border-white/10">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 pt-12 pb-8 space-y-10">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-8">
                    <!-- Brand & Summary -->
                    <div class="md:col-span-5 space-y-4">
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

                    <!-- Quick Links -->
                    <div class="md:col-span-3 space-y-2">
                        <h3 class="text-sm font-semibold text-white">
                            {{ locale === 'ar' ? 'روابط سريعة' : 'Quick Links' }}
                        </h3>
                        <ul class="space-y-0.5 text-sm text-white/90">
                            <li v-if="landing.show_pricing && plans?.length">
                                <a href="#pricing" class="min-h-[44px] sm:min-h-[36px] inline-flex items-center hover:text-white transition">
                                    {{ locale === 'ar' ? 'الباقات والاشتراكات' : 'Plans & Subscriptions' }}
                                </a>
                            </li>
                            <li v-if="news?.length">
                                <a href="#news" class="min-h-[44px] sm:min-h-[36px] inline-flex items-center hover:text-white transition">
                                    {{ locale === 'ar' ? 'أخبار الموقع' : 'Site News' }}
                                </a>
                            </li>
                            <li v-if="landing.show_faq && landing.faqs?.length">
                                <a href="#faq" class="min-h-[44px] sm:min-h-[36px] inline-flex items-center hover:text-white transition">
                                    {{ locale === 'ar' ? 'الأسئلة الشائعة' : 'FAQ' }}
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
