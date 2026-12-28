<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { Check, Code2, Copy, Search, Terminal } from 'lucide-vue-next';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';

const props = defineProps({
    baseUrl: {
        type: String,
        default: '',
    },
    endpoints: {
        type: Array,
        default: () => [],
    },
});

const { locale } = useLocale();

const originUrl = computed(() => {
    if (typeof window !== 'undefined' && window.location?.origin) {
        return window.location.origin;
    }
    return props.baseUrl || '';
});

const selectedRole = ref('all');
const selectedModule = ref('all');
const selectedKind = ref('all'); // 'all' | 'api' | 'web'
const searchQuery = ref('');
const copiedKey = ref('');

const roleOptions = computed(() => {
    const isAr = locale.value === 'ar';
    return [
        { key: 'all', label: isAr ? 'جميع الأدوار' : 'All Roles' },
        { key: 'public', label: isAr ? 'عام / ضيف' : 'Public / Guest' },
        { key: 'teacher', label: isAr ? 'المعلم' : 'Teacher' },
        { key: 'content_manager', label: isAr ? 'مدير المحتوى' : 'Content Manager' },
        { key: 'admin', label: isAr ? 'مدير النظام' : 'Admin' },
    ];
});

const moduleLabels = computed(() => {
    const isAr = locale.value === 'ar';
    return {
        auth: isAr ? 'المصادقة والدخول' : 'Authentication',
        profile: isAr ? 'الملف الشخصي وأجهزتي' : 'Profile & My Devices',
        site: isAr ? 'إدارة الموقع والأخبار والآراء' : 'Site, News & Reviews',
        library: isAr ? 'مواد المعلم' : 'Teacher Library',
        content: isAr ? 'المواد والدروس وإعداداتها' : 'Curricula, Content & Edu Setup',
        courses: isAr ? 'التطوير المهني' : 'Professional Courses',
        subscriptions: isAr ? 'الاشتراكات والباقات والكوبونات' : 'Subscriptions & Coupons',
        finance: isAr ? 'المالية والفواتير وبوابات الدفع' : 'Finance & Payment Gateways',
        users: isAr ? 'المستخدمون والأدوار والأجهزة والسجل' : 'Users, Roles, Devices & Logs',
        notifications: isAr ? 'الإشعارات' : 'Notifications',
    };
});

const roleBadgeLabel = (role) => {
    const ar = {
        public: 'عام',
        teacher: 'معلم',
        content_manager: 'مدير محتوى',
        admin: 'أدمن',
    };
    const en = {
        public: 'Public',
        teacher: 'Teacher',
        content_manager: 'Content Mgr',
        admin: 'Admin',
    };
    return (locale.value === 'ar' ? ar[role] : en[role]) || role;
};

const countForRole = (roleKey) => {
    if (roleKey === 'all') return props.endpoints.length;
    return props.endpoints.filter((e) => e.roles.includes(roleKey)).length;
};

const filteredEndpoints = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return props.endpoints.filter((ep) => {
        if (selectedRole.value !== 'all' && !ep.roles.includes(selectedRole.value)) return false;
        if (selectedModule.value !== 'all' && ep.module !== selectedModule.value) return false;
        if (selectedKind.value !== 'all' && ep.kind !== selectedKind.value) return false;
        if (q) {
            const hay = `${ep.method} ${ep.path} ${ep.title_ar} ${ep.title_en} ${ep.permission || ''}`.toLowerCase();
            if (!hay.includes(q)) return false;
        }
        return true;
    });
});

const groupedEndpoints = computed(() => {
    const map = {};
    filteredEndpoints.value.forEach((ep) => {
        if (!map[ep.module]) map[ep.module] = [];
        map[ep.module].push(ep);
    });
    return Object.entries(map).map(([key, items]) => ({
        key,
        label: moduleLabels.value[key] || key,
        items,
    }));
});

const methodClasses = (method) => {
    switch (method) {
        case 'GET':
            return 'bg-primary-soft text-primary-dark border-primary/25';
        case 'POST':
            return 'bg-success-soft text-success border-success/25';
        case 'PUT':
        case 'PATCH':
            return 'bg-accent-soft text-accent border-accent/25';
        case 'DELETE':
            return 'bg-danger-soft text-danger border-danger/25';
        default:
            return 'bg-surface-subtle text-ink border-border';
    }
};

const copyText = async (text, key) => {
    try {
        await navigator.clipboard.writeText(text);
    } catch {
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
    }
    copiedKey.value = key;
    setTimeout(() => {
        if (copiedKey.value === key) copiedKey.value = '';
    }, 1800);
};

const fullUrl = (path) => `${originUrl.value}${path}`;

const buildCurl = (ep) => {
    const lines = [`curl -X ${ep.method} "${fullUrl(ep.path)}"`];
    lines.push('  -H "Accept: application/json"');
    if (ep.auth === 'bearer') {
        lines.push('  -H "Authorization: Bearer YOUR_ACCESS_TOKEN"');
    }
    if (ep.body) {
        lines.push('  -H "Content-Type: application/json"');
        lines.push(`  -d '${JSON.stringify(ep.body)}'`);
    }
    return lines.join(' \\\n');
};

const buildBulkText = (items) => {
    return items
        .map((ep) => {
            const roles = ep.roles.map(roleBadgeLabel).join(', ');
            const title = locale.value === 'ar' ? ep.title_ar : ep.title_en;
            const bodyPart = ep.body ? `\nBody: ${JSON.stringify(ep.body)}` : '';
            const permPart = ep.permission ? ` | Permission: ${ep.permission}` : '';
            return `[${ep.method}] ${fullUrl(ep.path)}\n${title} | Roles: ${roles}${permPart}${bodyPart}`;
        })
        .join('\n\n---\n\n');
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'دليل المبرمجين (API)' : 'API Reference'" />

    <AppLayout
        :title="locale === 'ar' ? 'دليل المبرمجين (API)' : 'API Reference'"
        :intro="locale === 'ar' ? 'للمبرمج الذي يربط تطبيقًا بالموقع.' : 'For a developer who connects an app to the site.'"
    >
        <template #actions>
            <AppButton
                variant="primary"
                size="sm"
                class="w-full sm:w-auto min-h-[42px] sm:min-h-0"
                :disabled="!filteredEndpoints.length"
                @click="copyText(buildBulkText(filteredEndpoints), 'copy-all')"
            >
                <Check v-if="copiedKey === 'copy-all'" class="w-4 h-4 shrink-0" :stroke-width="2" />
                <Copy v-else class="w-4 h-4 shrink-0" :stroke-width="1.75" />
                <span>
                    {{
                        copiedKey === 'copy-all'
                            ? (locale === 'ar' ? 'تم نسخ جميع النتائج!' : 'Copied all!')
                            : (locale === 'ar' ? `نسخ الكل (${filteredEndpoints.length})` : `Copy All (${filteredEndpoints.length})`)
                    }}
                </span>
            </AppButton>
        </template>

        <!-- Base URL Strip -->
        <AppCard>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="min-w-0 space-y-1">
                    <p class="text-xs font-semibold text-ink-secondary">
                        {{ locale === 'ar' ? 'الرابط الأساسي للخادم (Base URL)' : 'Server Base URL' }}
                    </p>
                    <p class="font-mono text-sm font-semibold text-primary-dark break-all" dir="ltr">
                        {{ originUrl }}
                    </p>
                </div>
                <AppButton
                    variant="secondary"
                    size="sm"
                    class="w-full sm:w-auto min-h-[42px] sm:min-h-0 shrink-0"
                    @click="copyText(originUrl, 'base-url')"
                >
                    <Check v-if="copiedKey === 'base-url'" class="w-4 h-4 text-success shrink-0" :stroke-width="2" />
                    <Copy v-else class="w-4 h-4 shrink-0" :stroke-width="1.75" />
                    <span>{{ copiedKey === 'base-url' ? (locale === 'ar' ? 'تم النسخ' : 'Copied') : (locale === 'ar' ? 'نسخ Base URL' : 'Copy Base URL') }}</span>
                </AppButton>
            </div>
        </AppCard>

        <!-- Role Tabs + Filters -->
        <AppCard>
            <div class="space-y-4">
                <!-- Role Filter Tabs -->
                <div class="space-y-2">
                    <p class="text-xs font-semibold text-ink-secondary">
                        {{ locale === 'ar' ? 'تصفية حسب الدور (Role)' : 'Filter by Role' }}
                    </p>
                    <div role="tablist" class="grid grid-cols-2 sm:flex sm:flex-wrap gap-2">
                        <button
                            v-for="r in roleOptions"
                            :key="r.key"
                            type="button"
                            role="tab"
                            :aria-selected="selectedRole === r.key"
                            @click="selectedRole = r.key"
                            :class="[
                                'min-h-[42px] sm:min-h-0 px-3 py-2 sm:py-1.5 rounded-[5px] border text-xs sm:text-sm transition cursor-pointer inline-flex items-center justify-between sm:justify-center gap-2',
                                selectedRole === r.key
                                    ? 'bg-primary text-white border-primary font-semibold'
                                    : 'bg-canvas border-border text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                            ]"
                        >
                            <span>{{ r.label }}</span>
                            <span
                                :class="[
                                    'px-1.5 py-0.5 rounded-[4px] text-xs font-semibold tabular-nums',
                                    selectedRole === r.key ? 'bg-white/20 text-white' : 'bg-surface-subtle text-ink',
                                ]"
                            >
                                {{ countForRole(r.key) }}
                            </span>
                        </button>
                    </div>
                </div>

                <!-- Module, Kind & Search -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-3 border-t border-border-subtle">
                    <div class="space-y-1.5">
                        <label for="api-module-select" class="block text-xs font-medium text-ink">
                            {{ locale === 'ar' ? 'الواجهة / القسم' : 'Screen / Module' }}
                        </label>
                        <select
                            id="api-module-select"
                            v-model="selectedModule"
                            class="w-full min-h-[42px] rounded-[5px] border border-border bg-surface px-3 py-2 text-[16px] text-ink"
                        >
                            <option value="all">{{ locale === 'ar' ? 'كل الواجهات والأقسام' : 'All Modules' }}</option>
                            <option v-for="(label, key) in moduleLabels" :key="key" :value="key">{{ label }}</option>
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label for="api-kind-select" class="block text-xs font-medium text-ink">
                            {{ locale === 'ar' ? 'نوع المسار' : 'Endpoint Type' }}
                        </label>
                        <select
                            id="api-kind-select"
                            v-model="selectedKind"
                            class="w-full min-h-[42px] rounded-[5px] border border-border bg-surface px-3 py-2 text-[16px] text-ink"
                        >
                            <option value="all">{{ locale === 'ar' ? 'الكل (REST API + الويب)' : 'All (REST API + Web)' }}</option>
                            <option value="api">{{ locale === 'ar' ? 'REST API v1 (JSON / Bearer)' : 'REST API v1 (JSON / Bearer)' }}</option>
                            <option value="web">{{ locale === 'ar' ? 'واجهات الويب (Inertia)' : 'Web Routes (Inertia)' }}</option>
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label for="api-search" class="block text-xs font-medium text-ink">
                            {{ locale === 'ar' ? 'بحث سريع' : 'Quick Search' }}
                        </label>
                        <div class="relative">
                            <input
                                id="api-search"
                                v-model="searchQuery"
                                type="search"
                                :placeholder="locale === 'ar' ? 'ابحث، مثال: subscriptions' : 'Search, e.g. subscriptions'"
                                class="w-full min-h-[42px] rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink placeholder:text-ink-muted focus:outline-none focus:border-primary"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </AppCard>

        <!-- Grouped Endpoint Cards -->
        <div v-if="groupedEndpoints.length" class="space-y-4">
            <AppCard
                v-for="group in groupedEndpoints"
                :key="group.key"
                :title="group.label"
                :subtitle="locale === 'ar' ? `${group.items.length} مسار متاح` : `${group.items.length} endpoints`"
                :padding="false"
            >
                <template #header>
                    <AppButton
                        variant="soft"
                        size="sm"
                        class="min-h-[38px] sm:min-h-0"
                        @click="copyText(buildBulkText(group.items), `grp-${group.key}`)"
                    >
                        <Check v-if="copiedKey === `grp-${group.key}`" class="w-3.5 h-3.5 text-success shrink-0" :stroke-width="2" />
                        <Copy v-else class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                        <span>{{ copiedKey === `grp-${group.key}` ? (locale === 'ar' ? 'تم النسخ' : 'Copied') : (locale === 'ar' ? 'نسخ القسم' : 'Copy Section') }}</span>
                    </AppButton>
                </template>

                <div class="divide-y divide-border-subtle">
                    <div
                        v-for="(ep, idx) in group.items"
                        :key="`${ep.method}-${ep.path}-${idx}`"
                        class="p-4 space-y-3 hover:bg-canvas/50 transition"
                    >
                        <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-3">
                            <div class="min-w-0 flex-1 space-y-2">
                                <!-- Method + Path -->
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        :class="[
                                            'inline-flex items-center justify-center px-2 py-0.5 rounded-[5px] border font-mono text-xs font-bold shrink-0',
                                            methodClasses(ep.method),
                                        ]"
                                    >
                                        {{ ep.method }}
                                    </span>
                                    <code class="font-mono text-xs sm:text-sm font-semibold text-ink break-all" dir="ltr">
                                        {{ ep.path }}
                                    </code>
                                </div>

                                <!-- Description -->
                                <p class="text-sm text-ink-secondary">
                                    {{ locale === 'ar' ? ep.title_ar : ep.title_en }}
                                </p>

                                <!-- Badges: Auth, Roles, Permission -->
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <AppBadge :variant="ep.auth === 'public' ? 'neutral' : ep.auth === 'bearer' ? 'accent' : 'primary'">
                                        {{ ep.auth === 'public' ? (locale === 'ar' ? 'عام' : 'Public') : ep.auth === 'bearer' ? 'Bearer Token' : 'Session' }}
                                    </AppBadge>
                                    <AppBadge v-for="r in ep.roles" :key="r" variant="neutral">
                                        {{ roleBadgeLabel(r) }}
                                    </AppBadge>
                                    <span
                                        v-if="ep.permission"
                                        class="px-2 py-0.5 rounded-[5px] border border-border bg-surface-subtle font-mono text-[11px] text-ink-secondary"
                                        dir="ltr"
                                    >
                                        {{ ep.permission }}
                                    </span>
                                </div>
                            </div>

                            <!-- Copy Actions -->
                            <div class="grid grid-cols-2 lg:flex items-center gap-2 shrink-0">
                                <AppButton
                                    variant="secondary"
                                    size="sm"
                                    class="min-h-[40px] lg:min-h-0"
                                    @click="copyText(fullUrl(ep.path), `url-${ep.method}-${ep.path}`)"
                                >
                                    <Check v-if="copiedKey === `url-${ep.method}-${ep.path}`" class="w-3.5 h-3.5 text-success shrink-0" :stroke-width="2" />
                                    <Copy v-else class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                                    <span>{{ copiedKey === `url-${ep.method}-${ep.path}` ? (locale === 'ar' ? 'نُسخ!' : 'Copied!') : (locale === 'ar' ? 'نسخ الرابط' : 'Copy URL') }}</span>
                                </AppButton>

                                <AppButton
                                    variant="soft"
                                    size="sm"
                                    class="min-h-[40px] lg:min-h-0"
                                    @click="copyText(buildCurl(ep), `curl-${ep.method}-${ep.path}`)"
                                >
                                    <Check v-if="copiedKey === `curl-${ep.method}-${ep.path}`" class="w-3.5 h-3.5 text-success shrink-0" :stroke-width="2" />
                                    <Terminal v-else class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                                    <span>{{ copiedKey === `curl-${ep.method}-${ep.path}` ? (locale === 'ar' ? 'نُسخ!' : 'Copied!') : (locale === 'ar' ? 'نسخ cURL' : 'Copy cURL') }}</span>
                                </AppButton>
                            </div>
                        </div>

                        <!-- Sample JSON Payload -->
                        <div v-if="ep.body" class="rounded-[5px] border border-border-subtle bg-canvas p-3 space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-ink-muted">
                                    <Code2 class="w-3.5 h-3.5" :stroke-width="1.75" />
                                    <span>{{ locale === 'ar' ? 'نموذج البيانات (JSON Body)' : 'Sample JSON Body' }}</span>
                                </span>
                                <button
                                    type="button"
                                    @click="copyText(JSON.stringify(ep.body, null, 2), `body-${ep.method}-${ep.path}`)"
                                    class="text-[11px] font-medium text-accent hover:underline cursor-pointer"
                                >
                                    {{ copiedKey === `body-${ep.method}-${ep.path}` ? (locale === 'ar' ? '✓ تم نسخ JSON' : '✓ Copied JSON') : (locale === 'ar' ? 'نسخ JSON' : 'Copy JSON') }}
                                </button>
                            </div>
                            <pre class="font-mono text-xs text-ink overflow-x-auto" dir="ltr">{{ JSON.stringify(ep.body, null, 2) }}</pre>
                        </div>
                    </div>
                </div>
            </AppCard>
        </div>

        <AppCard v-else>
            <div class="py-8 text-center space-y-2">
                <Search class="w-6 h-6 text-ink-muted mx-auto" :stroke-width="1.75" />
                <p class="text-sm font-semibold text-ink">
                    {{ locale === 'ar' ? 'لا توجد مسارات مطابقة للتصفية الحالية' : 'No endpoints match the current filters' }}
                </p>
                <AppButton
                    variant="secondary"
                    size="sm"
                    @click="selectedRole = 'all'; selectedModule = 'all'; selectedKind = 'all'; searchQuery = ''"
                >
                    {{ locale === 'ar' ? 'إعادة ضبط الفلاتر' : 'Reset Filters' }}
                </AppButton>
            </div>
        </AppCard>
    </AppLayout>
</template>
