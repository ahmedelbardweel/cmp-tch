<script setup>
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { useNames } from '../composables/useNames';
import { useActivityFormatter } from '../composables/useActivityFormatter';
import AppLayout from '../Layouts/AppLayout.vue';
import AppCard from '../Components/UI/AppCard.vue';
import AppButton from '../Components/UI/AppButton.vue';
import IconCard from '../Components/UI/IconCard.vue';
import EmptyState from '../Components/UI/EmptyState.vue';
import FormChoice from '../Components/Form/FormChoice.vue';
import StatTile from '../Components/Charts/StatTile.vue';
import MonthBars from '../Components/Charts/MonthBars.vue';
import RankBars from '../Components/Charts/RankBars.vue';

const props = defineProps({
    stats: Object,
    numbers: Object,
    recentLogs: Array,
    needsUpdate: Boolean,
});

const page = usePage();
const { t, locale } = useNames();
const { categoryMeta, formatDescription, relativeTime } = useActivityFormatter();
const can = (perm) => (page.props.auth?.user?.permissions || []).includes(perm);

// What waits for a decision comes first. Nothing waiting, nothing shown.
const waiting = computed(() => [
    { href: '/content/review', icon: 'file', count: props.stats.in_review_content, title: t('ملفات بانتظار الاعتماد', 'files to approve'), note: t('', 'Review, then publish') },
    { href: '/devices?status=pending', icon: 'device', count: props.stats.pending_devices, title: t('أجهزة بانتظار الاعتماد', 'devices to approve'), note: t('', 'Their owners cannot sign in yet') },
    { href: '/contact-messages?status=new', icon: 'message', count: props.stats.new_messages, title: t('رسائل جديدة', 'new messages'), note: t('', 'From the contact page') },
    { href: '/reviews-management?status=pending', icon: 'star', count: props.stats.pending_reviews, title: t('آراء بانتظار الاعتماد', 'reviews to approve'), note: t('', 'From teachers') },
    { href: '/finance?status=pending', icon: 'billing', count: props.stats.pending_invoices, title: t('فواتير لم تُدفع', 'unpaid invoices'), note: t('', 'Started but not completed') },
].filter((row) => row.count));

const amount = (value) => Number(value).toLocaleString('en-US', { maximumFractionDigits: 0 });
const cards = computed(() => {
    const { revenue, subscriptions, teachers, downloads } = props.numbers.cards;
    return [
        revenue && { ...revenue, href: '/finance', strong: true, kind: 'area', label: t('الإيرادات', 'Revenue'), unit: t('ر.س', 'SAR') },
        subscriptions && { ...subscriptions, href: '/subscriptions/history', kind: 'bars', label: t('اشتراكات جديدة', 'New subscriptions'), note: t(`النشط الآن: ${amount(props.stats.active_subscriptions)}`, `Active now: ${amount(props.stats.active_subscriptions)}`) },
        teachers && { ...teachers, href: '/users', kind: 'steps', label: t('معلمون جدد', 'New teachers'), note: t(`الكل: ${amount(props.stats.total_users)}`, `All: ${amount(props.stats.total_users)}`) },
        downloads && { ...downloads, href: '/content', kind: 'pulse', label: t('التحميلات', 'Downloads'), note: t(`الملفات: ${amount(props.stats.published_content)}`, `Files: ${amount(props.stats.published_content)}`) },
    ].filter(Boolean).map(({ total, ...card }) => ({ ...card, value: total, since: props.numbers.since, days: props.numbers.days }));
});

// A second row of the same cards: how many came, and how many different people they were
const visits = computed(() => {
    const { visits: row } = props.numbers;
    if (!row) return [];
    const { totals, today, points, since, subscriptions } = row;
    const part = (n) => (totals.people ? Math.round((n / totals.people) * 100) : 0);
    return [
        { key: 'visits', strong: true, kind: 'live', label: t('كل الزيارات', 'All visits'), note: t(`اليوم: ${amount(today.visits)}`, `Today: ${amount(today.visits)}`) },
        { key: 'people', kind: 'people', label: t('الأشخاص المختلفون', 'Different people'), note: t(`اليوم: ${amount(today.people)}`, `Today: ${amount(today.people)}`) },
        { key: 'members', kind: 'bars', label: t('زوار بحساب', 'With an account'), share: part(totals.members), note: t(`زياراتهم: ${amount(totals.member_visits)}`, `Their visits: ${amount(totals.member_visits)}`) },
        { key: 'guests', kind: 'pulse', label: t('زوار بدون حساب', 'Without an account'), share: totals.people ? 100 - part(totals.members) : 0, note: t(`زياراتهم: ${amount(totals.guest_visits)}`, `Their visits: ${amount(totals.guest_visits)}`) },
        ...(subscriptions ? [
            { key: 'subscribers', kind: 'people', label: t('زوار باشتراك', 'With a subscription'), share: part(totals.subscribers), note: t(`زياراتهم: ${amount(totals.subscriber_visits)}`, `Their visits: ${amount(totals.subscriber_visits)}`) },
            { key: 'others', kind: 'area', label: t('زوار بدون اشتراك', 'Without a subscription'), share: totals.people ? 100 - part(totals.subscribers) : 0, note: t(`زياراتهم: ${amount(totals.other_visits)}، منهم بحساب: ${amount(totals.members - totals.subscribers)}`, `Their visits: ${amount(totals.other_visits)}, with an account: ${amount(totals.members - totals.subscribers)}`) },
        ] : []),
    ].map(({ key, ...card }) => ({ ...card, id: key, href: '/visits', value: totals[key], points: points[key], since, days: props.numbers.days }));
});

const ranks = computed(() => [
    { key: 'plans', title: t('الباقات الأكثر مبيعًا', 'Best-selling plans'), none: t('لا اشتراكات في هذه الفترة', 'No subscriptions in these days') },
    { key: 'subjects', title: t('المواد الأكثر تحميلًا', 'Most downloaded subjects'), none: t('لا تحميلات في هذه الفترة', 'No downloads in these days') },
    { key: 'services', title: t('الخدمات الأكثر تحميلًا', 'Most downloaded services'), none: t('لا تحميلات في هذه الفترة', 'No downloads in these days') },
].filter((rank) => props.numbers[rank.key]));
const hasRevenue = computed(() => props.numbers.months?.some((row) => row.now || row.before));

const period = computed({
    get: () => props.numbers.period,
    set: (value) => router.get('/dashboard', { period: value }, { only: ['numbers'], preserveState: true, preserveScroll: true, replace: true }),
});
</script>

<template>
    <Head :title="t('لوحة التحكم — معلم الحاسب', 'Dashboard — cmp-tch')" />

    <AppLayout :title="t('لوحة التحكم', 'Dashboard')">
        <template v-if="can('content.create')" #actions>
            <Link href="/content/create" data-tour="new-file"><AppButton action="add" class="w-full">{{ t('إضافة محتوى', 'Add content') }}</AppButton></Link>
        </template>

        <div v-if="needsUpdate" class="rounded-ctl border border-accent/30 bg-accent-soft px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <p class="text-sm text-ink">{{ t('نسخة جديدة تنتظر التحديث.', 'A new version was published. The database needs an update for every page to work.') }}</p>
            <Link href="/system/update" class="inline-flex items-center justify-center min-h-[42px] px-4 text-sm font-medium rounded-full bg-logo text-on-accent hover:bg-logo-hover transition-colors shrink-0">{{ t('تحديث الموقع', 'Update site') }}</Link>
        </div>

        <section v-if="waiting.length" data-tour="waiting" class="space-y-3">
            <h2 class="text-base font-bold text-ink">{{ t('ينتظر قرارك', 'Waiting for you') }}</h2>
            <div class="grid grid-cols-2 lg:grid-cols-3 gap-3">
                <IconCard v-for="row in waiting" :key="row.href" v-bind="row" />
            </div>
        </section>
        <p v-else data-tour="waiting" class="rounded-card border border-border bg-surface px-4 py-3 text-sm text-ink-secondary">{{ t('لا شيء ينتظر قرارك.', 'Nothing is waiting for you.') }}</p>

        <section v-if="cards.length || visits.length" data-tour="numbers" class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-base font-bold text-ink">{{ t('أرقام الموقع', 'Site numbers') }}</h2>
                <FormChoice v-model="period" data-tour="period" class="max-sm:w-full sm:w-72" :label="t('الفترة', 'Period')" :options="[['month', t('30 يومًا', '30 days')], ['quarter', t('90 يومًا', '90 days')], ['year', t('سنة', 'Year')]]" />
            </div>
            <div class="grid grid-cols-2 xl:grid-cols-4 gap-3">
                <StatTile v-for="card in cards" :key="card.href" v-bind="card" />
            </div>
            <div v-if="visits.length" data-tour="visits" class="grid grid-cols-2 xl:grid-cols-4 gap-3">
                <StatTile v-for="{ id, ...card } in visits" :key="id" v-bind="card" :class="['subscribers', 'others'].includes(id) ? 'xl:col-span-2' : ''" />
            </div>
        </section>

        <AppCard v-if="numbers.months" data-tour="months" :title="t('الإيرادات الشهرية', 'Revenue by month')">
            <MonthBars v-if="hasRevenue" :rows="numbers.months" :unit="t('ر.س', 'SAR')" />
            <EmptyState v-else icon="billing" :text="t('لا إيرادات بعد', 'No revenue yet')" />
        </AppCard>

        <div v-if="ranks.length" data-tour="ranks" class="grid gap-3 lg:grid-cols-2 xl:grid-cols-3">
            <AppCard v-for="rank in ranks" :key="rank.key" :title="rank.title">
                <RankBars v-if="numbers[rank.key].length" :rows="numbers[rank.key]" />
                <p v-else class="text-sm text-ink-secondary">{{ rank.none }}</p>
            </AppCard>
        </div>

        <AppCard data-tour="logs" v-if="recentLogs?.length" :title="t('آخر العمليات', 'Recent activity')" :padding="false">
            <template v-if="can('activity_logs.view')" #header>
                <Link href="/activity-logs" class="max-sm:min-h-10 inline-flex items-center text-sm text-ink-secondary underline underline-offset-4 hover:text-ink">{{ t('السجل الكامل', 'Full log') }}</Link>
            </template>
            <ul class="divide-y divide-border-subtle">
                <li v-for="log in recentLogs" :key="log.id" class="px-4 sm:px-5 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-1 sm:gap-3">
                    <div class="min-w-0">
                        <p class="text-sm text-ink leading-relaxed break-words">{{ formatDescription(log, locale) }}</p>
                        <p class="text-xs text-ink-secondary">{{ [categoryMeta(log.category, locale).label, log.actor?.name].filter(Boolean).join(' · ') }}</p>
                    </div>
                    <time :datetime="log.created_at" :title="new Date(log.created_at).toLocaleString()" class="text-xs text-ink-muted shrink-0">{{ relativeTime(log.created_at, locale) }}</time>
                </li>
            </ul>
        </AppCard>
    </AppLayout>
</template>
