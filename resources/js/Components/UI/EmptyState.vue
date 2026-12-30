<script setup>
import AppIcon from './AppIcon.vue';

// A list with nothing in it: an icon, a few words, and what can be done in the slot
defineProps({
    icon: { type: String, required: true },
    text: { type: String, required: true },
});
</script>

<template>
    <div class="px-4 py-10 flex flex-col items-center gap-4 text-center">
        <span class="w-14 h-14 rounded-[5px] bg-primary-soft text-primary-dark inline-flex items-center justify-center"><AppIcon :name="icon" size="w-7 h-7" :stroke-width="1.5" /></span>
        <p class="text-sm font-medium text-ink">{{ text }}</p>
        <div v-if="$slots.default" class="flex flex-wrap items-center justify-center gap-2"><slot /></div>
    </div>
</template>
