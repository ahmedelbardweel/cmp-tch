<script>
const visited = { any: false };
</script>

<script setup>
import Unfold from '../Components/UI/Unfold.vue';
import { computed, defineAsyncComponent, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, Compass, GripVertical, Menu, Pencil, RotateCcw, X } from 'lucide-vue-next';
import { barClass } from '../utils/topBar';
import { useLocale } from '../composables/useLocale';
import BrandLogo from '../Components/UI/BrandLogo.vue';
import ThemeToggle from '../Components/UI/ThemeToggle.vue';
import NotificationBell from '../Components/UI/NotificationBell.vue';
import AskGender from '../Components/Content/AskGender.vue';
import SubjectLinks from '../Components/Content/SubjectLinks.vue';
import FreeNotice from '../Components/Content/FreeNotice.vue';
import AppAlert from '../Components/UI/AppAlert.vue';
import BackButton from '../Components/UI/BackButton.vue';
import AppBadge from '../Components/UI/AppBadge.vue';
import AppIcon from '../Components/UI/AppIcon.vue';
import AccountMenu from '../Components/UI/AccountMenu.vue';
import UserAvatar from '../Components/UI/UserAvatar.vue';
import QuickAdd from '../Components/UI/QuickAdd.vue';
import SiteSearch from '../Components/UI/SiteSearch.vue';
import SuccessToast from '../Components/UI/SuccessToast.vue';
import { pageIcon } from '../utils/pageIcons';
import { canExplain, explainPage, isOffered, restartTour, tour } from '../utils/tours';

// Loaded only when the tour is open
const PageTour = defineAsyncComponent(() => import('../Components/UI/PageTour.vue'));

defineProps({
    title: {
        type: String,
        default: '',
    },
    // The icon beside the title, when it is not the usual one of the page
    icon: {
        type: String,
        default: '',
    },
    // One line under the title, only for a fact the page does not show
    intro: {
        type: String,
        default: '',
    },
    // The page above this one: { href, label }
    back: {
        type: Object,
        default: null,
    },
});

const page = usePage();
// The first page comes in with the side menu; the next ones come in alone and quicker
const entering = visited.any;
visited.any = true;
const bar = barClass();

// A refused action must be seen even when the person has scrolled down
const errorBox = ref(null);
watch(() => page.props.flash, (flash) => {
    if (flash?.error) nextTick(() => errorBox.value?.scrollIntoView({ block: 'center' }));
});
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
// Shown on a closed group so the count is never hidden
const groupBadge = (group) => group.items.reduce((n, item) => n + (item.badge || 0), 0);

// The menu moves only when the person opens it, not each time a page loads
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
    if (locale.value === 'ar' && user.value.role.slug === 'teacher' && user.value.gender === 'female') return 'معلمة';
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

// A teacher has few pages, so each one is a direct link. What belongs to the account is under the photo in the header.
const isTeacher = computed(() => user.value?.role?.slug === 'teacher' && !can('content.view'));
// A long list would push the rest of the menu away; the page of all subjects is the link above it
const menuSubjects = computed(() => (page.props.teacherMenu?.subjects || []).slice(0, 8));
const openSubject = computed(() => {
    const id = Number(new URLSearchParams(page.url.split('?')[1]).get('curriculum_id'));
    return menuSubjects.value.some((row) => row.curriculum_id === id) ? id : null;
});
const teacherLinks = computed(() => {
    if (!isTeacher.value) return [];
    const isAr = locale.value === 'ar';
    return [
        { href: '/courses', icon: 'course', label: isAr ? 'الرخصة المهنية' : 'Professional Licence' },
        { href: '/library', icon: 'library', label: isAr ? 'مقرراتي' : 'My Subjects', subjects: menuSubjects.value, divided: true },
        ...(page.props.storeOpen ? [{ href: '/store', icon: 'store', label: isAr ? 'المتجر' : 'Store', divided: true }] : []),
    ];
});
const accountLinks = computed(() => {
    if (!isTeacher.value) return [];
    const isAr = locale.value === 'ar';
    return [
        { href: '/profile', icon: 'account', label: isAr ? 'حسابي' : 'My Account' },
        { href: '/subscriptions', icon: 'billing', label: isAr ? 'اشتراكي' : 'My Subscription' },
        ...(page.props.storeOpen || page.props.teacherMenu?.has_purchases ? [{ href: '/my-purchases', icon: 'file', label: isAr ? 'مشترياتي' : 'My Purchases' }] : []),
        { href: '/my-review', icon: 'news', label: isAr ? 'شاركنا رأيك' : 'Share Your Review' },
    ];
});

const showTour = computed(() => Boolean(tour.mode) || isOffered(page));

const sidebarGroups = computed(() => {
    if (isTeacher.value) return [];
    const isAr = locale.value === 'ar';

    const isContentStaff = can('content.view') || can('curriculum.manage') || can('edu_settings.manage');

    // In the order of daily work. A group with one page is shown as a direct link.
    const groups = [
        {
            key: 'teacherLibrary',
            icon: 'library',
            label: isAr ? 'مقرراتي' : 'My Subjects',
            items: [
                { href: '/library', label: isAr ? 'مقرراتي وملفاتها' : 'My Subjects & Files', show: !isContentStaff },
                { href: '/courses', label: isAr ? 'الرخصة المهنية' : 'Professional Licence', show: !isContentStaff },
                { href: '/my-review', label: isAr ? 'شاركنا رأيك' : 'Share Your Review', show: !isContentStaff },
                { href: '/store', label: isAr ? 'المتجر' : 'Store', show: !isContentStaff && page.props.storeOpen },
                { href: '/my-purchases', label: isAr ? 'مشترياتي' : 'My Purchases', show: !isContentStaff },
            ],
        },
        {
            key: 'contentMgmt',
            icon: 'content',
            label: isAr ? 'المواد والمحتوى' : 'Subjects & Content',
            items: [
                { href: '/content', label: isAr ? 'المواد والمحتوى' : 'Subjects & Content', show: can('content.view') },
                { href: '/content/attachments', label: isAr ? 'كل الملفات' : 'All Files', show: can('content.view') },
                { href: '/edu/setup', label: isAr ? 'الصفوف والخدمات' : 'Grades & Services', show: can('edu_settings.manage') },
                { href: '/curriculum/years', label: isAr ? 'الأعوام والفصول' : 'Years & Semesters', show: can('curriculum.manage') },
            ],
        },
        {
            key: 'professionalCourse',
            icon: 'course',
            label: isAr ? 'الرخصة المهنية' : 'Professional Licence',
            items: [
                { href: '/courses-management', label: isAr ? 'الرخصة المهنية' : 'Professional Licence', show: can('content.view') },
            ],
        },
        {
            key: 'visits',
            icon: 'chart',
            label: isAr ? 'الزيارات' : 'Visits',
            items: [{ href: '/visits', label: isAr ? 'الزيارات' : 'Visits', show: can('users.view') }],
        },
        {
            key: 'billing',
            icon: 'billing',
            label: can('finance.view')
                ? (isAr ? 'الاشتراكات والمالية' : 'Subscriptions & Finance')
                : (isAr ? 'الاشتراكات' : 'Subscriptions'),
            items: [
                { href: '/subscriptions', label: isAr ? 'الباقات' : 'Plans', show: true },
                { href: '/subscriptions/history', label: isAr ? 'المشتركون' : 'Subscribers', show: true },
                { href: '/coupons', label: isAr ? 'كوبونات الخصم' : 'Coupons', show: can('coupons.view') },
                { href: '/finance', label: isAr ? 'الفواتير والإيرادات' : 'Invoices & Revenue', show: can('finance.view') },
                { href: '/payment-gateways', label: isAr ? 'بوابة الدفع' : 'Payment Gateway', show: can('payments.manage') },
            ],
        },
        {
            key: 'usersSecurity',
            icon: 'users',
            label: isAr ? 'المستخدمون والصلاحيات' : 'Users & Permissions',
            items: [
                // One page with two tabs
                { href: can('users.view') ? '/users' : '/devices', label: isAr ? 'المستخدمون والأجهزة' : 'Users & Devices', show: can('users.view') || can('devices.view') },
                { href: '/roles', label: isAr ? 'الأدوار والصلاحيات' : 'Roles & Permissions', show: can('roles.view') },
                { href: '/activity-logs', label: isAr ? 'سجل العمليات' : 'Activity Log', show: can('activity_logs.view') },
            ],
        },
        {
            key: 'communication',
            icon: 'message',
            label: isAr ? 'التواصل مع المعلمين' : 'Communication',
            items: [
                { href: '/contact-messages', label: isAr ? 'رسائل التواصل' : 'Contact Messages', show: can('landing.manage') },
                { href: '/notifications-management', label: isAr ? 'الإشعارات' : 'Notifications', show: can('notifications.manage') },
                { href: '/reviews-management', label: isAr ? 'آراء المعلمين' : 'Teacher Reviews', show: can('landing.manage') },
            ],
        },
        {
            key: 'store',
            icon: 'store',
            label: isAr ? 'المتجر' : 'Store',
            items: [
                { href: '/store-management', label: isAr ? 'المنتجات' : 'Products', show: can('landing.manage') },
                { href: '/store-orders', label: isAr ? 'الطلبات' : 'Orders', show: can('landing.manage') },
            ],
        },
        {
            key: 'siteManagement',
            icon: 'settings',
            label: isAr ? 'إعدادات الموقع' : 'Site Settings',
            items: [
                { href: '/landing-management', label: isAr ? 'الصفحة الرئيسية' : 'Home Page', show: can('landing.manage') },
                { href: '/system/store', label: isAr ? 'تفعيل المتجر' : 'Store Status', show: page.props.auth?.user?.role?.slug === 'admin' },
                { href: '/system/google', label: isAr ? 'الدخول بجوجل' : 'Google Sign-in', show: page.props.auth?.user?.role?.slug === 'admin' },
                { href: '/system/update', label: isAr ? 'تحديث الموقع' : 'Site Update', show: page.props.auth?.user?.role?.slug === 'admin' },
                { href: '/api-docs', label: isAr ? 'دليل المبرمجين (API)' : 'API Reference', show: can('landing.manage') },
            ],
        },
        {
            key: 'account',
            icon: 'account',
            label: isAr ? 'حسابي' : 'My Account',
            items: [{ href: '/profile', label: isAr ? 'حسابي' : 'My Account', show: true }],
        },
    ];

    const visible = groups
        .map((group) => ({
            ...group,
            items: group.items.filter((i) => i.show),
        }))
        .filter((group) => group.items.length > 0);

    // A section added after the person arranged the menu takes its usual place, not the end
    const order = (isEditingSidebar.value ? draftOrder.value : savedOrder.value).filter((key) => visible.some((group) => group.key === key));
    if (!order.length) return visible;
    visible.forEach((group, n) => {
        if (!order.includes(group.key)) order.splice(n ? order.indexOf(visible[n - 1].key) + 1 : 0, 0, group.key);
    });

    return order.map((key) => visible.find((group) => group.key === key));
});

// The pages the search box can open are the ones in this person's menu
const searchPages = computed(() => [
    ...teacherLinks.value,
    ...accountLinks.value,
    ...sidebarGroups.value.flatMap((group) => group.items.map((item) => ({ ...item, section: group.items.length > 1 ? group.label : '' }))),
]);

// A list opened from the search shows only what matches, so it says so and offers the whole list
const searched = computed(() => String(page.props.filters?.search || '').trim());
const withoutSearch = computed(() => {
    const [path, query] = page.url.split('?');
    const params = new URLSearchParams(query);
    params.delete('search');
    params.delete('page');
    return params.size ? `${path}?${params}` : path;
});

const orderStorageKey = computed(() => `cmptch_sidebar_order_${user.value?.id || 'guest'}`);

const loadSavedOrder = () => {
    try {
        const raw = localStorage.getItem(orderStorageKey.value);
        const parsed = raw ? JSON.parse(raw) : [];
        return Array.isArray(parsed) ? parsed : [];
    } catch {
        return [];
    }
};

const savedOrder = ref(loadSavedOrder());
const isEditingSidebar = ref(false);
const draftOrder = ref([]);
const draggedKey = ref('');
const dragOverKey = ref('');

const startEditingSidebar = () => {
    draftOrder.value = sidebarGroups.value.map((g) => g.key);
    isEditingSidebar.value = true;
};

const cancelEditingSidebar = () => {
    isEditingSidebar.value = false;
    draftOrder.value = [];
    draggedKey.value = '';
    dragOverKey.value = '';
};

const saveSidebarOrder = () => {
    savedOrder.value = [...draftOrder.value];
    try {
        localStorage.setItem(orderStorageKey.value, JSON.stringify(savedOrder.value));
    } catch {
        // Storage unavailable
    }
    isEditingSidebar.value = false;
    draggedKey.value = '';
    dragOverKey.value = '';
};

const resetSidebarOrder = () => {
    savedOrder.value = [];
    draftOrder.value = [];
    try {
        localStorage.removeItem(orderStorageKey.value);
    } catch {
        // Storage unavailable
    }
    isEditingSidebar.value = false;
};

const moveGroup = (key, delta) => {
    const list = [...draftOrder.value];
    const idx = list.indexOf(key);
    const target = idx + delta;
    if (idx === -1 || target < 0 || target >= list.length) return;
    [list[idx], list[target]] = [list[target], list[idx]];
    draftOrder.value = list;
};

const onDragStart = (key, event) => {
    draggedKey.value = key;
    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', key);
    }
};

const onDragOver = (key) => {
    if (draggedKey.value && draggedKey.value !== key) {
        dragOverKey.value = key;
    }
};

const onDrop = (targetKey) => {
    const sourceKey = draggedKey.value;
    if (!sourceKey || sourceKey === targetKey) {
        dragOverKey.value = '';
        return;
    }
    const list = [...draftOrder.value];
    const fromIdx = list.indexOf(sourceKey);
    const toIdx = list.indexOf(targetKey);
    if (fromIdx !== -1 && toIdx !== -1) {
        list.splice(fromIdx, 1);
        list.splice(toIdx, 0, sourceKey);
        draftOrder.value = list;
    }
    draggedKey.value = '';
    dragOverKey.value = '';
};

const onDragEnd = () => {
    draggedKey.value = '';
    dragOverKey.value = '';
};

const isActive = (href) => {
    const fullUrl = page.url;
    if (href.includes('?')) {
        return fullUrl === href;
    }
    const cleanUrl = fullUrl.split('?')[0];
    // The history has its own link
    if (href === '/subscriptions') {
        return cleanUrl === href;
    }
    if (href === '/content') {
        return cleanUrl === '/content' || /^\/content\/(create|\d+)/.test(cleanUrl);
    }
    if (href === '/users' && cleanUrl === '/devices') {
        return true;
    }
    if (href === '/library') {
        // An open subject is marked itself, under this link
        return (cleanUrl === '/library' && !openSubject.value) || cleanUrl.startsWith('/library/content/');
    }
    return cleanUrl === href || (href !== '/' && cleanUrl.startsWith(href + '/'));
};
const groupHasActive = (group) => group.items.some((item) => isActive(item.href));
// The menu always shows where the person is
watch(() => page.url, () => {
    const current = sidebarGroups.value.find((group) => group.items.length > 1 && groupHasActive(group));
    if (current && !isGroupOpen(current.key)) toggleGroup(current.key);
}, { immediate: true });

const logout = () => logoutForm.post('/logout');
</script>

<template>
    <div class="min-h-screen flex flex-col">
        <FreeNotice v-if="page.props.freeAccount" :link="!isActive('/subscriptions')" />
        <!-- A page's own strip above the header -->
        <slot name="top" />

        <!-- Header -->
        <header :class="['sticky top-0 z-30 site-head border-b border-border', bar]">
            <div class="max-w-7xl mx-auto px-2.5 sm:px-6 h-16 flex items-center justify-between gap-1.5 sm:gap-4">
                <div class="md:flex-1 flex items-center gap-1.5 sm:gap-3 min-w-0">
                    <BackButton v-if="title && back" :href="back.href" :label="back.label" class="lg:hidden" />
                    <button
                        ref="menuBtnRef"
                        data-tour="menu"
                        type="button"
                        @click="mobileOpen ? closeMobileDrawer(false) : openMobileDrawer()"
                        :aria-expanded="mobileOpen"
                        aria-controls="mobile-nav-drawer"
                        class="lg:hidden h-10 w-10 inline-flex items-center justify-center rounded-full border border-border bg-surface text-ink-secondary hover:text-ink hover:bg-surface-subtle cursor-pointer shrink-0"
                        :aria-label="locale === 'ar' ? 'فتح القائمة الجانبية' : 'Open navigation menu'"
                    >
                        <Menu class="w-5 h-5" :stroke-width="1.75" />
                    </button>
                    <Link href="/dashboard" :class="['min-w-0 max-[374px]:[&_span]:hidden', title && back ? 'max-sm:[&_span]:hidden' : '']">
                        <BrandLogo size="sm" />
                    </Link>
                </div>

                <div v-if="user" class="max-md:contents md:w-full md:max-w-md min-w-0">
                    <SiteSearch :pages="searchPages" :teacher="isTeacher" />
                </div>

                <div class="md:flex-1 md:justify-end flex items-center gap-1 sm:gap-1.5 shrink-0">
                    <NotificationBell v-if="user" data-tour="bell" />
                    <ThemeToggle data-tour="looks" />
                    <AccountMenu
                        v-if="user"
                        data-tour="me"
                        :name="displayUserName"
                        :role="localizedRoleName"
                        :teacher="isTeacher"
                        :links="accountLinks"
                        :leaving="logoutForm.processing"
                        @logout="logout"
                    />
                </div>
            </div>
        </header>

        <!-- Fixed Mobile Navigation Drawer (Accessible, Scroll-Locked, RTL/LTR Aware) -->
        <Teleport to="body">
            <Transition name="drawer">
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
                    class="fixed inset-0 bg-black/55"
                    aria-hidden="true"
                    @click="closeMobileDrawer(true)"
                />

                <!-- Slide-over Panel -->
                <div class="drawer-panel relative z-10 flex flex-col w-[min(86vw,320px)] max-w-full h-[100dvh] logo-panel bg-surface border-e border-border">
                    <!-- Drawer Header -->
                    <div class="px-4 h-16 border-b border-border flex items-center justify-between gap-2 shrink-0">
                        <Link href="/dashboard" @click="closeMobileDrawer(false)">
                            <BrandLogo size="sm" />
                        </Link>
                        <button
                            ref="closeBtnRef"
                            type="button"
                            @click="closeMobileDrawer(true)"
                            class="h-11 w-11 inline-flex items-center justify-center rounded-full border border-border text-ink-secondary hover:text-ink hover:bg-surface-subtle cursor-pointer shrink-0"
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
                        <UserAvatar :src="user.avatar_url" :name="displayUserName" size="w-10 h-10 text-base" />
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-ink truncate">{{ displayUserName }}</p>
                            <p class="text-xs text-ink-muted truncate" dir="ltr">{{ user.email }}</p>
                        </div>
                        <AppBadge v-if="user.role && !isNameSameAsRole" variant="primary" class="shrink-0">
                            {{ localizedRoleName }}
                        </AppBadge>
                    </Link>

                    <!-- Scrollable Nav List -->
                    <nav class="flex-1 overflow-y-auto p-3 space-y-1.5">
                        <!-- Dashboard -->
                        <div class="flex items-center gap-1.5">
                            <Link
                                href="/dashboard"
                                @click="closeMobileDrawer(false); closeAllGroups()"
                                :aria-current="isActive('/dashboard') ? 'page' : undefined"
                                :class="[
                                    'flex-1 flex items-center gap-2.5 min-h-[44px] px-3 py-2.5 text-sm rounded-full transition-colors duration-150 text-start',
                                    isActive('/dashboard')
                                        ? 'bg-primary-soft text-primary-dark font-semibold'
                                        : 'text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                                ]"
                            >
                                <AppIcon name="dashboard" size="w-4 h-4" />
                                <span>{{ isTeacher ? (locale === 'ar' ? 'الرئيسية' : 'Home') : (locale === 'ar' ? 'لوحة التحكم' : 'Dashboard') }}</span>
                            </Link>
                        </div>

                        <!-- Teacher pages -->
                        <template v-for="link in teacherLinks" :key="link.href">
                            <hr v-if="link.divided" class="border-border-subtle" />
                            <Link
                                :href="link.href"
                                @click="closeMobileDrawer(false)"
                                :aria-current="isActive(link.href) ? 'page' : undefined"
                                :class="[
                                    'flex items-center gap-2.5 min-h-[44px] px-3 py-2.5 text-sm rounded-full transition-colors duration-150 text-start',
                                    isActive(link.href)
                                        ? 'bg-primary-soft text-primary-dark font-semibold'
                                        : 'text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                                ]"
                            >
                                <AppIcon :name="link.icon" size="w-4 h-4" />
                                <span>{{ link.label }}</span>
                            </Link>
                            <SubjectLinks v-if="link.subjects?.length" :subjects="link.subjects" :current="openSubject" tall @go="closeMobileDrawer(false)" />
                        </template>

                        <!-- Reorder Controls Bar (Mobile) -->
                        <div v-if="isEditingSidebar" class="p-2 rounded-ctl bg-accent-soft/60 border border-accent/25 space-y-2">
                            <p class="text-[11px] font-medium text-ink-secondary">
                                {{ locale === 'ar' ? 'رتّب الأقسام بالأسهم ثم اضغط حفظ' : 'Reorder sections with arrows, then save' }}
                            </p>
                            <div class="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    @click="saveSidebarOrder"
                                    class="flex-1 min-h-[36px] px-2.5 rounded-full bg-primary text-white text-xs font-semibold hover:bg-primary-hover transition cursor-pointer"
                                >
                                    {{ locale === 'ar' ? 'حفظ' : 'Save' }}
                                </button>
                                <button
                                    type="button"
                                    @click="resetSidebarOrder"
                                    :title="locale === 'ar' ? 'استعادة الافتراضي' : 'Reset default'"
                                    class="min-h-[36px] px-2.5 rounded-full border border-border bg-surface text-xs text-ink-secondary hover:text-ink transition cursor-pointer inline-flex items-center gap-1"
                                >
                                    <RotateCcw class="w-3 h-3" :stroke-width="1.75" />
                                    <span>{{ locale === 'ar' ? 'افتراضي' : 'Reset' }}</span>
                                </button>
                                <button
                                    type="button"
                                    @click="cancelEditingSidebar"
                                    class="min-h-[36px] px-2.5 rounded-full border border-border bg-surface text-xs text-ink-secondary hover:text-ink transition cursor-pointer"
                                >
                                    {{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}
                                </button>
                            </div>
                        </div>

                        <div
                            v-for="(group, idx) in sidebarGroups"
                            :key="group.key"
                        >
                            <div
                                v-if="isEditingSidebar"
                                class="w-full min-h-[44px] flex items-center justify-between gap-2 px-2.5 py-2 rounded-full bg-canvas border border-border"
                            >
                                <span class="flex items-center gap-2 min-w-0 text-xs font-semibold text-ink">
                                    <AppIcon :name="group.icon" size="w-4 h-4" class="text-accent shrink-0" />
                                    <span class="truncate">{{ group.label }}</span>
                                </span>
                                <div class="flex items-center gap-1 shrink-0">
                                    <button
                                        type="button"
                                        :disabled="idx === 0"
                                        @click="moveGroup(group.key, -1)"
                                        :aria-label="locale === 'ar' ? 'تحريك لأعلى' : 'Move up'"
                                        class="h-8 w-8 inline-flex items-center justify-center rounded-full border border-border bg-surface text-ink-secondary hover:text-ink disabled:opacity-35 cursor-pointer"
                                    >
                                        <ArrowUp class="w-3.5 h-3.5" :stroke-width="1.75" />
                                    </button>
                                    <button
                                        type="button"
                                        :disabled="idx === sidebarGroups.length - 1"
                                        @click="moveGroup(group.key, 1)"
                                        :aria-label="locale === 'ar' ? 'تحريك لأسفل' : 'Move down'"
                                        class="h-8 w-8 inline-flex items-center justify-center rounded-full border border-border bg-surface text-ink-secondary hover:text-ink disabled:opacity-35 cursor-pointer"
                                    >
                                        <ArrowDown class="w-3.5 h-3.5" :stroke-width="1.75" />
                                    </button>
                                </div>
                            </div>

                            <Link
                                v-else-if="group.items.length === 1"
                                :href="group.items[0].href"
                                @click="closeMobileDrawer(false)"
                                :aria-current="isActive(group.items[0].href) ? 'page' : undefined"
                                :class="[
                                    'w-full min-h-[44px] flex items-center gap-2.5 px-3 py-2.5 text-sm font-medium rounded-full transition-colors duration-150',
                                    isActive(group.items[0].href) ? 'bg-primary-soft text-primary-dark' : 'text-ink-secondary hover:text-ink hover:bg-surface-subtle',
                                ]"
                            >
                                <AppIcon :name="group.icon" size="w-4 h-4" />
                                <span class="truncate">{{ group.label }}</span>
                            </Link>

                            <template v-else>
                                <button
                                    type="button"
                                    @click="toggleGroup(group.key)"
                                    :aria-expanded="isGroupOpen(group.key)"
                                    :class="[
                                        'w-full min-h-[44px] flex items-center justify-between gap-2 px-3 py-2.5 text-sm font-medium rounded-full transition-colors duration-150 cursor-pointer text-start',
                                        groupHasActive(group) && !isGroupOpen(group.key)
                                            ? 'bg-primary-soft text-primary-dark'
                                            : 'text-ink-secondary hover:text-ink hover:bg-surface-subtle',
                                    ]"
                                >
                                    <span class="flex items-center gap-2.5 min-w-0">
                                        <AppIcon :name="group.icon" size="w-4 h-4" class="opacity-85 shrink-0" />
                                        <span class="truncate">{{ group.label }}</span>
                                    </span>
                                    <span v-if="!isGroupOpen(group.key) && groupBadge(group)" class="ms-auto min-w-5 px-1.5 rounded-full bg-logo text-on-accent text-xs text-center tabular-nums">{{ groupBadge(group) }}</span>
                                    <AppIcon
                                        name="chevronDown"
                                        size="w-4 h-4"
                                        :class="['transition-transform duration-200 shrink-0', isGroupOpen(group.key) ? 'rotate-180' : '']"
                                    />
                                </button>

                                <Unfold>
                                <div v-show="isGroupOpen(group.key)" class="mt-1 space-y-1 ps-2.5 border-s border-border-subtle ms-3">
                                    <Link
                                        v-for="item in group.items"
                                        :key="item.href"
                                        :href="item.href"
                                        @click="closeMobileDrawer(false)"
                                        :class="[
                                            'flex items-center w-full min-h-[44px] px-3 py-2 text-sm rounded-full transition-colors duration-150 text-start',
                                            isActive(item.href)
                                                ? 'bg-primary-soft text-primary-dark font-semibold'
                                                : 'text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                                        ]"
                                    >
                                        <span class="flex-1">{{ item.label }}</span>
                                        <span v-if="item.badge" class="min-w-5 px-1.5 rounded-full bg-logo text-on-accent text-xs text-center tabular-nums">{{ item.badge }}</span>
                                    </Link>
                                </div>
                                </Unfold>
                            </template>
                        </div>

                        <!-- Rarely used, so it stays quiet at the end -->
                        <div v-if="!isEditingSidebar && (sidebarGroups.length > 1 || page.props.tours)" class="pt-1.5 border-t border-border-subtle">
                            <button
                                v-if="sidebarGroups.length > 1"
                                type="button"
                                @click="startEditingSidebar"
                                class="w-full min-h-[44px] flex items-center gap-2.5 px-3 rounded-full text-xs text-ink-muted hover:text-ink hover:bg-surface-subtle transition-colors cursor-pointer text-start"
                            >
                                <Pencil class="w-4 h-4 p-px" :stroke-width="1.75" aria-hidden="true" />
                                <span>{{ locale === 'ar' ? 'تغيير ترتيب القائمة' : 'Reorder menu' }}</span>
                            </button>
                            <button
                                v-if="page.props.tours"
                                type="button"
                                @click="closeMobileDrawer(false); restartTour()"
                                class="w-full min-h-[44px] flex items-center gap-2.5 px-3 rounded-full text-xs text-ink-muted hover:text-ink hover:bg-surface-subtle transition-colors cursor-pointer text-start"
                            >
                                <Compass class="w-4 h-4" :stroke-width="1.75" aria-hidden="true" />
                                <span>{{ locale === 'ar' ? 'جولة تعريفية' : 'Take the tour' }}</span>
                            </button>
                        </div>
                    </nav>

                    <!-- Drawer Footer -->
                    <div class="p-3 border-t border-border shrink-0">
                        <button
                            type="button"
                            @click="closeMobileDrawer(false); logout()"
                            :disabled="logoutForm.processing"
                            class="w-full min-h-[44px] px-3 inline-flex items-center justify-center gap-2 rounded-full border border-border bg-surface text-sm font-medium text-ink hover:bg-surface-subtle transition disabled:opacity-50 cursor-pointer"
                        >
                            <AppIcon name="logout" size="w-4 h-4" class="text-ink-muted" />
                            <span>{{ locale === 'ar' ? 'تسجيل الخروج' : 'Log out' }}</span>
                        </button>
                    </div>
                </div>
            </div>
            </Transition>
        </Teleport>

        <QuickAdd v-if="!isTeacher" />
        <!-- The account page writes its open part in the address; that is not a new page -->
        <PageTour v-if="showTour" :key="tour.mode === 'page' ? 'page' : page.component === 'Profile/Show' ? '/profile' : page.url" :teacher="isTeacher" />

        <!-- Body -->
        <div class="max-w-7xl w-full mx-auto px-3 sm:px-6 py-4 sm:py-6 flex-1 grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-6 items-start">
            <!-- Desktop Sidebar -->
            <aside class="hidden lg:block lg:col-span-3 lg:sticky lg:top-22">
                <!-- Slides in when the site is opened; from page to page it stays where it is -->
                <nav :class="['logo-panel bg-surface border border-border rounded-card p-1.5 space-y-1', entering ? '' : 'menu-in']">
                    <!-- Dashboard -->
                    <div class="flex items-center gap-1">
                        <Link
                            href="/dashboard"
                            @click="closeAllGroups()"
                            :aria-current="isActive('/dashboard') ? 'page' : undefined"
                            :class="[
                                'flex-1 flex items-center gap-2.5 px-3 py-2 text-sm rounded-full transition-colors duration-150 text-start',
                                isActive('/dashboard')
                                    ? 'bg-primary-soft text-primary-dark font-medium'
                                    : 'text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                            ]"
                        >
                            <AppIcon name="dashboard" size="w-4 h-4" />
                            <span>{{ isTeacher ? (locale === 'ar' ? 'الرئيسية' : 'Home') : (locale === 'ar' ? 'لوحة التحكم' : 'Dashboard') }}</span>
                        </Link>
                    </div>

                    <!-- Teacher pages -->
                    <template v-for="link in teacherLinks" :key="link.href">
                        <hr v-if="link.divided" class="border-border-subtle" />
                        <Link
                            :href="link.href"
                            :aria-current="isActive(link.href) ? 'page' : undefined"
                            :class="[
                                'flex items-center gap-2.5 px-3 py-2 text-sm rounded-full transition-colors duration-150 text-start',
                                isActive(link.href)
                                    ? 'bg-primary-soft text-primary-dark font-semibold'
                                    : 'text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                            ]"
                        >
                            <AppIcon :name="link.icon" size="w-4 h-4" />
                            <span>{{ link.label }}</span>
                        </Link>
                        <SubjectLinks v-if="link.subjects?.length" :subjects="link.subjects" :current="openSubject" />
                    </template>

                    <!-- Reorder Controls Bar (Desktop) -->
                    <div v-if="isEditingSidebar" class="p-2 rounded-ctl bg-accent-soft/60 border border-accent/25 space-y-2">
                        <p class="text-[11px] font-medium text-ink-secondary">
                            {{ locale === 'ar' ? 'اسحب الأقسام وأفلتها لترتيبها ثم اضغط حفظ' : 'Drag & drop sections to reorder, then save' }}
                        </p>
                        <div class="flex items-center gap-1.5">
                            <button
                                type="button"
                                @click="saveSidebarOrder"
                                class="flex-1 h-7 px-2 rounded-full bg-primary text-white text-xs font-semibold hover:bg-primary-hover transition cursor-pointer"
                            >
                                {{ locale === 'ar' ? 'حفظ' : 'Save' }}
                            </button>
                            <button
                                type="button"
                                @click="resetSidebarOrder"
                                :title="locale === 'ar' ? 'استعادة الافتراضي' : 'Reset default'"
                                class="h-7 px-2 rounded-full border border-border bg-surface text-xs text-ink-secondary hover:text-ink transition cursor-pointer inline-flex items-center gap-1"
                            >
                                <RotateCcw class="w-3 h-3" :stroke-width="1.75" />
                                <span>{{ locale === 'ar' ? 'افتراضي' : 'Reset' }}</span>
                            </button>
                            <button
                                type="button"
                                @click="cancelEditingSidebar"
                                class="h-7 px-2 rounded-full border border-border bg-surface text-xs text-ink-secondary hover:text-ink transition cursor-pointer"
                            >
                                {{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}
                            </button>
                        </div>
                    </div>

                    <!-- Collapsible Logical Sections (Draggable in Edit Mode) -->
                    <div
                        v-for="(group, idx) in sidebarGroups"
                        :key="group.key"
                        :draggable="isEditingSidebar"
                        @dragstart="isEditingSidebar && onDragStart(group.key, $event)"
                        @dragover.prevent="isEditingSidebar && onDragOver(group.key)"
                        @drop.prevent="isEditingSidebar && onDrop(group.key)"
                        @dragend="onDragEnd"
                        :class="[
                            'rounded-ctl transition',
                            isEditingSidebar && dragOverKey === group.key ? 'ring-1 ring-accent bg-accent-soft/40' : '',
                            isEditingSidebar && draggedKey === group.key ? 'opacity-50' : '',
                        ]"
                    >
                        <div
                            v-if="isEditingSidebar"
                            class="w-full flex items-center justify-between gap-2 px-2.5 py-2 rounded-card bg-canvas border border-border cursor-grab active:cursor-grabbing select-none"
                        >
                            <span class="flex items-center gap-2 min-w-0 text-xs font-semibold text-ink">
                                <GripVertical class="w-3.5 h-3.5 text-ink-muted shrink-0" :stroke-width="1.75" />
                                <AppIcon :name="group.icon" size="w-4 h-4" class="text-accent shrink-0" />
                                <span class="truncate">{{ group.label }}</span>
                            </span>
                            <div class="flex items-center gap-0.5 shrink-0">
                                <button
                                    type="button"
                                    :disabled="idx === 0"
                                    @click.stop="moveGroup(group.key, -1)"
                                    :aria-label="locale === 'ar' ? 'تحريك لأعلى' : 'Move up'"
                                    class="h-6 w-6 inline-flex items-center justify-center rounded-full border border-border bg-surface text-ink-secondary hover:text-ink disabled:opacity-35 cursor-pointer"
                                >
                                    <ArrowUp class="w-3 h-3" :stroke-width="1.75" />
                                </button>
                                <button
                                    type="button"
                                    :disabled="idx === sidebarGroups.length - 1"
                                    @click.stop="moveGroup(group.key, 1)"
                                    :aria-label="locale === 'ar' ? 'تحريك لأسفل' : 'Move down'"
                                    class="h-6 w-6 inline-flex items-center justify-center rounded-full border border-border bg-surface text-ink-secondary hover:text-ink disabled:opacity-35 cursor-pointer"
                                >
                                    <ArrowDown class="w-3 h-3" :stroke-width="1.75" />
                                </button>
                            </div>
                        </div>

                        <Link
                            v-else-if="group.items.length === 1"
                            :href="group.items[0].href"
                            :aria-current="isActive(group.items[0].href) ? 'page' : undefined"
                            :class="[
                                'w-full flex items-center gap-2.5 px-3 py-2 text-sm font-medium rounded-full transition-colors duration-150',
                                isActive(group.items[0].href) ? 'bg-primary-soft text-primary-dark' : 'text-ink-secondary hover:text-ink hover:bg-surface-subtle',
                            ]"
                        >
                            <AppIcon :name="group.icon" size="w-4 h-4" />
                            <span class="truncate">{{ group.label }}</span>
                        </Link>

                        <template v-else>
                            <button
                                type="button"
                                @click="toggleGroup(group.key)"
                                :aria-expanded="isGroupOpen(group.key)"
                                :class="[
                                    'w-full flex items-center justify-between gap-2 px-3 py-2 text-sm font-medium rounded-full transition-colors duration-150 cursor-pointer text-start focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30',
                                    groupHasActive(group) && !isGroupOpen(group.key)
                                        ? 'bg-primary-soft text-primary-dark'
                                        : 'text-ink-secondary hover:text-ink hover:bg-surface-subtle',
                                ]"
                            >
                                <span class="flex items-center gap-2.5 min-w-0">
                                    <AppIcon :name="group.icon" size="w-4 h-4" />
                                    <span class="truncate">{{ group.label }}</span>
                                </span>
                                <span v-if="!isGroupOpen(group.key) && groupBadge(group)" class="ms-auto min-w-5 px-1.5 rounded-full bg-logo text-on-accent text-xs text-center tabular-nums">{{ groupBadge(group) }}</span>
                                <AppIcon
                                    name="chevronDown"
                                    size="w-3.5 h-3.5"
                                    :class="['transition-transform duration-200', isGroupOpen(group.key) ? 'rotate-180' : '']"
                                />
                            </button>

                            <Unfold>
                            <div v-show="isGroupOpen(group.key)" class="mt-0.5 space-y-0.5 ps-2 border-s border-border-subtle ms-2.5">
                                <Link
                                    v-for="item in group.items"
                                    :key="item.href"
                                    :href="item.href"
                                    :class="[
                                        'block w-full px-3 py-1.5 text-sm rounded-full transition-colors duration-150 text-start',
                                        isActive(item.href)
                                            ? 'bg-primary-soft text-primary-dark font-medium'
                                            : 'text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                                    ]"
                                >
                                    <span class="flex items-center gap-2">
                                        <span class="flex-1">{{ item.label }}</span>
                                        <span v-if="item.badge" class="min-w-5 px-1.5 rounded-full bg-logo text-on-accent text-xs text-center tabular-nums">{{ item.badge }}</span>
                                    </span>
                                </Link>
                            </div>
                            </Unfold>
                        </template>
                    </div>

                    <!-- Rarely used, so it stays quiet at the end -->
                    <div v-if="!isEditingSidebar && (sidebarGroups.length > 1 || page.props.tours)" class="pt-1 border-t border-border-subtle">
                        <button
                            v-if="sidebarGroups.length > 1"
                            type="button"
                            @click="startEditingSidebar"
                            data-tour="reorder"
                            class="w-full py-2 flex items-center gap-2.5 px-3 rounded-full text-xs text-ink-muted hover:text-ink hover:bg-surface-subtle transition-colors cursor-pointer text-start"
                        >
                            <Pencil class="w-4 h-4 p-px" :stroke-width="1.75" aria-hidden="true" />
                            <span>{{ locale === 'ar' ? 'تغيير ترتيب القائمة' : 'Reorder menu' }}</span>
                        </button>
                        <button
                            v-if="page.props.tours"
                            type="button"
                            @click="restartTour()"
                            data-tour="again"
                            class="w-full py-2 flex items-center gap-2.5 px-3 rounded-full text-xs text-ink-muted hover:text-ink hover:bg-surface-subtle transition-colors cursor-pointer text-start"
                        >
                            <Compass class="w-4 h-4" :stroke-width="1.75" aria-hidden="true" />
                            <span>{{ locale === 'ar' ? 'جولة تعريفية' : 'Take the tour' }}</span>
                        </button>
                    </div>
                </nav>
            </aside>

            <!-- Main -->
            <main :class="['lg:col-span-9 space-y-4 sm:space-y-5 min-w-0 page-in', entering ? '' : 'page-open']">
                <div v-if="page.props.flash?.error" ref="errorBox">
                    <AppAlert variant="danger">
                        {{ page.props.flash.error }}
                    </AppAlert>
                </div>

                <!-- Every page reads the same way: what it is, what can be done, then the content -->
                <div v-if="title" class="space-y-4 sm:space-y-5">
                    <!-- The help button keeps the same corner on every page, beside the title -->
                    <div class="flex max-sm:flex-wrap items-center gap-x-3 gap-y-2 sm:gap-3">
                        <div data-tour="title" class="flex-1 min-w-0 flex items-center gap-3">
                            <span class="shrink-0 w-10 h-10 rounded-mini bg-primary-soft text-primary-dark inline-flex items-center justify-center" aria-hidden="true">
                                <AppIcon :name="icon || pageIcon(page.component)" size="w-5 h-5" />
                            </span>
                            <div class="min-w-0">
                                <h1 class="text-lg sm:text-xl font-bold text-primary-dark leading-snug break-words">{{ title }}</h1>
                                <p v-if="intro" class="max-sm:hidden text-sm text-ink-secondary leading-relaxed">{{ intro }}</p>
                            </div>
                        </div>
                        <button
                            v-if="canExplain(page.component)"
                            type="button"
                            :title="locale === 'ar' ? 'يشرح لك كل جزء في هذه الصفحة خطوة خطوة' : 'Explains each part of this page, step by step'"
                            class="sm:order-last shrink-0 inline-flex items-center gap-1.5 min-h-10 sm:min-h-0 sm:py-2 px-3 rounded-full border border-border bg-surface text-xs sm:text-sm font-medium text-ink hover:bg-surface-subtle hover:border-border-strong active:bg-primary-muted transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
                            @click="explainPage"
                        >
                            <AppIcon name="question" size="w-4 h-4" class="text-accent" />{{ locale === 'ar' ? 'شرح الصفحة' : 'Explain page' }}
                        </button>
                        <!-- On a phone it takes the whole width under the title -->
                        <p v-if="intro" class="sm:hidden basis-full text-sm text-ink-secondary leading-relaxed">{{ intro }}</p>
                        <div v-if="$slots.actions" data-tour="actions" class="flex flex-wrap items-center gap-2 max-sm:basis-full shrink-0 [&_button]:whitespace-nowrap">
                            <slot name="actions" />
                        </div>
                    </div>
                    <div v-if="$slots.toolbar" data-tour="toolbar" class="rounded-card border border-border bg-surface p-3 sm:p-4 flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-3">
                        <slot name="toolbar" />
                    </div>
                </div>

                <div v-if="searched" class="rounded-card border border-border bg-surface ps-4 pe-2 py-2 flex items-center justify-between gap-3">
                    <p class="min-w-0 text-sm text-ink break-words">{{ locale === 'ar' ? `نتائج البحث عن «${searched}»` : `Results for "${searched}"` }}</p>
                    <Link :href="withoutSearch" class="shrink-0 inline-flex items-center gap-1.5 min-h-10 sm:min-h-[34px] px-3 rounded-full border border-border bg-surface text-xs font-medium text-ink hover:border-primary transition-colors">
                        <X class="w-3.5 h-3.5" :stroke-width="1.75" aria-hidden="true" />{{ locale === 'ar' ? 'عرض الكل' : 'Show all' }}
                    </Link>
                </div>

                <AskGender />
                <slot />
            </main>
        </div>
        <SuccessToast />
    </div>
</template>
