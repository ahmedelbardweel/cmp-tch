<script setup>
// One of two or three answers, side by side
const value = defineModel({ type: [String, Boolean, Number], default: '' });
defineProps({
    // [[value, label], …]
    options: { type: Array, required: true },
    label: { type: String, required: true },
});
</script>

<template>
    <div role="group" :aria-label="label" class="flex rounded-[5px] border border-border overflow-hidden">
        <button
            v-for="[key, text] in options"
            :key="String(key)"
            type="button"
            :aria-pressed="value === key"
            :class="['flex-1 min-h-[44px] px-3 text-sm font-medium transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-accent', value === key ? 'bg-primary text-white' : 'bg-surface text-ink-secondary hover:text-ink hover:bg-surface-subtle']"
            @click="value = key"
        >{{ text }}</button>
    </div>
</template>
