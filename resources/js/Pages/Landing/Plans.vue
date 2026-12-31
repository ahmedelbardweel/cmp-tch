<script setup>
import { computed, reactive } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppNumber from '../../Components/UI/AppNumber.vue';
import SectionHead from '../../Components/Landing/SectionHead.vue';

const props = defineProps({
    landing: { type: Object, required: true },
    plans: { type: Array, default: () => [] },
});

const page = usePage();
const { locale, t } = useNames();

// Per-card Coupon State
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

const title = computed(() => t(props.landing.pricing_title_ar, props.landing.pricing_title_en || props.landing.pricing_title_ar));
const text = computed(() => t(props.landing.pricing_subtitle_ar, props.landing.pricing_subtitle_en || props.landing.pricing_subtitle_ar));
</script>

<template>
    <Head :title="t('الباقات', 'Plans')" />

    <PublicLayout :landing="landing">
        <section class="home-wrap py-10 sm:py-[60px] space-y-6 sm:space-y-8">
            <SectionHead :label="t('الباقات', 'Plans')" :title="title" :text="text" />
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                <div
                    v-for="plan in plans"
                    :key="plan.id"
                    :class="['bg-surface', 'border border-border rounded-card p-5 sm:p-6 flex flex-col justify-between space-y-5']"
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
                                <span class="inline-block text-xs font-medium text-success bg-success-soft px-2 py-0.5 rounded-full">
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
                                <span class="px-2.5 py-1 rounded-ctl bg-surface-subtle border border-border-subtle">
                                    {{ locale === 'ar' ? `المدة: ${plan.duration_days} يوماً` : `Duration: ${plan.duration_days} days` }}
                                </span>
                                <span class="px-2.5 py-1 rounded-ctl bg-surface-subtle border border-border-subtle">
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
                            <div class="flex items-stretch gap-1.5 min-w-0">
                                <input
                                    v-model="couponCodes[plan.id]"
                                    type="text"
                                    :aria-label="locale === 'ar' ? 'كود الخصم' : 'Coupon code'"
                                    :placeholder="locale === 'ar' ? 'كود خصم مثل SAVE25' : 'Coupon, e.g. SAVE25'"
                                    class="field flex-1 min-w-0"
                                    @keyup.enter.prevent="applyPlanCoupon(plan)"
                                />
                                <AppButton action="save"
                                    type="button"
                                    size="sm"
                                    class="shrink-0"
                                    :loading="couponLoading[plan.id]"
                                    @click="applyPlanCoupon(plan)"
                                >
                                    {{ locale === 'ar' ? 'تطبيق' : 'Apply' }}
                                </AppButton>
                                <button
                                    v-if="couponResults[plan.id]"
                                    type="button"
                                    @click="clearPlanCoupon(plan.id)"
                                    class="h-9 px-2 rounded-full border border-border text-xs text-ink-muted hover:text-ink cursor-pointer shrink-0"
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

                        <Link :href="subscribeHref(plan.id, Boolean(page.props.auth?.user))" class="block">
                            <AppButton action="subscribe" class="w-full">
                                {{ locale === 'ar' ? 'اشترك الآن' : 'Subscribe Now' }}
                            </AppButton>
                        </Link>
                    </div>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
