<script setup>
// The head of every section of the landing page: a small label, the title and one line
defineProps({
    badge: { type: String, default: '' },
    title: { type: String, default: '' },
    text: { type: String, default: '' },
});
</script>

<template>
    <div class="text-center max-w-2xl mx-auto space-y-3">
        <p v-if="badge" class="inline-flex items-center gap-2 h-8 px-3.5 rounded-full border border-accent-muted bg-accent-soft text-accent text-xs sm:text-sm font-semibold">
            <span class="w-1.5 h-1.5 rounded-full bg-logo" aria-hidden="true" />
            {{ badge }}
        </p>
        <h2 class="text-2xl sm:text-[34px] font-bold text-primary-dark leading-snug">{{ title }}</h2>
        <p v-if="text" class="text-sm sm:text-base text-ink-secondary leading-relaxed">{{ text }}</p>
    </div>
</template>
