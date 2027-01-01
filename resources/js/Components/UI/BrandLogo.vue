<script setup>
import { useLocale } from '../../composables/useLocale';

// The logo with its words: one drawing for light pages, and one with light strokes for dark pages.
defineProps({
    subtitle: { type: String, default: '' },
    size: { type: String, default: 'md' }, // sm, md, lg
});

const { t } = useLocale();

const sizes = { sm: 'h-10', md: 'h-11 sm:h-12', lg: 'h-20 sm:h-24' };
</script>

<template>
    <span class="brand-logo inline-flex flex-col gap-1 w-fit select-none shrink-0">
        <img
            v-for="[mode, shown] in [['light', 'dark:hidden'], ['dark', 'hidden dark:block']]"
            :key="mode"
            :src="`/images/brand/logo-${size === 'lg' ? 'lg' : 'sm'}-${mode}.webp`"
            :alt="t('brand.name')"
            width="420"
            height="160"
            :loading="size === 'lg' ? 'lazy' : 'eager'"
            :class="[sizes[size] || sizes.md, shown, 'w-auto max-w-none']"
        />
        <span v-if="subtitle" class="block text-xs text-ink-muted">{{ subtitle }}</span>
    </span>
</template>
