<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import { planSells } from '../../utils/plans';

// The prices as one list. The plans in full, with their coupons, are on their own page.
const props = defineProps({
    title: { type: String, default: '' },
    text: { type: String, default: '' },
    plans: { type: Array, default: () => [] },
});

const { locale, t, nameOf } = useNames();
const page = usePage();
const subscribe = computed(() => (page.props.auth?.user ? '/subscriptions' : '/register'));

// «مادة واحدة: شهر» and «مادة واحدة: سنة كاملة» come under one name
const groups = computed(() => {
    const list = [];
    props.plans.forEach((plan) => {
        const [, head, rest] = nameOf(plan).match(/^([^:：]+)[:：]\s*(.+)$/) || [null, nameOf(plan), ''];
        const sells = planSells(plan, locale.value === 'ar');
        const key = `${head.trim()}|${sells}`;
        let group = list.find((g) => g.key === key);
        if (!group) list.push(group = { key, name: head.trim(), sells, rows: [] });
        group.rows.push({ id: plan.id, name: rest || t('الاشتراك', 'Plan'), full: nameOf(plan), days: plan.duration_days, price: Number(plan.price) });
    });
    return list;
});
const money = (price) => (Number.isInteger(price) ? String(price) : price.toFixed(2));
/** 30 يومًا، 365 يومًا، 7 أيام */
const daysText = (n) => {
    if (locale.value !== 'ar') return n === 1 ? '1 day' : `${n} days`;
    if (n === 1) return 'يوم واحد';
    if (n === 2) return 'يومان';
    const rest = n % 100;
    return `${n} ${rest >= 3 && rest <= 10 ? 'أيام' : rest >= 11 ? 'يومًا' : 'يوم'}`;
};
</script>

<template>
    <section id="pricing" class="scroll-mt-16 mt-10 sm:mt-[78px] bg-band">
        <div class="home-wrap py-10 sm:py-[60px] space-y-6 sm:space-y-9">
            <div class="text-center max-w-2xl mx-auto space-y-3">
                <h2 class="text-[28px] sm:text-[40px] font-bold text-primary-dark leading-snug">{{ title }}</h2>
                <p v-if="text" class="text-[15px] sm:text-[17px] text-ink-secondary leading-relaxed">{{ text }}</p>
            </div>

            <!-- One list on a phone; side by side on a computer, so that all prices are seen on one screen -->
            <div data-price-list class="max-w-3xl lg:max-w-6xl mx-auto grid lg:grid-cols-2 lg:gap-4 max-lg:rounded-card max-lg:border max-lg:border-border max-lg:bg-surface max-lg:overflow-hidden">
                <section v-for="group in groups" :key="group.key" class="border-border max-lg:border-b max-lg:last:border-b-0 lg:border lg:rounded-card lg:bg-surface lg:overflow-hidden lg:odd:last:col-span-2">
                    <div class="px-4 sm:px-6 py-3 bg-surface-subtle border-b border-border-subtle flex flex-wrap items-baseline justify-between gap-x-4 gap-y-0.5">
                        <h3 class="text-[17px] sm:text-[19px] font-bold text-primary-dark leading-relaxed">{{ group.name }}</h3>
                        <p class="text-[13px] sm:text-sm text-ink-secondary leading-relaxed">{{ group.sells }}</p>
                    </div>
                    <ul class="divide-y divide-border-subtle">
                        <li v-for="row in group.rows" :key="row.id" class="px-4 sm:px-6 py-3 flex items-center gap-3 sm:gap-5">
                            <span class="min-w-0">
                                <span class="block text-[15px] sm:text-[17px] font-semibold text-ink leading-relaxed">{{ row.name }}</span>
                                <span class="block text-[13px] text-ink-secondary tabular-nums">{{ daysText(row.days) }}</span>
                            </span>
                            <span class="flex-1 min-w-2 border-b border-dashed border-border-strong" aria-hidden="true" />
                            <span class="shrink-0 whitespace-nowrap text-ink-secondary text-sm"><strong class="text-[22px] sm:text-[26px] font-bold text-primary-dark tabular-nums">{{ money(row.price) }}</strong> {{ t('ر.س', 'SAR') }}</span>
                            <Link :href="subscribe" :aria-label="t(`اشترك: ${row.full}`, `Subscribe: ${row.full}`)" class="shrink-0 min-h-[44px] px-4 sm:px-6 inline-flex items-center justify-center rounded-full bg-logo hover:bg-logo-hover text-on-accent text-[15px] font-semibold transition-colors">{{ t('اشترك', 'Subscribe') }}</Link>
                        </li>
                    </ul>
                </section>
            </div>

            <p class="text-center">
                <Link href="/plans" class="inline-flex items-center gap-2 min-h-[44px] text-[15px] sm:text-[16px] font-semibold text-accent hover:underline">{{ t('المزايا وكود الخصم', 'What you get, and coupons') }}<ArrowLeft class="w-4 h-4 ltr:rotate-180" :stroke-width="2" aria-hidden="true" /></Link>
            </p>
        </div>
    </section>
</template>
