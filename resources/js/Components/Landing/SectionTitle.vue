<script setup>
// The head of every section of the landing page: the title and one line
defineProps({
    title: { type: String, default: '' },
    text: { type: String, default: '' },
});
</script>

<template>
    <div class="text-center max-w-2xl mx-auto space-y-3">
        <h2 class="text-2xl sm:text-[34px] font-bold text-primary-dark leading-snug">{{ title }}</h2>
        <p v-if="text" class="text-sm sm:text-base text-ink-secondary leading-relaxed">{{ text }}</p>
    </div>
</template>
