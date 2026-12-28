<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { useLocale } from '../composables/useLocale';
import { useTheme } from '../composables/useTheme';
import BrandLogo from '../Components/UI/BrandLogo.vue';
import ThemeLocaleControls from '../Components/UI/ThemeLocaleControls.vue';
import AppButton from '../Components/UI/AppButton.vue';
import AppInput from '../Components/UI/AppInput.vue';
import AppSelect from '../Components/UI/AppSelect.vue';
import AppTextarea from '../Components/UI/AppTextarea.vue';
import AppCard from '../Components/UI/AppCard.vue';
import AppBadge from '../Components/UI/AppBadge.vue';
import AppAlert from '../Components/UI/AppAlert.vue';
import AppMenu from '../Components/UI/AppMenu.vue';

const { t } = useLocale();
const { isDark } = useTheme();

const activeSection = ref('overview');
const dropdownOpen = ref(false);
const copiedHex = ref('');

const sampleName = ref('');
const sampleEmail = ref('teacher@cmptch.sa');
const sampleGrade = ref('high');
const sampleNotes = ref('');

const sections = computed(() => [
    { key: 'overview', label: t('ds.sections.overview') },
    { key: 'typography', label: t('ds.sections.typography') },
    { key: 'menus', label: t('ds.sections.menus'), badge: t('ds.sections.menusBadge') },
    { key: 'buttons', label: t('ds.sections.buttons') },
    { key: 'inputs', label: t('ds.sections.inputs') },
    { key: 'surfaces', label: t('ds.sections.surfaces') },
]);

const brandColors = computed(() => [
    {
        name: t('ds.overview.colors.primary.name'),
        token: '--color-primary',
        hex: isDark.value ? '#5D7272' : '#485858',
        desc: t('ds.overview.colors.primary.desc'),
    },
    {
        name: t('ds.overview.colors.primaryDark.name'),
        token: '--color-primary-dark',
        hex: isDark.value ? '#EEF2F2' : '#2C3737',
        desc: t('ds.overview.colors.primaryDark.desc'),
    },
    {
        name: t('ds.overview.colors.primarySoft.name'),
        token: '--color-primary-soft',
        hex: isDark.value ? '#232E2E' : '#F1F4F4',
        desc: t('ds.overview.colors.primarySoft.desc'),
    },
    {
        name: t('ds.overview.colors.accent.name'),
        token: '--color-accent',
        hex: isDark.value ? '#D98A3A' : '#C87828',
        desc: t('ds.overview.colors.accent.desc'),
    },
    {
        name: t('ds.overview.colors.accentSoft.name'),
        token: '--color-accent-soft',
        hex: isDark.value ? '#2E2318' : '#FBF4EC',
        desc: t('ds.overview.colors.accentSoft.desc'),
    },
]);

const neutralColors = computed(() => [
    { name: t('ds.overview.neutrals.canvas'), token: '--color-canvas', hex: isDark.value ? '#141919' : '#F9FAFA' },
    { name: t('ds.overview.neutrals.surface'), token: '--color-surface', hex: isDark.value ? '#1B2222' : '#FFFFFF' },
    { name: t('ds.overview.neutrals.border'), token: '--color-border', hex: isDark.value ? '#2D3838' : '#E5E7EB' },
    { name: t('ds.overview.neutrals.ink'), token: '--color-ink', hex: isDark.value ? '#EEF2F2' : '#242E2E' },
    { name: t('ds.overview.neutrals.inkSecondary'), token: '--color-ink-secondary', hex: isDark.value ? '#B4C0C0' : '#5C6969' },
]);

const copyHex = async (hex) => {
    try {
        await navigator.clipboard.writeText(hex);
        copiedHex.value = hex;
        setTimeout(() => {
            if (copiedHex.value === hex) copiedHex.value = '';
        }, 1500);
    } catch {
        // Clipboard unavailable
    }
};

const scrollTo = (key) => {
    activeSection.value = key;
    const el = document.getElementById(key);
    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
};
</script>

<template>
    <Head :title="t('ds.pageTitle')" />

    <div class="min-h-screen bg-canvas">
        <!-- Top Header -->
        <header class="sticky top-0 z-20 bg-surface/95 backdrop-blur border-b border-border">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
                <Link href="/" class="hover:opacity-90 transition">
                    <BrandLogo :subtitle="t('brand.designSystemSubtitle')" />
                </Link>

                <div class="flex items-center gap-2">
                    <ThemeLocaleControls />
                    <Link
                        href="/"
                        class="hidden sm:inline-flex px-3.5 py-1.5 text-sm text-ink-secondary hover:text-ink rounded-[5px] border border-transparent hover:border-border transition"
                    >
                        {{ t('nav.home') }}
                    </Link>
                    <Link
                        href="/login"
                        class="px-3.5 py-1.5 text-sm font-medium text-white bg-primary hover:bg-primary-hover rounded-[5px] transition"
                    >
                        {{ t('nav.login') }}
                    </Link>
                </div>
            </div>
        </header>

        <!-- Main Layout -->
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-8 grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Sidebar Menu -->
            <aside class="lg:col-span-3 lg:sticky lg:top-24 space-y-4">
                <AppMenu :items="sections" :active-key="activeSection" @select="scrollTo" />

                <div class="bg-surface border border-border rounded-[5px] p-4 space-y-2 text-xs text-ink-secondary">
                    <p class="font-semibold text-ink">{{ t('ds.rulesTitle') }}</p>
                    <ul class="space-y-1.5 list-disc list-inside">
                        <li v-for="rule in t('ds.rules')" :key="rule">{{ rule }}</li>
                    </ul>
                </div>
            </aside>

            <!-- Content -->
            <main class="lg:col-span-9 space-y-6">
                <!-- 1. Identity & Colors -->
                <AppCard
                    id="overview"
                    :title="t('ds.overview.title')"
                    :subtitle="t('ds.overview.subtitle')"
                >
                    <div class="space-y-6">
                        <div class="flex flex-wrap items-center justify-between gap-4 p-4 rounded-[5px] bg-canvas border border-border">
                            <BrandLogo size="lg" :subtitle="t('brand.tagline')" />
                            <div class="flex flex-wrap gap-2">
                                <AppBadge variant="primary">{{ t('ds.overview.badges')[0] }}</AppBadge>
                                <AppBadge variant="accent">{{ t('ds.overview.badges')[1] }}</AppBadge>
                                <AppBadge variant="neutral">{{ t('ds.overview.badges')[2] }}</AppBadge>
                            </div>
                        </div>

                        <div>
                            <h3 class="text-sm font-semibold text-ink mb-3">{{ t('ds.overview.brandColorsTitle') }}</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                <button
                                    v-for="color in brandColors"
                                    :key="color.token"
                                    type="button"
                                    @click="copyHex(color.hex)"
                                    class="text-start bg-surface border border-border rounded-[5px] p-3 hover:border-border-strong transition cursor-pointer"
                                >
                                    <div
                                        class="h-12 w-full rounded-[5px] border border-border-subtle mb-2.5"
                                        :style="{ backgroundColor: color.hex }"
                                    />
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-sm font-medium text-ink">{{ color.name }}</span>
                                        <span class="text-xs font-mono text-ink-muted">
                                            {{ copiedHex === color.hex ? t('ds.overview.copied') : color.hex }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-ink-muted mt-1">{{ color.desc }}</p>
                                </button>
                            </div>
                        </div>

                        <div>
                            <h3 class="text-sm font-semibold text-ink mb-3">{{ t('ds.overview.neutralColorsTitle') }}</h3>
                            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                                <button
                                    v-for="color in neutralColors"
                                    :key="color.token"
                                    type="button"
                                    @click="copyHex(color.hex)"
                                    class="text-start bg-surface border border-border rounded-[5px] p-2.5 hover:border-border-strong transition cursor-pointer"
                                >
                                    <div
                                        class="h-9 w-full rounded-[5px] border border-border mb-2"
                                        :style="{ backgroundColor: color.hex }"
                                    />
                                    <p class="text-xs font-medium text-ink truncate">{{ color.name }}</p>
                                    <p class="text-[11px] font-mono text-ink-muted mt-0.5">
                                        {{ copiedHex === color.hex ? t('ds.overview.copied') : color.hex }}
                                    </p>
                                </button>
                            </div>
                        </div>
                    </div>
                </AppCard>

                <!-- 2. Typography -->
                <AppCard
                    id="typography"
                    :title="t('ds.typography.title')"
                    :subtitle="t('ds.typography.subtitle')"
                >
                    <div class="divide-y divide-border-subtle">
                        <div class="py-3 flex flex-col sm:flex-row sm:items-baseline justify-between gap-2">
                            <p class="text-2xl font-bold text-primary-dark">{{ t('ds.typography.h1') }}</p>
                            <span class="text-xs font-mono text-ink-muted">24px / Bold (700)</span>
                        </div>
                        <div class="py-3 flex flex-col sm:flex-row sm:items-baseline justify-between gap-2">
                            <p class="text-xl font-semibold text-ink">{{ t('ds.typography.h2') }}</p>
                            <span class="text-xs font-mono text-ink-muted">20px / SemiBold (600)</span>
                        </div>
                        <div class="py-3 flex flex-col sm:flex-row sm:items-baseline justify-between gap-2">
                            <p class="text-base font-medium text-ink">{{ t('ds.typography.h3') }}</p>
                            <span class="text-xs font-mono text-ink-muted">16px / Medium (500)</span>
                        </div>
                        <div class="py-3 flex flex-col sm:flex-row sm:items-baseline justify-between gap-2">
                            <p class="text-sm text-ink-secondary leading-relaxed">{{ t('ds.typography.body') }}</p>
                            <span class="text-xs font-mono text-ink-muted shrink-0">14px / Regular (400)</span>
                        </div>
                        <div class="py-3 flex flex-col sm:flex-row sm:items-baseline justify-between gap-2">
                            <p class="text-xs text-ink-muted">{{ t('ds.typography.caption') }}</p>
                            <span class="text-xs font-mono text-ink-muted">12px / Regular (400)</span>
                        </div>
                    </div>
                </AppCard>

                <!-- 3. Menus -->
                <AppCard
                    id="menus"
                    :title="t('ds.menus.title')"
                    :subtitle="t('ds.menus.subtitle')"
                >
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <p class="text-xs font-medium text-ink-muted">{{ t('ds.menus.sidebarLabel') }}</p>
                            <AppMenu :items="t('ds.menus.sidebarItems')" active-key="1" />
                        </div>

                        <div class="space-y-2">
                            <p class="text-xs font-medium text-ink-muted">{{ t('ds.menus.dropdownLabel') }}</p>
                            <div class="relative inline-block">
                                <AppButton variant="secondary" @click="dropdownOpen = !dropdownOpen">
                                    {{ t('ds.menus.dropdownButton') }}
                                    <span class="text-xs text-ink-muted">▾</span>
                                </AppButton>

                                <div
                                    v-if="dropdownOpen"
                                    class="mt-1.5 w-52 bg-surface border border-border rounded-[5px] p-1.5 shadow-sm space-y-0.5"
                                >
                                    <button
                                        type="button"
                                        @click="dropdownOpen = false"
                                        class="w-full text-start px-3 py-2 text-sm text-ink hover:bg-primary-soft rounded-[5px] transition cursor-pointer"
                                    >
                                        {{ t('ds.menus.dropdownEdit') }}
                                    </button>
                                    <button
                                        type="button"
                                        @click="dropdownOpen = false"
                                        class="w-full text-start px-3 py-2 text-sm text-ink hover:bg-primary-soft rounded-[5px] transition cursor-pointer"
                                    >
                                        {{ t('ds.menus.dropdownPreview') }}
                                    </button>
                                    <div class="my-1 border-t border-border-subtle" />
                                    <button
                                        type="button"
                                        @click="dropdownOpen = false"
                                        class="w-full text-start px-3 py-2 text-sm text-danger hover:bg-danger-soft rounded-[5px] transition cursor-pointer"
                                    >
                                        {{ t('ds.menus.dropdownArchive') }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </AppCard>

                <!-- 4. Buttons & Badges -->
                <AppCard
                    id="buttons"
                    :title="t('ds.buttons.title')"
                    :subtitle="t('ds.buttons.subtitle')"
                >
                    <div class="space-y-5">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <AppButton variant="primary">{{ t('ds.buttons.primary') }}</AppButton>
                            <AppButton variant="accent">{{ t('ds.buttons.accent') }}</AppButton>
                            <AppButton variant="secondary">{{ t('ds.buttons.secondary') }}</AppButton>
                            <AppButton variant="ghost">{{ t('ds.buttons.ghost') }}</AppButton>
                            <AppButton variant="danger">{{ t('ds.buttons.danger') }}</AppButton>
                            <AppButton variant="primary" disabled>{{ t('ds.buttons.disabled') }}</AppButton>
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5 pt-2 border-t border-border-subtle">
                            <AppButton variant="primary" size="sm">{{ t('ds.buttons.sm') }}</AppButton>
                            <AppButton variant="primary" size="md">{{ t('ds.buttons.md') }}</AppButton>
                            <AppButton variant="primary" size="lg">{{ t('ds.buttons.lg') }}</AppButton>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-border-subtle">
                            <AppBadge variant="neutral">{{ t('ds.buttons.badges.neutral') }}</AppBadge>
                            <AppBadge variant="primary">{{ t('ds.buttons.badges.primary') }}</AppBadge>
                            <AppBadge variant="accent">{{ t('ds.buttons.badges.accent') }}</AppBadge>
                            <AppBadge variant="success">{{ t('ds.buttons.badges.success') }}</AppBadge>
                            <AppBadge variant="danger">{{ t('ds.buttons.badges.danger') }}</AppBadge>
                        </div>
                    </div>
                </AppCard>

                <!-- 5. Inputs -->
                <AppCard
                    id="inputs"
                    :title="t('ds.inputs.title')"
                    :subtitle="t('ds.inputs.subtitle')"
                >
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <AppInput
                            v-model="sampleName"
                            :label="t('ds.inputs.lessonName')"
                            :placeholder="t('ds.inputs.lessonPlaceholder')"
                            :hint="t('ds.inputs.lessonHint')"
                            required
                        />
                        <AppInput
                            v-model="sampleEmail"
                            type="email"
                            :label="t('ds.inputs.email')"
                            placeholder="name@example.com"
                        />
                        <AppSelect
                            v-model="sampleGrade"
                            :label="t('ds.inputs.stage')"
                            :options="t('ds.inputs.stages')"
                        />
                        <AppInput
                            :model-value="t('ds.inputs.errorValue')"
                            placeholder="مثال: ورقة عمل بايثون"
                            :label="t('ds.inputs.errorField')"
                            :error="t('ds.inputs.errorMessage')"
                        />
                        <div class="sm:col-span-2">
                            <AppTextarea
                                v-model="sampleNotes"
                                :label="t('ds.inputs.notes')"
                                :placeholder="t('ds.inputs.notesPlaceholder')"
                            />
                        </div>
                    </div>
                </AppCard>

                <!-- 6. Surfaces, Alerts & Table -->
                <AppCard
                    id="surfaces"
                    :title="t('ds.surfaces.title')"
                    :subtitle="t('ds.surfaces.subtitle')"
                >
                    <div class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <AppAlert variant="info" :title="t('ds.surfaces.alerts.infoTitle')">
                                {{ t('ds.surfaces.alerts.infoBody') }}
                            </AppAlert>
                            <AppAlert variant="warning" :title="t('ds.surfaces.alerts.warningTitle')">
                                {{ t('ds.surfaces.alerts.warningBody') }}
                            </AppAlert>
                            <AppAlert variant="success" :title="t('ds.surfaces.alerts.successTitle')">
                                {{ t('ds.surfaces.alerts.successBody') }}
                            </AppAlert>
                            <AppAlert variant="danger" :title="t('ds.surfaces.alerts.dangerTitle')">
                                {{ t('ds.surfaces.alerts.dangerBody') }}
                            </AppAlert>
                        </div>

                        <div class="overflow-x-auto border border-border rounded-[5px]">
                            <table class="w-full text-sm text-start">
                                <thead class="bg-surface-subtle border-b border-border text-ink-secondary">
                                    <tr>
                                        <th class="px-4 py-2.5 font-medium text-start">{{ t('ds.surfaces.table.course') }}</th>
                                        <th class="px-4 py-2.5 font-medium text-start">{{ t('ds.surfaces.table.stage') }}</th>
                                        <th class="px-4 py-2.5 font-medium text-start">{{ t('ds.surfaces.table.status') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-border-subtle bg-surface">
                                    <tr
                                        v-for="course in t('ds.surfaces.table.rows')"
                                        :key="course.title"
                                        class="hover:bg-canvas transition"
                                    >
                                        <td class="px-4 py-3 font-medium text-ink">{{ course.title }}</td>
                                        <td class="px-4 py-3 text-ink-secondary">{{ course.stage }}</td>
                                        <td class="px-4 py-3">
                                            <AppBadge :variant="course.variant">{{ course.status }}</AppBadge>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </AppCard>
            </main>
        </div>
    </div>
</template>
