<script setup>
import { computed } from 'vue';

// One of two or three answers, side by side. The mark slides to the one chosen.
const value = defineModel({ type: [String, Boolean, Number], default: '' });
const props = defineProps({
    // [[value, label], …]
    options: { type: Array, required: true },
    label: { type: String, required: true },
});
const at = computed(() => props.options.findIndex(([key]) => key === value.value));
</script>

<template>
    <div role="group" :aria-label="label" class="relative flex rounded-[5px] border border-border bg-surface overflow-hidden">
        <span v-if="at >= 0" class="absolute inset-y-0 bg-primary transition-[inset-inline-start] duration-300 ease-spring" :style="{ width: `${100 / options.length}%`, insetInlineStart: `${(100 / options.length) * at}%` }" aria-hidden="true" />
        <button
            v-for="[key, text] in options"
            :key="String(key)"
            type="button"
            :aria-pressed="value === key"
            :class="['relative flex-1 min-w-0 min-h-[44px] px-3 text-sm font-medium transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-accent', value === key ? 'text-white' : 'text-ink-secondary hover:text-ink']"
            @click="value = key"
        >{{ text }}</button>
    </div>
</template>
