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
    <section class="bg-surface border border-border rounded-[5px]">
        <header
            v-if="title || $slots.header"
            class="px-5 py-4 border-b border-border-subtle flex items-center justify-between gap-4"
        >
            <div>
                <h2 v-if="title" class="text-base font-semibold text-ink">{{ title }}</h2>
                <p v-if="subtitle" class="text-xs text-ink-muted mt-0.5">{{ subtitle }}</p>
            </div>
            <slot name="header" />
        </header>

        <div :class="padding ? 'p-5' : ''">
            <slot />
        </div>
    </section>
</template>
