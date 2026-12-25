<script setup>
defineProps({
    variant: {
        type: String,
        default: 'info', // info, success, warning, danger
    },
    title: {
        type: String,
        default: '',
    },
});

const styles = {
    info: 'bg-primary-soft border-border text-primary-dark',
    success: 'bg-success-soft border-success/25 text-success',
    warning: 'bg-accent-soft border-accent-muted text-accent-hover',
    danger: 'bg-danger-soft border-danger/25 text-danger',
};
</script>

<template>
    <div :class="['rounded-[5px] border px-4 py-3 text-sm', styles[variant] || styles.info]">
        <p v-if="title" class="font-semibold mb-0.5">{{ title }}</p>
        <div class="text-ink-secondary">
            <slot />
        </div>
    </div>
</template>
