<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { useNames } from '../composables/useNames';
import { useActivityFormatter } from '../composables/useActivityFormatter';
import AppLayout from '../Layouts/AppLayout.vue';
import AppCard from '../Components/UI/AppCard.vue';
import AppButton from '../Components/UI/AppButton.vue';
import IconCard from '../Components/UI/IconCard.vue';
import CardArrow from '../Components/UI/CardArrow.vue';

const props = defineProps({
    stats: Object,
    recentLogs: Array,
    needsUpdate: Boolean,
});

const page = usePage();
const { t, locale } = useNames();
const { categoryMeta, formatDescription, relativeTime } = useActivityFormatter();
const can = (perm) => (page.props.auth?.user?.permissions || []).includes(perm);

const words = ref('');
const runSearch = () => router.get('/content', words.value.trim() ? { search: words.value.trim() } : {});

// What waits for a decision comes first. Nothing waiting, nothing shown.
const waiting = computed(() => [
    { href: '/content/review', icon: 'file', count: props.stats.in_review_content, title: t('ملفات بانتظار الاعتماد', 'files to approve'), note: t('راجعها ثم انشرها', 'Review, then publish') },
    { href: '/devices?status=pending', icon: 'device', count: props.stats.pending_devices, title: t('أجهزة بانتظار الاعتماد', 'devices to approve'), note: t('لا يدخل صاحبها قبل موافقتك', 'Their owners cannot sign in yet') },
    { href: '/contact-messages?status=new', icon: 'message', count: props.stats.new_messages, title: t('رسائل جديدة', 'new messages'), note: t('من صفحة تواصل معنا', 'From the contact page') },
    { href: '/reviews-management?status=pending', icon: 'star', count: props.stats.pending_reviews, title: t('آراء بانتظار الاعتماد', 'reviews to approve'), note: t('من المعلمين', 'From teachers') },
    { href: '/finance?status=pending', icon: 'billing', count: props.stats.pending_invoices, title: t('فواتير لم تُدفع', 'unpaid invoices'), note: t('بدأ أصحابها الاشتراك ولم يكملوا', 'Started but not completed') },
].filter((row) => row.count));

const money = (value) => Number(value).toLocaleString('en-US', { maximumFractionDigits: 2 });
const numbers = computed(() => [
    { href: '/users', show: props.stats.total_users !== null, label: t('المستخدمون', 'Users'), value: props.stats.total_users, note: t(`النشطون: ${props.stats.active_users}`, `Active: ${props.stats.active_users}`) },
    { href: '/subscriptions/history', show: props.stats.active_subscriptions !== null, label: t('الاشتراكات النشطة', 'Active subscriptions'), value: props.stats.active_subscriptions, note: t(`بانتظار الدفع: ${props.stats.pending_subscriptions}`, `Pending: ${props.stats.pending_subscriptions}`) },
    { href: '/finance', show: props.stats.monthly_revenue !== null, label: t('إيرادات هذا الشهر', 'Revenue this month'), value: `${money(props.stats.monthly_revenue)} ${t('ر.س', 'SAR')}`, note: t(`منذ البداية: ${money(props.stats.net_revenue)} ر.س`, `All time: ${money(props.stats.net_revenue)} SAR`) },
    { href: '/content', show: props.stats.total_content !== null, label: t('الملفات المنشورة', 'Published files'), value: props.stats.published_content, note: t(`المسودات: ${props.stats.draft_content}`, `Drafts: ${props.stats.draft_content}`) },
].filter((row) => row.show));

const sections = computed(() => {
    const rows = [
        { href: '/content', icon: 'content', show: can('content.view'), title: t('المواد والملفات', 'Subjects & files'), note: t('أضف الدروس وملفاتها', 'Add lessons and files') },
        { href: '/courses-management', icon: 'course', show: can('content.view'), title: t('الرخصة المهنية', 'Professional licence'), note: t('دوراتها ودروسها', 'Its courses and lessons') },
        { href: '/subscriptions', icon: 'billing', show: can('subscriptions.view'), title: t('الباقات', 'Plans'), note: t('الأسعار وما تفتحه كل باقة', 'Prices and what each plan opens') },
        { href: '/content-access', icon: 'key', show: can('subscriptions.manage'), title: t('المجاني والطلاب', 'Free & students'), note: t('ما يُفتح دون اشتراك', 'What opens without a plan') },
        { href: '/users', icon: 'users', show: can('users.view'), title: t('المستخدمون', 'Users'), note: t('الحسابات والصلاحيات', 'Accounts and roles') },
        { href: '/coupons', icon: 'percent', show: can('coupons.view'), title: t('كوبونات الخصم', 'Coupons'), note: t('أكواد الخصم وحدودها', 'Codes and limits') },
        { href: '/notifications-management', icon: 'bell', show: can('notifications.manage'), title: t('الإشعارات', 'Notifications'), note: t('أرسل تنبيهًا للمعلمين', 'Send an alert to teachers') },
        { href: '/landing-management', icon: 'site', show: can('landing.manage'), title: t('الصفحة الرئيسية', 'Home page'), note: t('نصوص الموقع وأقسامه', 'Site texts and sections') },
    ].filter((row) => row.show);

    return rows.length ? rows : [
        { href: '/library', icon: 'library', title: t('موادي', 'My subjects'), note: t('المواد وملفاتها', 'Subjects and files') },
        { href: '/profile', icon: 'account', title: t('حسابي', 'My account'), note: t('بياناتك وأجهزتك', 'Your details and devices') },
    ];
});
</script>

<template>
    <Head :title="t('لوحة التحكم — معلم الحاسب', 'Dashboard — cmp-tch')" />

    <AppLayout :title="t('لوحة التحكم', 'Dashboard')" :intro="t('ما ينتظر قرارك أولًا، ثم أرقام الموقع وأقسامه.', 'What waits for you first, then the numbers and the sections.')">
        <template v-if="can('content.view')" #toolbar>
            <form data-tour="search" class="flex gap-2 flex-1 min-w-0" role="search" @submit.prevent="runSearch">
                <input
                    v-model="words"
                    type="search"
                    :aria-label="t('ابحث باسم الملف', 'Search files')"
                    :placeholder="t('ابحث عن ملف، مثال: بايثون', 'Search files, e.g. Python')"
                    class="flex-1 min-w-0 min-h-[42px] rounded-[5px] border border-border bg-surface px-3 text-[16px] text-ink placeholder:text-ink-muted focus:outline-none focus:border-primary"
                />
                <AppButton type="submit">{{ t('بحث', 'Search') }}</AppButton>
            </form>
            <Link v-if="can('content.create')" href="/content/create" data-tour="new-file"><AppButton variant="secondary" class="w-full">+ {{ t('إضافة ملف', 'Add file') }}</AppButton></Link>
        </template>

        <div v-if="needsUpdate" class="rounded-[5px] border border-accent/30 bg-accent-soft px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <p class="text-sm text-ink">{{ t('نُشرت نسخة جديدة، وقاعدة البيانات تحتاج تحديثًا لتعمل كل الصفحات.', 'A new version was published. The database needs an update for every page to work.') }}</p>
            <Link href="/system/update" class="inline-flex items-center justify-center min-h-[42px] px-4 text-sm font-medium rounded-[5px] bg-accent text-white hover:bg-accent-hover transition-colors shrink-0">{{ t('تحديث الموقع', 'Update site') }}</Link>
        </div>

        <section v-if="waiting.length" data-tour="waiting" class="space-y-3">
            <h2 class="text-base font-bold text-ink">{{ t('ينتظر قرارك', 'Waiting for you') }}</h2>
            <div class="grid grid-cols-2 lg:grid-cols-3 gap-3">
                <IconCard v-for="row in waiting" :key="row.href" v-bind="row" />
            </div>
        </section>
        <p v-else data-tour="waiting" class="rounded-[5px] border border-border bg-surface px-4 py-3 text-sm text-ink-secondary">{{ t('لا شيء ينتظر قرارك الآن.', 'Nothing is waiting for you.') }}</p>

        <section data-tour="numbers" v-if="numbers.length" class="space-y-3">
            <h2 class="text-base font-bold text-ink">{{ t('أرقام الموقع', 'Site numbers') }}</h2>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <Link
                    v-for="row in numbers"
                    :key="row.href"
                    :href="row.href"
                    class="group card-link p-3.5 rounded-[5px] border border-border bg-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
                >
                    <span class="flex items-start justify-between gap-2 text-xs text-ink-secondary">{{ row.label }} <CardArrow /></span>
                    <span class="block text-xl sm:text-2xl font-bold text-ink tabular-nums mt-1">{{ row.value }}</span>
                    <span class="block text-xs text-ink-secondary mt-1">{{ row.note }}</span>
                </Link>
            </div>
        </section>

        <section data-tour="sections" class="space-y-3">
            <h2 class="text-base font-bold text-ink">{{ t('أقسام الإدارة', 'Sections') }}</h2>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <IconCard v-for="row in sections" :key="row.href" v-bind="row" />
            </div>
        </section>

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
