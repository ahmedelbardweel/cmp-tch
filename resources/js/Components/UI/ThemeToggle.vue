<script setup>
import { useTheme } from '../../composables/useTheme';
import { useLocale } from '../../composables/useLocale';

const { isDark, toggleTheme } = useTheme();
const { t } = useLocale();
// Clockwise, each from the sun outwards
const rays = ['M12 4V2', 'm17.66 6.34 1.41-1.41', 'M20 12h2', 'm17.66 17.66 1.41 1.41', 'M12 20v2', 'm6.34 17.66-1.41 1.41', 'M4 12H2', 'M6.34 6.34 4.93 4.93'];
</script>

<template>
    <div class="inline-flex items-center gap-1 sm:gap-1.5">
        <!-- Light / Dark Toggle -->
        <button
            type="button"
            @click="toggleTheme"
            class="h-10 w-10 inline-flex items-center justify-center rounded-full border border-border bg-surface text-ink-secondary hover:text-ink hover:bg-surface-subtle transition cursor-pointer shrink-0"
            :aria-label="isDark ? t('theme.switchToLight') : t('theme.switchToDark')"
            :title="isDark ? t('theme.switchToLight') : t('theme.switchToDark')"
        >
            <!-- The sun in dark mode and the moon in light mode: what the button brings. One sets while the other rises. -->
            <svg :class="['theme-icon w-4 h-4', isDark ? 'is-sun text-accent' : 'is-moon text-primary']" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <g class="theme-sun">
                    <circle cx="12" cy="12" r="4" />
                    <path v-for="(ray, i) in rays" :key="ray" :d="ray" pathLength="1" :style="{ '--ray': i }" />
                </g>
                <path class="theme-moon" d="M20.985 12.486a9 9 0 1 1-9.473-9.472c.405-.022.617.46.402.803a6 6 0 0 0 8.268 8.268c.344-.215.825-.004.803.401" />
            </svg>
        </button>
    </div>
</template>
