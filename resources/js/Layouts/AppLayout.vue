<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { Menu, X } from 'lucide-vue-next';
import { useLocale } from '../composables/useLocale';
import BrandLogo from '../Components/UI/BrandLogo.vue';
import ThemeLocaleControls from '../Components/UI/ThemeLocaleControls.vue';
import NotificationBell from '../Components/UI/NotificationBell.vue';
import AppAlert from '../Components/UI/AppAlert.vue';
import AppBadge from '../Components/UI/AppBadge.vue';
import AppButton from '../Components/UI/AppButton.vue';
import AppIcon from '../Components/UI/AppIcon.vue';

defineProps({
    title: {
        type: String,
        default: '',
    },
});

const page = usePage();
const { locale } = useLocale();
const mobileOpen = ref(false);
const menuBtnRef = ref(null);
const closeBtnRef = ref(null);
const logoutForm = useForm({});

const openMobileDrawer = async () => {
    mobileOpen.value = true;
    await nextTick();
    closeBtnRef.value?.focus();
};

const closeMobileDrawer = (returnFocus = true) => {
    if (!mobileOpen.value) return;
    mobileOpen.value = false;
    if (returnFocus) {
        nextTick(() => menuBtnRef.value?.focus());
    }
};

watch(mobileOpen, (val) => {
    if (typeof document !== 'undefined') {
        document.body.style.overflow = val ? 'hidden' : '';
    }
});

const onGlobalKeydown = (e) => {
    if (e.key === 'Escape' && mobileOpen.value) {
        closeMobileDrawer(true);
    }
};

onMounted(() => {
    document.addEventListener('keydown', onGlobalKeydown);
});

onUnmounted(() => {
    document.removeEventListener('keydown', onGlobalKeydown);
    if (typeof document !== 'undefined') {
        document.body.style.overflow = '';
    }
});

const STORAGE_KEY = 'cmptch_sidebar_open_group';

const loadInitialOpenKey = () => {
    try {
        return localStorage.getItem(STORAGE_KEY) || '';
    } catch {
        return '';
    }
};

const openGroupKey = ref(loadInitialOpenKey());

const closeAllGroups = () => {
    openGroupKey.value = '';
    try {
        localStorage.setItem(STORAGE_KEY, '');
    } catch {
        // Storage unavailable
    }
};

watch(
    () => page.url,
    (url) => {
        mobileOpen.value = false;
        if (url.split('?')[0] === '/dashboard') {
            closeAllGroups();
        }
    },
    { immediate: true },
);

const isGroupOpen = (key) => openGroupKey.value === key;

const toggleGroup = (key) => {
    openGroupKey.value = openGroupKey.value === key ? '' : key;
    try {
        localStorage.setItem(STORAGE_KEY, openGroupKey.value);
    } catch {
        // Storage unavailable
    }
};

const user = computed(() => page.props.auth?.user);
const perms = computed(() => user.value?.permissions || []);
const can = (perm) => perms.value.includes(perm);

const localizedRoleName = computed(() => {
    if (!user.value?.role) return '';
    return locale.value === 'ar' ? user.value.role.name_ar : user.value.role.name_en;
});

const isNameSameAsRole = computed(() => {
    if (!user.value?.role) return false;
    return user.value.name === user.value.role.name_ar || user.value.name === user.value.role.name_en;
});

const displayUserName = computed(() => {
    if (!user.value) return '';
    return isNameSameAsRole.value ? localizedRoleName.value : user.value.name;
});

const sidebarGroups = computed(() => {
    const isAr = locale.value === 'ar';

    const isContentStaff = can('content.view') || can('curriculum.manage') || can('edu_settings.manage');

    const groups = [
        {
            key: 'teacherLibrary',
            icon: 'library',
            label: isAr ? 'المكتبة التعليمية' : 'Educational Library',
            items: [
                { href: '/library', label: isAr ? 'تصفح المناهج والمحتوى' : 'Browse Library', show: !isContentStaff },
                { href: '/library/bookmarks', label: isAr ? 'محفوظاتي' : 'My Bookmarks', show: !isContentStaff },
                { href: '/my-review', label: isAr ? 'شاركنا رأيك' : 'Share Your Review', show: !isContentStaff },
            ],
        },
        {
            key: 'contentMgmt',
            icon: 'content',
            label: isAr ? 'إدارة المناهج والمحتوى' : 'Curricula & Content',
            items: [
                { href: '/content', label: isAr ? 'المناهج والمحتوى' : 'Curricula & Content', show: can('content.view') },
                { href: '/content/attachments', label: isAr ? 'مكتبة المرفقات' : 'Attachments Library', show: can('content.view') },
            ],
        },
        {
            key: 'professionalCourse',
            icon: 'course',
            label: isAr ? 'الدورة المهنية' : 'Professional Course',
            items: [
                { href: '/courses', label: isAr ? 'تصفح الدورة المهنية' : 'Browse Courses', show: !isContentStaff },
                { href: '/courses-management', label: isAr ? 'إدارة الدورة المهنية' : 'Manage Courses', show: can('content.view') },
            ],
        },
        {
            key: 'eduSettings',
            icon: 'edu',
            label: isAr ? 'الإعدادات التعليمية' : 'Educational Settings',
            items: [
                { href: '/edu/setup', label: isAr ? 'نظرة عامة (الكل)' : 'Overview (All)', show: can('edu_settings.manage') },
                { href: '/edu/setup?section=stages', label: isAr ? 'المراحل والصفوف' : 'Stages & Grades', show: can('edu_settings.manage') },
                { href: '/edu/setup?section=tracks', label: isAr ? 'المسارات والتخصصات' : 'Tracks & Specialties', show: can('edu_settings.manage') },
                { href: '/edu/setup?section=subjects', label: isAr ? 'المواد الدراسية' : 'Subjects', show: can('edu_settings.manage') },
                { href: '/edu/setup?section=taxonomies', label: isAr ? 'أنواع المحتوى والأسئلة' : 'Content & Question Types', show: can('edu_settings.manage') },
            ],
        },
        {
            key: 'billing',
            icon: 'billing',
            label:
                can('finance.view')
                    ? (isAr ? 'إدارة المالية والاشتراكات' : 'Finance & Subscriptions')
                    : (isAr ? 'إدارة الاشتراكات' : 'Subscriptions'),
            items: [
                { href: '/finance', label: isAr ? 'المالية والفواتير' : 'Finance & Invoices', show: can('finance.view') },
                { href: '/subscriptions', label: isAr ? 'الاشتراكات والباقات' : 'Subscriptions & Plans', show: true },
                { href: '/subscriptions/history', label: isAr ? 'سجل الاشتراكات' : 'Subscriptions History', show: true },
                { href: '/coupons', label: isAr ? 'كوبونات الخصم' : 'Discount Coupons', show: can('coupons.view') },
            ],
        },
        {
            key: 'usersSecurity',
            icon: 'users',
            label: isAr ? 'إدارة المستخدمين والأجهزة' : 'Users & Devices',
            items: [
                { href: '/users', label: isAr ? 'إدارة المستخدمين' : 'Users', show: can('users.view') },
                { href: '/roles', label: isAr ? 'الأدوار والصلاحيات' : 'Roles & Permissions', show: can('roles.view') },
                { href: '/devices', label: isAr ? 'إدارة الأجهزة' : 'Devices', show: can('devices.view') },
                { href: '/activity-logs', label: isAr ? 'سجل العمليات' : 'Activity Logs', show: can('activity_logs.view') },
            ],
        },
        {
            key: 'siteManagement',
            icon: 'site',
            label: isAr ? 'إدارة الموقع' : 'Site Management',
            items: [
                { href: '/landing-management', label: isAr ? 'إدارة الصفحة الرئيسية' : 'Landing Page', show: can('landing.manage') },
                { href: '/news-management', label: isAr ? 'إدارة أخبار الموقع' : 'Manage Site News', show: can('news.view') },
                { href: '/reviews-management', label: isAr ? 'آراء المعلمين' : 'Teacher Reviews', show: can('landing.manage') },
                { href: '/payment-gateways', label: isAr ? 'إدارة بوابة الدفع' : 'Payment Gateways', show: can('payments.manage') },
                { href: '/notifications-management', label: isAr ? 'إدارة الإشعارات' : 'Notifications Management', show: can('notifications.manage') },
                { href: '/api-docs', label: isAr ? 'دليل ونسخ الـ API' : 'API Reference & Copy', show: can('landing.manage') },
            ],
        },
        {
            key: 'account',
            icon: 'settings',
            label: isAr ? 'الحساب والإعدادات' : 'Account & Settings',
            items: [
                { href: '/profile', label: isAr ? 'الملف الشخصي والأمان' : 'Profile & Security', show: true },
            ],
        },
    ];

    return groups
        .map((group) => ({
            ...group,
            items: group.items.filter((i) => i.show),
        }))
        .filter((group) => group.items.length > 0);
});

const isActive = (href) => {
    const fullUrl = page.url;
    if (href.includes('?')) {
        return fullUrl === href;
    }
    const cleanUrl = fullUrl.split('?')[0];
    if (href === '/edu/setup') {
        return fullUrl === '/edu/setup';
    }
    if (href === '/content') {
        return cleanUrl === '/content' || /^\/content\/\d+/.test(cleanUrl);
    }
    if (href === '/library') {
        return cleanUrl === '/library' || cleanUrl.startsWith('/library/content/');
    }
    return cleanUrl === href || (href !== '/' && cleanUrl.startsWith(href + '/'));
};
const groupHasActive = (group) => group.items.some((item) => isActive(item.href));

const logout = () => logoutForm.post('/logout');
</script>

<template>
    <div class="min-h-screen bg-canvas flex flex-col">
        <!-- Header -->
        <header class="sticky top-0 z-30 bg-surface/95 backdrop-blur border-b border-border">
            <div class="max-w-7xl mx-auto px-2.5 sm:px-6 h-16 flex items-center justify-between gap-1.5 sm:gap-4">
                <div class="flex items-center gap-1.5 sm:gap-3 min-w-0">
                    <button
                        ref="menuBtnRef"
                        type="button"
                        @click="mobileOpen ? closeMobileDrawer(false) : openMobileDrawer()"
                        :aria-expanded="mobileOpen"
                        aria-controls="mobile-nav-drawer"
                        class="lg:hidden h-10 w-10 inline-flex items-center justify-center rounded-[5px] border border-border text-ink-secondary hover:text-ink hover:bg-surface-subtle cursor-pointer shrink-0"
                        :aria-label="locale === 'ar' ? 'فتح القائمة الجانبية' : 'Open navigation menu'"
                    >
                        <Menu class="w-5 h-5" :stroke-width="1.75" />
                    </button>
                    <Link href="/dashboard" class="min-w-0">
                        <BrandLogo size="sm" />
                    </Link>
                </div>

                <div class="flex items-center gap-1 sm:gap-1.5 shrink-0">
                    <NotificationBell v-if="user" />
                    <ThemeLocaleControls />
                    <Link
                        v-if="user"
                        href="/profile"
                        class="hidden md:inline-flex items-center gap-2 h-8 px-3 rounded-[5px] border border-border bg-surface text-xs font-medium text-ink hover:bg-surface-subtle transition"
                    >
                        <span>{{ displayUserName }}</span>
                        <AppBadge v-if="user.role && !isNameSameAsRole" variant="primary">
                            {{ localizedRoleName }}
                        </AppBadge>
                    </Link>
                    <button
                        type="button"
                        @click="logout"
                        :disabled="logoutForm.processing"
                        :title="locale === 'ar' ? 'خروج' : 'Log out'"
                        :aria-label="locale === 'ar' ? 'خروج' : 'Log out'"
                        class="h-9 w-9 sm:h-8 sm:w-auto sm:px-3 inline-flex items-center justify-center gap-1.5 rounded-[5px] border border-border bg-surface text-xs font-medium text-ink hover:bg-surface-subtle transition disabled:opacity-50 cursor-pointer shrink-0"
                    >
                        <AppIcon name="logout" size="w-4 h-4 sm:w-3.5 sm:h-3.5" class="text-ink-muted" />
                        <span class="hidden sm:inline">{{ locale === 'ar' ? 'خروج' : 'Log out' }}</span>
                    </button>
                </div>
            </div>
        </header>

        <!-- Fixed Mobile Navigation Drawer (Accessible, Scroll-Locked, RTL/LTR Aware) -->
        <Teleport to="body">
            <div
                v-if="mobileOpen"
                id="mobile-nav-drawer"
                role="dialog"
                aria-modal="true"
                :aria-label="locale === 'ar' ? 'القائمة الرئيسية' : 'Main Navigation'"
                class="fixed inset-0 z-50 lg:hidden flex"
            >
                <!-- Backdrop -->
                <div
                    class="fixed inset-0 bg-black/55 backdrop-blur-[1px]"
                    aria-hidden="true"
                    @click="closeMobileDrawer(true)"
                />

                <!-- Slide-over Panel -->
                <div class="relative z-10 flex flex-col w-[min(86vw,320px)] max-w-full h-[100dvh] bg-surface border-e border-border shadow-xl">
                    <!-- Drawer Header -->
                    <div class="px-4 h-16 border-b border-border flex items-center justify-between gap-2 shrink-0">
                        <Link href="/dashboard" @click="closeMobileDrawer(false)">
                            <BrandLogo size="sm" />
                        </Link>
                        <button
                            ref="closeBtnRef"
                            type="button"
                            @click="closeMobileDrawer(true)"
                            class="h-11 w-11 inline-flex items-center justify-center rounded-[5px] border border-border text-ink-secondary hover:text-ink hover:bg-surface-subtle cursor-pointer shrink-0"
                            :aria-label="locale === 'ar' ? 'إغلاق القائمة' : 'Close menu'"
                        >
                            <X class="w-5 h-5" :stroke-width="1.75" />
                        </button>
                    </div>

                    <!-- User Summary Strip -->
                    <Link
                        v-if="user"
                        href="/profile"
                        @click="closeMobileDrawer(false)"
                        class="px-4 py-3 border-b border-border-subtle bg-surface-subtle/50 flex items-center justify-between gap-2 hover:bg-surface-subtle transition shrink-0"
                    >
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-ink truncate">{{ displayUserName }}</p>
                            <p class="text-xs text-ink-muted truncate" dir="ltr">{{ user.email }}</p>
                        </div>
                        <AppBadge v-if="user.role && !isNameSameAsRole" variant="primary" class="shrink-0">
                            {{ localizedRoleName }}
                        </AppBadge>
                    </Link>

                    <!-- Scrollable Nav List -->
                    <nav class="flex-1 overflow-y-auto p-3 space-y-1.5">
                        <Link
                            href="/dashboard"
                            @click="closeMobileDrawer(false); closeAllGroups()"
                            :class="[
                                'flex items-center gap-2.5 w-full min-h-[44px] px-3 py-2.5 text-sm rounded-[5px] transition-colors duration-150 text-start',
                                isActive('/dashboard')
                                    ? 'bg-primary-soft text-primary-dark font-semibold'
                                    : 'text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                            ]"
                        >
                            <AppIcon name="dashboard" size="w-4 h-4" />
                            <span>{{ locale === 'ar' ? 'لوحة التحكم' : 'Dashboard' }}</span>
                        </Link>

                        <div
                            v-for="group in sidebarGroups"
                            :key="group.key"
                            class="pt-1.5 border-t border-border-subtle"
                        >
                            <button
                                type="button"
                                @click="toggleGroup(group.key)"
                                :aria-expanded="isGroupOpen(group.key)"
                                :class="[
                                    'w-full min-h-[44px] flex items-center justify-between gap-2 px-3 py-2.5 text-xs font-semibold rounded-[5px] transition-colors duration-150 cursor-pointer text-start',
                                    groupHasActive(group) && !isGroupOpen(group.key)
                                        ? 'bg-primary-soft text-primary-dark'
                                        : 'text-ink-secondary hover:text-ink hover:bg-surface-subtle',
                                ]"
                            >
                                <span class="flex items-center gap-2.5 min-w-0">
                                    <AppIcon :name="group.icon" size="w-4 h-4" class="opacity-85 shrink-0" />
                                    <span class="truncate">{{ group.label }}</span>
                                </span>
                                <AppIcon
                                    name="chevronDown"
                                    size="w-4 h-4"
                                    :class="['transition-transform duration-200 shrink-0', isGroupOpen(group.key) ? 'rotate-180' : '']"
                                />
                            </button>

                            <div v-show="isGroupOpen(group.key)" class="mt-1 space-y-1 ps-2.5 border-s border-border-subtle ms-3">
                                <Link
                                    v-for="item in group.items"
                                    :key="item.href"
                                    :href="item.href"
                                    @click="closeMobileDrawer(false)"
                                    :class="[
                                        'flex items-center w-full min-h-[44px] px-3 py-2 text-sm rounded-[5px] transition-colors duration-150 text-start',
                                        isActive(item.href)
                                            ? 'bg-primary-soft text-primary-dark font-semibold'
                                            : 'text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                                    ]"
                                >
                                    {{ item.label }}
                                </Link>
                            </div>
                        </div>
                    </nav>

                    <!-- Drawer Footer -->
                    <div class="p-3 border-t border-border shrink-0">
                        <button
                            type="button"
                            @click="closeMobileDrawer(false); logout()"
                            :disabled="logoutForm.processing"
                            class="w-full min-h-[44px] px-3 inline-flex items-center justify-center gap-2 rounded-[5px] border border-border bg-surface text-sm font-medium text-ink hover:bg-surface-subtle transition disabled:opacity-50 cursor-pointer"
                        >
                            <AppIcon name="logout" size="w-4 h-4" class="text-ink-muted" />
                            <span>{{ locale === 'ar' ? 'تسجيل الخروج' : 'Log out' }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- Body -->
        <div class="max-w-7xl w-full mx-auto px-3 sm:px-6 py-4 sm:py-6 flex-1 grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-6 items-start">
            <!-- Desktop Sidebar -->
            <aside class="hidden lg:block lg:col-span-3 lg:sticky lg:top-22">
                <nav class="bg-surface border border-border rounded-[5px] p-1.5 space-y-1">
                    <!-- Dashboard Link -->
                    <Link
                        href="/dashboard"
                        @click="closeAllGroups()"
                        :class="[
                            'flex items-center gap-2.5 w-full px-3 py-2 text-sm rounded-[5px] transition-colors duration-150 text-start',
                            isActive('/dashboard')
                                ? 'bg-primary-soft text-primary-dark font-medium'
                                : 'text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                        ]"
                    >
                        <AppIcon name="dashboard" size="w-4 h-4" />
                        <span>{{ locale === 'ar' ? 'لوحة التحكم' : 'Dashboard' }}</span>
                    </Link>

                    <!-- Collapsible Logical Sections -->
                    <div
                        v-for="group in sidebarGroups"
                        :key="group.key"
                        class="pt-1 border-t border-border-subtle"
                    >
                        <button
                            type="button"
                            @click="toggleGroup(group.key)"
                            :aria-expanded="isGroupOpen(group.key)"
                            :class="[
                                'w-full flex items-center justify-between gap-2 px-3 py-2 text-xs font-semibold rounded-[5px] transition-colors duration-150 cursor-pointer text-start focus:outline-none',
                                groupHasActive(group) && !isGroupOpen(group.key)
                                    ? 'bg-primary-soft text-primary-dark'
                                    : 'text-ink-muted hover:text-ink hover:bg-surface-subtle',
                            ]"
                        >
                            <span class="flex items-center gap-2 min-w-0">
                                <AppIcon :name="group.icon" size="w-4 h-4" class="opacity-80" />
                                <span class="truncate">{{ group.label }}</span>
                            </span>
                            <AppIcon
                                name="chevronDown"
                                size="w-3.5 h-3.5"
                                :class="['transition-transform duration-200', isGroupOpen(group.key) ? 'rotate-180' : '']"
                            />
                        </button>

                        <div v-show="isGroupOpen(group.key)" class="mt-0.5 space-y-0.5 ps-2 border-s border-border-subtle ms-2.5">
                            <Link
                                v-for="item in group.items"
                                :key="item.href"
                                :href="item.href"
                                :class="[
                                    'block w-full px-3 py-1.5 text-sm rounded-[5px] transition-colors duration-150 text-start',
                                    isActive(item.href)
                                        ? 'bg-primary-soft text-primary-dark font-medium'
                                        : 'text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                                ]"
                            >
                                {{ item.label }}
                            </Link>
                        </div>
                    </div>
                </nav>
            </aside>

            <!-- Main -->
            <main class="lg:col-span-9 space-y-4 sm:space-y-5 min-w-0">
                <AppAlert v-if="page.props.flash?.success" variant="success">
                    {{ page.props.flash.success }}
                </AppAlert>
                <AppAlert v-if="page.props.flash?.error" variant="danger">
                    {{ page.props.flash.error }}
                </AppAlert>

                <div v-if="title" class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <h1 class="text-lg sm:text-xl font-bold text-primary-dark leading-snug break-words">{{ title }}</h1>
                    <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2">
                        <slot name="actions" />
                    </div>
                </div>

                <slot />
            </main>
        </div>
    </div>
</template>
