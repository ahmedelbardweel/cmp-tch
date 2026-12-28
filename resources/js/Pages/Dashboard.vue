<script setup>
import { computed, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { useLocale } from '../composables/useLocale';
import { useActivityFormatter } from '../composables/useActivityFormatter';
import AppLayout from '../Layouts/AppLayout.vue';
import AppCard from '../Components/UI/AppCard.vue';
import AppBadge from '../Components/UI/AppBadge.vue';
import AppIcon from '../Components/UI/AppIcon.vue';

const props = defineProps({
    stats: Object,
    recentLogs: Array,
    needsUpdate: Boolean,
});

const page = usePage();
const { locale } = useLocale();
const { categoryMeta, formatDescription, relativeTime } = useActivityFormatter();

const permissions = computed(() => page.props.auth?.user?.permissions || []);
const can = (perm) => permissions.value.includes(perm);
const canViewAllLogs = computed(() => can('activity_logs.view'));
const selectedCategory = ref('all');

const staffDailyActions = computed(() => {
    const isAr = locale.value === 'ar';
    return [
        {
            href: '/content',
            icon: 'content',
            tone: 'primary',
            title: isAr ? 'المواد والدروس' : 'Subjects & Lessons',
            desc: isAr ? 'إضافة ملفات الدروس' : 'Add lesson files',
            show: can('content.view'),
        },
        {
            href: '/courses-management',
            icon: 'course',
            tone: 'accent',
            title: isAr ? 'التطوير المهني' : 'Professional Development',
            desc: isAr ? 'رفع الدورات وإدارة دروسها' : 'Upload & manage course lessons',
            show: can('content.view'),
        },
        {
            href: '/devices',
            icon: 'device',
            tone: 'accent',
            title: isAr ? 'إدارة الأجهزة' : 'Manage Devices',
            desc: isAr ? 'اعتماد ومراجعة أجهزة المستخدمين' : 'Approve & review user devices',
            show: can('devices.view'),
        },
        {
            href: '/users',
            icon: 'users',
            tone: 'primary',
            title: isAr ? 'إدارة المستخدمين' : 'Manage Users',
            desc: isAr ? 'الحسابات والصلاحيات والاشتراكات' : 'Accounts, roles & subscriptions',
            show: can('users.view'),
        },
        {
            href: '/subscriptions',
            icon: 'billing',
            tone: 'primary',
            title: isAr ? 'الاشتراكات والباقات' : 'Subscriptions & Plans',
            desc: isAr ? 'إدارة الباقات والمشتركين' : 'Manage plans & subscribers',
            show: can('subscriptions.view'),
        },
        {
            href: '/news-management',
            icon: 'news',
            tone: 'accent',
            title: isAr ? 'أخبار الموقع' : 'Site News',
            desc: isAr ? 'نشر وتعديل إعلانات المنصة' : 'Publish & edit announcements',
            show: can('news.view'),
        },
        {
            href: '/reviews-management',
            icon: 'bookmark',
            tone: 'primary',
            title: isAr ? 'آراء المعلمين' : 'Teacher Reviews',
            desc: isAr ? 'مراجعة واعتماد التقييمات' : 'Review & approve testimonials',
            show: can('landing.manage'),
        },
        {
            href: '/notifications-management',
            icon: 'bell',
            tone: 'accent',
            title: isAr ? 'إرسال إشعار' : 'Send Notification',
            desc: isAr ? 'تنبيهات فورية للمعلمين' : 'Instant alerts to teachers',
            show: can('notifications.manage'),
        },
    ].filter((a) => a.show);
});

const filterTabs = computed(() => [
    { key: 'all', label: locale.value === 'ar' ? 'الكل' : 'All' },
    { key: 'auth', label: locale.value === 'ar' ? 'الدخول' : 'Auth' },
    { key: 'subscriptions', label: locale.value === 'ar' ? 'الاشتراكات' : 'Subscriptions' },
    { key: 'content', label: locale.value === 'ar' ? 'الملفات' : 'Files' },
    { key: 'reviews', label: locale.value === 'ar' ? 'الآراء' : 'Reviews' },
]);

const filteredLogs = computed(() => {
    const list = props.recentLogs || [];
    if (selectedCategory.value === 'all') return list;
    return list.filter((l) => l.category === selectedCategory.value);
});
</script>

<template>
    <Head :title="locale === 'ar' ? 'لوحة التحكم — معلم الحاسب' : 'Dashboard — cmp-tch'" />

    <AppLayout :title="locale === 'ar' ? 'لوحة التحكم' : 'Dashboard'">
        <div v-if="needsUpdate" class="rounded-[5px] border border-accent/30 bg-accent-soft px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <p class="text-sm text-ink">{{ locale === 'ar' ? 'نُشرت نسخة جديدة، وقاعدة البيانات تحتاج تحديثًا لتعمل كل الصفحات.' : 'A new version was published. The database needs an update for every page to work.' }}</p>
            <Link href="/system/update" class="inline-flex items-center justify-center min-h-[42px] px-4 text-sm font-medium rounded-[5px] bg-accent text-white hover:bg-accent-hover transition-colors shrink-0">{{ locale === 'ar' ? 'تحديث الموقع' : 'Update site' }}</Link>
        </div>

        <!-- Stats Grid -->
        <div class="stat-grid grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
            <AppCard v-if="stats.total_content === null">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-xs text-ink-muted">{{ locale === 'ar' ? 'موادي' : 'My Subjects' }}</p>
                        <p class="text-xl sm:text-2xl font-bold text-primary-dark mt-1">{{ stats.published_content }}</p>
                    </div>
                    <span class="w-9 h-9 rounded-[5px] bg-primary-soft text-primary inline-flex items-center justify-center shrink-0">
                        <AppIcon name="library" />
                    </span>
                </div>
                <p class="text-xs text-ink-muted mt-1">
                    {{ locale === 'ar' ? 'ملفات جاهزة للتحميل' : 'Published items ready to browse' }}
                </p>
                <Link href="/library" class="text-xs text-primary hover:underline sm:mt-1 inline-flex items-center max-sm:min-h-9">
                    {{ locale === 'ar' ? 'فتح موادي' : 'Open my subjects' }}
                </Link>
            </AppCard>

            <AppCard v-if="stats.total_content === null">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-xs text-ink-muted">{{ locale === 'ar' ? 'المفضلة' : 'Favorites' }}</p>
                        <p class="text-xl sm:text-2xl font-bold text-accent mt-1">{{ stats.my_bookmarks }}</p>
                    </div>
                    <span class="w-9 h-9 rounded-[5px] bg-accent-soft text-accent inline-flex items-center justify-center shrink-0">
                        <AppIcon name="bookmark" />
                    </span>
                </div>
                <p class="text-xs text-ink-muted mt-1">
                    {{ locale === 'ar' ? 'ملفات أضفتها للرجوع السريع' : 'Saved items for quick access' }}
                </p>
                <Link href="/library/bookmarks" class="text-xs text-primary hover:underline sm:mt-1 inline-flex items-center max-sm:min-h-9">
                    {{ locale === 'ar' ? 'فتح المفضلة' : 'Open favorites' }}
                </Link>
            </AppCard>

            <AppCard v-if="stats.total_users !== null">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-xs text-ink-muted">{{ locale === 'ar' ? 'إجمالي المستخدمين' : 'Total Users' }}</p>
                        <p class="text-xl sm:text-2xl font-bold text-primary-dark mt-1">{{ stats.total_users }}</p>
                    </div>
                    <span class="w-9 h-9 rounded-[5px] bg-primary-soft text-primary inline-flex items-center justify-center shrink-0">
                        <AppIcon name="users" />
                    </span>
                </div>
                <p class="text-xs text-success mt-1">
                    {{ locale === 'ar' ? `النشطون: ${stats.active_users}` : `Active: ${stats.active_users}` }}
                </p>
            </AppCard>

            <AppCard v-if="stats.pending_devices !== null">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-xs text-ink-muted">{{ locale === 'ar' ? 'أجهزة بانتظار الاعتماد' : 'Pending Devices' }}</p>
                        <p class="text-xl sm:text-2xl font-bold text-accent mt-1">{{ stats.pending_devices }}</p>
                    </div>
                    <span class="w-9 h-9 rounded-[5px] bg-accent-soft text-accent inline-flex items-center justify-center shrink-0">
                        <AppIcon name="device" />
                    </span>
                </div>
                <Link href="/devices?status=pending" class="text-xs text-primary hover:underline sm:mt-1 inline-flex items-center max-sm:min-h-9">
                    {{ locale === 'ar' ? 'مراجعة الأجهزة' : 'Review devices' }}
                </Link>
            </AppCard>

            <AppCard>
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-xs text-ink-muted">{{ locale === 'ar' ? 'أجهزتي المعتمدة' : 'My Approved Devices' }}</p>
                        <p class="text-xl sm:text-2xl font-bold text-primary-dark mt-1">{{ stats.my_devices }} / {{ stats.max_devices }}</p>
                    </div>
                    <span class="w-9 h-9 rounded-[5px] bg-primary-soft text-primary inline-flex items-center justify-center shrink-0">
                        <AppIcon name="device" />
                    </span>
                </div>
                <Link href="/profile" class="text-xs text-primary hover:underline sm:mt-1 inline-flex items-center max-sm:min-h-9">
                    {{ locale === 'ar' ? 'إدارة أجهزتي' : 'Manage devices' }}
                </Link>
            </AppCard>

            <AppCard>
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-xs text-ink-muted">{{ locale === 'ar' ? 'المصادقة الثنائية (2FA)' : 'Two-Factor Auth' }}</p>
                        <div class="mt-2">
                            <AppBadge :variant="stats.two_factor_enabled ? 'success' : 'accent'">
                                {{
                                    stats.two_factor_enabled
                                        ? (locale === 'ar' ? 'مفعلة' : 'Enabled')
                                        : (locale === 'ar' ? 'غير مفعلة' : 'Not Enabled')
                                }}
                            </AppBadge>
                        </div>
                    </div>
                    <span class="w-9 h-9 rounded-[5px] bg-primary-soft text-primary inline-flex items-center justify-center shrink-0">
                        <AppIcon name="shield" />
                    </span>
                </div>
                <Link href="/profile" class="text-xs text-primary hover:underline sm:mt-2 inline-flex items-center max-sm:min-h-9">
                    {{ locale === 'ar' ? 'إعدادات الأمان' : 'Security settings' }}
                </Link>
            </AppCard>
        </div>

        <!-- Subscriptions & Finance Row (4 Cards) -->
        <div
            v-if="stats.active_subscriptions !== null || stats.net_revenue !== null || stats.pending_invoices !== null || stats.active_coupons !== null"
            class="stat-grid grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4"
        >
            <AppCard v-if="stats.active_subscriptions !== null">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-xs text-ink-muted">{{ locale === 'ar' ? 'الاشتراكات النشطة' : 'Active Subscriptions' }}</p>
                        <p class="text-xl sm:text-2xl font-bold text-primary-dark mt-1">{{ stats.active_subscriptions }}</p>
                    </div>
                    <span class="w-9 h-9 rounded-[5px] bg-primary-soft text-primary inline-flex items-center justify-center shrink-0">
                        <AppIcon name="billing" />
                    </span>
                </div>
                <p class="text-xs text-ink-muted mt-1">
                    {{ locale === 'ar' ? `بانتظار الدفع: ${stats.pending_subscriptions}` : `Pending: ${stats.pending_subscriptions}` }}
                </p>
                <Link href="/subscriptions" class="text-xs text-primary hover:underline sm:mt-1 inline-flex items-center max-sm:min-h-9">
                    {{ locale === 'ar' ? 'عرض الاشتراكات' : 'View subscriptions' }}
                </Link>
            </AppCard>

            <AppCard v-if="stats.net_revenue !== null">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-xs text-ink-muted">{{ locale === 'ar' ? 'صافي الإيرادات' : 'Net Revenue' }}</p>
                        <p class="text-xl sm:text-2xl font-bold text-success mt-1">
                            {{ stats.net_revenue }} <span class="text-xs font-normal text-ink-muted">SAR</span>
                        </p>
                    </div>
                    <span class="w-9 h-9 rounded-[5px] bg-success/10 text-success inline-flex items-center justify-center shrink-0">
                        <AppIcon name="wallet" />
                    </span>
                </div>
                <p class="text-xs text-ink-muted mt-1">
                    {{ locale === 'ar' ? `هذا الشهر: ${stats.monthly_revenue} SAR` : `This month: ${stats.monthly_revenue} SAR` }}
                </p>
                <Link href="/finance" class="text-xs text-primary hover:underline sm:mt-1 inline-flex items-center max-sm:min-h-9">
                    {{ locale === 'ar' ? 'التقارير المالية' : 'Finance report' }}
                </Link>
            </AppCard>

            <AppCard v-if="stats.pending_invoices !== null">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-xs text-ink-muted">{{ locale === 'ar' ? 'الفواتير المعلقة' : 'Pending Invoices' }}</p>
                        <p class="text-xl sm:text-2xl font-bold text-accent mt-1">{{ stats.pending_invoices }}</p>
                    </div>
                    <span class="w-9 h-9 rounded-[5px] bg-accent-soft text-accent inline-flex items-center justify-center shrink-0">
                        <AppIcon name="file" />
                    </span>
                </div>
                <p class="text-xs text-ink-muted mt-1">
                    {{ locale === 'ar' ? `المدفوعة: ${stats.paid_invoices}` : `Paid: ${stats.paid_invoices}` }}
                </p>
                <Link href="/finance?status=pending" class="text-xs text-primary hover:underline sm:mt-1 inline-flex items-center max-sm:min-h-9">
                    {{ locale === 'ar' ? 'مراجعة الفواتير' : 'Review invoices' }}
                </Link>
            </AppCard>

            <AppCard v-if="stats.active_coupons !== null">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-xs text-ink-muted">{{ locale === 'ar' ? 'كوبونات الخصم النشطة' : 'Active Coupons' }}</p>
                        <p class="text-xl sm:text-2xl font-bold text-primary-dark mt-1">{{ stats.active_coupons }}</p>
                    </div>
                    <span class="w-9 h-9 rounded-[5px] bg-primary-soft text-primary inline-flex items-center justify-center shrink-0">
                        <AppIcon name="tag" />
                    </span>
                </div>
                <p class="text-xs text-ink-muted mt-1">
                    {{ locale === 'ar' ? `مرات الاستخدام: ${stats.coupon_redemptions}` : `Redemptions: ${stats.coupon_redemptions}` }}
                </p>
                <Link href="/coupons" class="text-xs text-primary hover:underline sm:mt-1 inline-flex items-center max-sm:min-h-9">
                    {{ locale === 'ar' ? 'إدارة الكوبونات' : 'Manage coupons' }}
                </Link>
            </AppCard>
        </div>

        <!-- Educational Content Row (4 Cards for Admin/Content Manager, 2 Cards for Teacher) -->
        <div
            v-if="stats.total_content !== null"
            class="stat-grid grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4"
        >
            <AppCard>
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-xs text-ink-muted">{{ locale === 'ar' ? 'إجمالي الملفات' : 'Total Files' }}</p>
                        <p class="text-xl sm:text-2xl font-bold text-primary-dark mt-1">{{ stats.total_content }}</p>
                    </div>
                    <span class="w-9 h-9 rounded-[5px] bg-primary-soft text-primary inline-flex items-center justify-center shrink-0">
                        <AppIcon name="content" />
                    </span>
                </div>
                <p class="text-xs text-success mt-1">
                    {{ locale === 'ar' ? `المنشور: ${stats.published_content}` : `Published: ${stats.published_content}` }}
                </p>
                <Link href="/content" class="text-xs text-primary hover:underline sm:mt-1 inline-flex items-center max-sm:min-h-9">
                    {{ locale === 'ar' ? 'فتح المواد' : 'Open subjects' }}
                </Link>
            </AppCard>

            <AppCard>
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-xs text-ink-muted">{{ locale === 'ar' ? 'بانتظار الاعتماد' : 'Waiting for Approval' }}</p>
                        <p class="text-xl sm:text-2xl font-bold text-accent mt-1">{{ stats.in_review_content || 0 }}</p>
                    </div>
                    <span class="w-9 h-9 rounded-[5px] bg-accent-soft text-accent inline-flex items-center justify-center shrink-0">
                        <AppIcon name="clock" />
                    </span>
                </div>
                <p class="text-xs text-ink-muted mt-1">
                    {{ locale === 'ar'
                        ? `المسودات: ${stats.draft_content}`
                        : `Drafts: ${stats.draft_content}` }}
                </p>
                <Link href="/content/review" class="text-xs text-primary hover:underline sm:mt-1 inline-flex items-center max-sm:min-h-9">
                    {{ locale === 'ar' ? 'اعتماد الملفات' : 'Approve files' }}
                </Link>
            </AppCard>

            <AppCard>
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-xs text-ink-muted">{{ locale === 'ar' ? 'المواد الدراسية' : 'Subjects' }}</p>
                        <p class="text-xl sm:text-2xl font-bold text-primary-dark mt-1">{{ stats.total_curricula }}</p>
                    </div>
                    <span class="w-9 h-9 rounded-[5px] bg-primary-soft text-primary inline-flex items-center justify-center shrink-0">
                        <AppIcon name="edu" />
                    </span>
                </div>
                <p class="text-xs text-ink-muted mt-1">
                    {{ locale === 'ar'
                        ? `الوحدات: ${stats.total_units} · الدروس: ${stats.total_lessons}`
                        : `Units: ${stats.total_units} · Lessons: ${stats.total_lessons}` }}
                </p>
                <Link href="/content" class="text-xs text-primary hover:underline sm:mt-1 inline-flex items-center max-sm:min-h-9">
                    {{ locale === 'ar' ? 'فتح المواد' : 'Open subjects' }}
                </Link>
            </AppCard>

            <AppCard>
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-xs text-ink-muted">{{ locale === 'ar' ? 'جميع الملفات' : 'All Files' }}</p>
                        <p class="text-xl sm:text-2xl font-bold text-primary-dark mt-1">{{ stats.total_attachments }}</p>
                    </div>
                    <span class="w-9 h-9 rounded-[5px] bg-primary-soft text-primary inline-flex items-center justify-center shrink-0">
                        <AppIcon name="paperclip" />
                    </span>
                </div>
                <p class="text-xs text-ink-muted mt-1">
                    {{ locale === 'ar' ? 'ملفات PDF / Word / PowerPoint' : 'PDF / Word / PowerPoint files' }}
                </p>
                <Link href="/content/attachments" class="text-xs text-primary hover:underline sm:mt-1 inline-flex items-center max-sm:min-h-9">
                    {{ locale === 'ar' ? 'عرض الملفات' : 'View files' }}
                </Link>
            </AppCard>
        </div>

        <!-- Admin / Content Manager Daily Quick Actions -->
        <AppCard
            v-if="stats.total_content !== null && staffDailyActions.length"
            :title="locale === 'ar' ? 'الإجراءات اليومية' : 'Daily Quick Actions'"
            :subtitle="locale === 'ar' ? 'وصول سريع لأكثر المهام الإدارية استخداماً' : 'Quick access to your most frequent management tasks'"
        >
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3">
                <Link
                    v-for="action in staffDailyActions"
                    :key="action.href"
                    :href="action.href"
                    :class="[
                        'group flex max-sm:flex-col items-start gap-2 sm:gap-3 p-3 sm:p-3.5 rounded-[5px] border border-border bg-canvas hover:bg-surface-subtle transition',
                        action.tone === 'accent' ? 'hover:border-accent/40' : 'hover:border-primary/40',
                    ]"
                >
                    <span
                        :class="[
                            'w-9 h-9 rounded-[5px] inline-flex items-center justify-center shrink-0',
                            action.tone === 'accent' ? 'bg-accent-soft text-accent' : 'bg-primary-soft text-primary',
                        ]"
                    >
                        <AppIcon :name="action.icon" />
                    </span>
                    <div class="min-w-0">
                        <p
                            :class="[
                                'text-sm font-semibold text-ink transition',
                                action.tone === 'accent' ? 'group-hover:text-accent' : 'group-hover:text-primary',
                            ]"
                        >
                            {{ action.title }}
                        </p>
                        <p class="text-xs text-ink-muted mt-0.5 leading-relaxed">
                            {{ action.desc }}
                        </p>
                    </div>
                </Link>
            </div>
        </AppCard>

        <!-- Teacher Daily Quick Actions -->
        <AppCard
            v-if="stats.total_content === null"
            :title="locale === 'ar' ? 'الإجراءات اليومية' : 'Daily Quick Actions'"
            :subtitle="locale === 'ar' ? 'وصول سريع لأكثر الأقسام استخداماً في يومك الدراسي' : 'Quick access to the tools you use every day'"
        >
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3">
                <Link
                    href="/library"
                    class="group flex max-sm:flex-col items-start gap-2 sm:gap-3 p-3 sm:p-3.5 rounded-[5px] border border-border bg-canvas hover:bg-surface-subtle hover:border-primary/40 transition"
                >
                    <span class="w-9 h-9 rounded-[5px] bg-primary-soft text-primary inline-flex items-center justify-center shrink-0">
                        <AppIcon name="library" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-ink group-hover:text-primary transition">
                            {{ locale === 'ar' ? 'موادي' : 'My Subjects' }}
                        </p>
                        <p class="text-xs text-ink-muted mt-0.5 leading-relaxed">
                            {{ locale === 'ar' ? 'تحاضير، أوراق عمل وعروض' : 'Lessons, worksheets & slides' }}
                        </p>
                    </div>
                </Link>

                <Link
                    href="/courses"
                    class="group flex max-sm:flex-col items-start gap-2 sm:gap-3 p-3 sm:p-3.5 rounded-[5px] border border-border bg-canvas hover:bg-surface-subtle hover:border-accent/40 transition"
                >
                    <span class="w-9 h-9 rounded-[5px] bg-accent-soft text-accent inline-flex items-center justify-center shrink-0">
                        <AppIcon name="course" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-ink group-hover:text-accent transition">
                            {{ locale === 'ar' ? 'التطوير المهني' : 'Professional Development' }}
                        </p>
                        <p class="text-xs text-ink-muted mt-0.5 leading-relaxed">
                            {{ locale === 'ar' ? 'متابعة الدروس وتتبع إنجازك' : 'Watch lessons & track progress' }}
                        </p>
                    </div>
                </Link>

                <Link
                    href="/library/bookmarks"
                    class="group flex max-sm:flex-col items-start gap-2 sm:gap-3 p-3 sm:p-3.5 rounded-[5px] border border-border bg-canvas hover:bg-surface-subtle hover:border-accent/40 transition"
                >
                    <span class="w-9 h-9 rounded-[5px] bg-accent-soft text-accent inline-flex items-center justify-center shrink-0">
                        <AppIcon name="bookmark" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-ink group-hover:text-accent transition">
                            {{ locale === 'ar' ? 'المفضلة' : 'Favorites' }}
                        </p>
                        <p class="text-xs text-ink-muted mt-0.5 leading-relaxed">
                            {{ locale === 'ar' ? 'ملفاتك المختارة' : 'Quick access to saved items' }}
                        </p>
                    </div>
                </Link>

                <Link
                    href="/subscriptions"
                    class="group flex max-sm:flex-col items-start gap-2 sm:gap-3 p-3 sm:p-3.5 rounded-[5px] border border-border bg-canvas hover:bg-surface-subtle hover:border-primary/40 transition"
                >
                    <span class="w-9 h-9 rounded-[5px] bg-primary-soft text-primary inline-flex items-center justify-center shrink-0">
                        <AppIcon name="billing" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-ink group-hover:text-primary transition">
                            {{ locale === 'ar' ? 'إدارة اشتراكي' : 'My Subscription' }}
                        </p>
                        <p class="text-xs text-ink-muted mt-0.5 leading-relaxed">
                            {{ locale === 'ar' ? 'الباقات وحالة الاشتراك' : 'Plans & subscription status' }}
                        </p>
                    </div>
                </Link>
            </div>
        </AppCard>

        <!-- Recent Activity Feed -->
        <AppCard
            :title="locale === 'ar' ? 'آخر العمليات' : 'Recent Activity'"
            :subtitle="locale === 'ar' ? 'متابعة سريعة لأحدث الأحداث والنشاطات في المنصة' : 'Quick overview of the latest platform activity'"
            :padding="false"
        >
            <template #header>
                <Link
                    v-if="canViewAllLogs"
                    href="/activity-logs"
                    class="text-xs font-medium text-primary hover:underline whitespace-nowrap shrink-0"
                >
                    {{ locale === 'ar' ? 'السجل الكامل ←' : 'Full Log →' }}
                </Link>
            </template>

            <!-- Clean Full-Width Filter Tabs Row (Mobile-Friendly) -->
            <div class="px-4 sm:px-5 py-2.5 border-b border-border-subtle bg-surface-subtle/40 flex items-center gap-1.5 overflow-x-auto">
                <button
                    v-for="tab in filterTabs"
                    :key="tab.key"
                    type="button"
                    @click="selectedCategory = tab.key"
                    :class="[
                        'px-3 py-1 max-sm:min-h-9 rounded-[5px] text-xs whitespace-nowrap transition cursor-pointer shrink-0',
                        selectedCategory === tab.key
                            ? 'bg-primary text-white font-medium'
                            : 'text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                    ]"
                >
                    {{ tab.label }}
                </button>
            </div>

            <div v-if="filteredLogs.length" class="divide-y divide-border-subtle">
                <div
                    v-for="log in filteredLogs"
                    :key="log.id"
                    class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 hover:bg-canvas/60 transition"
                >
                    <div class="flex items-start gap-3 min-w-0">
                        <span :class="['w-2 h-2 rounded-full mt-2 shrink-0', categoryMeta(log.category, locale).dot]" />
                        <div class="min-w-0 space-y-1">
                            <p class="text-sm text-ink leading-snug">
                                {{ formatDescription(log, locale) }}
                            </p>
                            <div class="flex flex-wrap items-center gap-2 text-xs text-ink-muted">
                                <AppBadge :variant="categoryMeta(log.category, locale).variant">
                                    {{ categoryMeta(log.category, locale).label }}
                                </AppBadge>
                                <span v-if="log.actor?.name">
                                    {{ locale === 'ar' ? 'بواسطة:' : 'By:' }}
                                    <strong class="font-medium text-ink-secondary">{{ log.actor.name }}</strong>
                                </span>
                            </div>
                        </div>
                    </div>

                    <time
                        :datetime="log.created_at"
                        :title="new Date(log.created_at).toLocaleString()"
                        class="text-xs text-ink-muted shrink-0 ps-5 sm:ps-0"
                    >
                        {{ relativeTime(log.created_at, locale) }}
                    </time>
                </div>
            </div>

            <div v-else class="px-5 py-8 text-center text-sm text-ink-muted">
                {{ locale === 'ar' ? 'لا توجد عمليات مسجلة في هذا التصنيف حالياً.' : 'No activity recorded in this category yet.' }}
            </div>
        </AppCard>
    </AppLayout>
</template>
