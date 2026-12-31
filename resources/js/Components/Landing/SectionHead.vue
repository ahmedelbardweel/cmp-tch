<script setup>
// The head of a section of the home page: a word in orange, the title, and one line
defineProps({
    label: { type: String, default: '' },
    title: { type: String, default: '' },
    text: { type: String, default: '' },
});
</script>

<template>
    <div>
        <p class="text-[15px] font-semibold text-accent leading-relaxed">{{ label }}</p>
        <h2 class="mt-1 text-[28px] sm:text-[40px] font-bold text-primary-dark leading-snug">{{ title }}</h2>
        <p v-if="text" class="mt-2 text-[15px] sm:text-[17px] text-ink-secondary leading-relaxed">{{ text }}</p>
    </div>
</template>
