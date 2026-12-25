<script setup>
import { useLocale } from '../../composables/useLocale';

defineProps({
    showTitle: {
        type: Boolean,
        default: true,
    },
    subtitle: {
        type: String,
        default: '',
    },
    size: {
        type: String,
        default: 'md', // sm, md, lg
    },
});

const { t } = useLocale();

const sizeClasses = {
    sm: 'h-7 w-7 sm:h-8 sm:w-8',
    md: 'h-8 w-8 sm:h-10 sm:w-10',
    lg: 'h-10 w-10 sm:h-12 sm:w-12',
};
</script>

<template>
    <div class="inline-flex items-center gap-1.5 select-none shrink-0">
        <img
            src="/images/logo.png"
            :alt="t('brand.name')"
            :class="[sizeClasses[size] || sizeClasses.md, 'object-contain shrink-0']"
        />
        <div v-if="showTitle" class="leading-none">
            <span class="block font-semibold text-accent text-sm sm:text-base tracking-tight whitespace-nowrap pt-1">
                {{ t('brand.name') }}
            </span>
            <span v-if="subtitle" class="block text-xs text-ink-muted mt-0.5">
                {{ subtitle }}
            </span>
        </div>
    </div>
</template>
