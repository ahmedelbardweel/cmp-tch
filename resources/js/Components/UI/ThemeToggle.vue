<script setup>
import { useTheme } from '../../composables/useTheme';
import { useLocale } from '../../composables/useLocale';
import AppIcon from './AppIcon.vue';

const { isDark, toggleTheme } = useTheme();
const { t } = useLocale();
</script>

<template>
    <div class="inline-flex items-center gap-1 sm:gap-1.5">
        <!-- Light / Dark Toggle -->
        <button
            type="button"
            @click="toggleTheme"
            class="h-10 w-10 inline-flex items-center justify-center rounded-[5px] border border-border bg-surface text-ink-secondary hover:text-ink hover:bg-surface-subtle transition cursor-pointer shrink-0"
            :aria-label="isDark ? t('theme.switchToLight') : t('theme.switchToDark')"
            :title="isDark ? t('theme.switchToLight') : t('theme.switchToDark')"
        >
            <!-- Sun Icon (shown in dark mode) -->
            <AppIcon v-if="isDark" name="sun" size="w-4 h-4" class="text-accent" />

            <!-- Moon Icon (shown in light mode) -->
            <AppIcon v-else name="moon" size="w-4 h-4" class="text-primary" />
        </button>
    </div>
</template>
