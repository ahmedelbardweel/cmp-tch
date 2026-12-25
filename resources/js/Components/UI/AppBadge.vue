<script setup>
defineProps({
    variant: {
        type: String,
        default: 'neutral', // neutral, primary, accent, success, danger
    },
});

const styles = {
    neutral: 'bg-surface-subtle text-ink-secondary border-border',
    primary: 'bg-primary-soft text-primary-dark border-primary-muted',
    accent: 'bg-accent-soft text-accent-hover border-accent-muted',
    success: 'bg-success-soft text-success border-success/20',
    danger: 'bg-danger-soft text-danger border-danger/20',
};
</script>

<template>
    <span
        :class="[
            'inline-flex items-center gap-1.5 px-2.5 py-0.5 text-xs font-medium rounded-[5px] border',
            styles[variant] || styles.neutral,
        ]"
    >
        <slot />
    </span>
</template>
