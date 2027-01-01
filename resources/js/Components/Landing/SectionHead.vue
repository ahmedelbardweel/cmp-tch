<script setup>
// The head of a section of the home page: the title and one line, in the middle
defineProps({
    title: { type: String, default: '' },
    text: { type: String, default: '' },
});
</script>

<template>
    <div class="max-w-3xl mx-auto text-center">
        <h2 class="text-[28px] sm:text-[40px] font-bold text-primary-dark leading-snug">{{ title }}</h2>
        <p v-if="text" class="mt-2 text-[15px] sm:text-[17px] text-ink-secondary leading-relaxed">{{ text }}</p>
    </div>
</template>
