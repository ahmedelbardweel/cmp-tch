<script setup>
import { computed } from 'vue';

const props = defineProps({
    variant: {
        type: String,
        default: 'primary', // primary, accent, secondary, ghost, danger
    },
    size: {
        type: String,
        default: 'md', // sm, md, lg
    },
    type: {
        type: String,
        default: 'button',
    },
    disabled: {
        type: Boolean,
        default: false,
    },
});

const classes = computed(() => {
    const base =
        'inline-flex items-center justify-center gap-2 font-medium rounded-[5px] transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-primary/20 disabled:opacity-50 disabled:pointer-events-none cursor-pointer';

    const variants = {
        primary: 'bg-primary text-white border border-primary hover:bg-primary-hover',
        accent: 'bg-accent text-white border border-accent hover:bg-accent-hover',
        secondary: 'bg-surface text-ink border border-border hover:bg-surface-subtle hover:border-border-strong',
        soft: 'bg-primary-soft text-primary-dark border border-transparent hover:bg-primary-muted',
        ghost: 'bg-transparent text-ink-secondary border border-transparent hover:bg-primary-soft hover:text-primary-dark',
        // Quiet, so the main action beside it is the one that stands out
        danger: 'is-danger bg-danger/10 text-danger border border-danger/30 hover:border-danger',
    };

    const sizes = {
        sm: 'min-h-[36px] sm:min-h-0 px-3 py-1.5 text-xs',
        md: 'min-h-[42px] sm:min-h-0 px-4 py-2 text-sm',
        lg: 'min-h-[44px] px-5 py-2.5 text-base',
    };

    return [base, variants[props.variant] || variants.primary, sizes[props.size] || sizes.md];
});
</script>

<template>
    <button :type="type" :disabled="disabled" :class="classes">
        <slot />
    </button>
</template>
