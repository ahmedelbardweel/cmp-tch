<script setup>
import { computed } from 'vue';
import { useNames } from '../../composables/useNames';
import StatTile from './StatTile.vue';

// The visits in cards: how many came, how many different people they were, and who of them has an account and a subscription
const props = defineProps({
    // From VisitNumbers::cards
    row: { type: Object, required: true },
    // Where a card leads; none on the page of visits itself
    href: { type: String, default: '' },
});

const { t } = useNames();
const amount = (value) => Number(value).toLocaleString('en-US');
// The days are written above the cards: the dashboard and the page of visits can show different ones
const period = computed(() => {
    const days = props.row.counted ?? props.row.days;
    if (days === 1) return t('زيارات اليوم', 'Visits today');
    if (days === 365) return t('الزيارات في آخر سنة', 'Visits in the last year');
    return t(`الزيارات في آخر ${days} ${days <= 10 ? 'أيام' : 'يومًا'}`, `Visits in the last ${days} days`);
});
const cards = computed(() => {
    const { totals, today, points, since, days, subscriptions } = props.row;
    const part = (n) => (totals.people ? Math.round((n / totals.people) * 100) : 0);
    const rest = (n) => (totals.people ? 100 - part(n) : 0);
    // Under longer periods the dashboard also says how many came today
    const withToday = props.href && props.row.counted !== 1;
    const now = (n) => t(`اليوم: ${amount(n)}`, `Today: ${amount(n)}`);
    const theirs = (n) => t(`زياراتهم: ${amount(n)}`, `Their visits: ${amount(n)}`);
    return [
        { id: 'visits', kind: 'live', label: t('كل الزيارات', 'All visits'), note: withToday ? now(today.visits) : t('من زار 4 مرات يُحسب 4', 'Four times is four') },
        { id: 'people', kind: 'people', label: t('الأشخاص المختلفون', 'Different people'), note: withToday ? now(today.people) : t('من زار 4 مرات يُحسب 1', 'Four times is one') },
        { id: 'members', kind: 'bars', label: t('زوار بحساب', 'With an account'), share: part(totals.members), note: theirs(totals.member_visits) },
        { id: 'guests', kind: 'pulse', label: t('زوار بدون حساب', 'Without an account'), share: rest(totals.members), note: theirs(totals.guest_visits) },
        ...(subscriptions ? [
            { id: 'subscribers', wide: true, kind: 'people', label: t('زوار باشتراك', 'With a subscription'), share: part(totals.subscribers), note: theirs(totals.subscriber_visits) },
            { id: 'others', wide: true, kind: 'area', label: t('زوار بدون اشتراك', 'Without a subscription'), share: rest(totals.subscribers), note: t(`${theirs(totals.other_visits)}، منهم بحساب: ${amount(totals.members - totals.subscribers)}`, `${theirs(totals.other_visits)}, with an account: ${amount(totals.members - totals.subscribers)}`) },
        ] : []),
    ].map(({ id, wide, ...card }) => ({ id, wide, card: { ...card, href: props.href, value: totals[id], points: points[id], since, days } }));
});
</script>

<template>
    <div class="space-y-3">
        <h2 class="text-base font-bold text-ink">{{ period }}</h2>
        <div class="grid grid-cols-2 xl:grid-cols-4 gap-3">
            <StatTile v-for="{ id, wide, card } in cards" :key="id" v-bind="card" :class="wide ? 'xl:col-span-2' : ''" />
        </div>
    </div>
</template>
