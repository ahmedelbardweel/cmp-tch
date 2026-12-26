<script setup>
import { useTheme } from '../../composables/useTheme';
import { useLocale } from '../../composables/useLocale';
import AppIcon from './AppIcon.vue';

defineProps({
    forceDark: {
        type: Boolean,
        default: false,
    },
});

const { isDark, toggleTheme } = useTheme();
const { locale, toggleLocale, t } = useLocale();
</script>

<template>
    <div class="inline-flex items-center gap-1 sm:gap-1.5">
        <!-- Language Toggle -->
        <button
            type="button"
            @click="toggleLocale"
            :class="[
                'h-9 sm:h-8 px-2 sm:px-2.5 inline-flex items-center justify-center text-xs font-medium rounded-[5px] border transition cursor-pointer shrink-0',
                forceDark
                    ? 'border-[#2D3838] bg-[#1B2222]/85 text-[#D1D8D8] hover:text-white hover:bg-[#242E2E]'
                    : 'border-border bg-surface text-ink-secondary hover:text-ink hover:bg-surface-subtle',
            ]"
            :title="locale === 'ar' ? 'Switch to English' : 'التبديل للعربية'"
        >
            {{ locale === 'ar' ? 'EN' : 'عربي' }}
        </button>

        <!-- Light / Dark Toggle -->
        <button
            type="button"
            @click="toggleTheme"
            :class="[
                'h-9 w-9 sm:h-8 sm:w-8 inline-flex items-center justify-center rounded-[5px] border transition cursor-pointer shrink-0',
                forceDark
                    ? 'border-[#2D3838] bg-[#1B2222]/85 text-[#D1D8D8] hover:text-white hover:bg-[#242E2E]'
                    : 'border-border bg-surface text-ink-secondary hover:text-ink hover:bg-surface-subtle',
            ]"
            :aria-label="isDark ? t('theme.switchToLight') : t('theme.switchToDark')"
            :title="isDark ? t('theme.switchToLight') : t('theme.switchToDark')"
        >
            <!-- Sun Icon (shown in dark mode) -->
            <AppIcon v-if="isDark" name="sun" size="w-4 h-4" class="text-accent" />

            <!-- Moon Icon (shown in light mode) -->
            <AppIcon v-else name="moon" size="w-4 h-4" :class="forceDark ? 'text-[#D1D8D8]' : 'text-primary'" />
        </button>
    </div>
</template>
