<script setup>
defineProps({
    title: {
        type: String,
        default: '',
    },
    subtitle: {
        type: String,
        default: '',
    },
    padding: {
        type: Boolean,
        default: true,
    },
});
</script>

<template>
    <section class="bg-surface border border-border rounded-[5px] min-w-0">
        <header
            v-if="title || $slots.header"
            class="px-4 sm:px-5 py-3.5 sm:py-4 border-b border-border-subtle flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 sm:gap-4"
        >
            <div class="min-w-0">
                <h2 v-if="title" class="text-base font-semibold text-ink break-words">{{ title }}</h2>
                <p v-if="subtitle" class="text-xs text-ink-muted mt-0.5 leading-relaxed">{{ subtitle }}</p>
            </div>
            <div v-if="$slots.header" class="flex flex-wrap items-center gap-2 shrink-0">
                <slot name="header" />
            </div>
        </header>

        <div :class="padding ? 'p-4 sm:p-5' : ''">
            <slot />
        </div>
    </section>
</template>
