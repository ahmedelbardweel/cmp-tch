<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import NumberFlow from '@number-flow/vue';

// A number whose digits roll to the new value when it changes.
// `count` also rolls it up from zero the first time it is seen: for totals, never for prices.
const props = defineProps({
    value: { type: [Number, String], default: 0 },
    count: { type: Boolean, default: false },
    // The value it had before, for a number that appears in place of another
    from: { type: [Number, String], default: null },
});

const real = computed(() => Number(props.value) || 0);
// "99.00" keeps its two digits; a plain total shows none it does not have
const format = computed(() => {
    const digits = typeof props.value === 'string' ? (props.value.split('.')[1] || '').length : 0;
    return { minimumFractionDigits: digits, maximumFractionDigits: Math.max(digits, 2) };
});

const el = ref(null);
const seen = ref(!props.count && props.from === null);
const shown = ref(seen.value ? real.value : Number(props.from) || 0);
let watcher = null;
onMounted(() => {
    if (seen.value) return;
    watcher = new IntersectionObserver(([entry]) => {
        if (!entry.isIntersecting) return;
        watcher.disconnect();
        seen.value = true;
        shown.value = real.value;
    });
    watcher.observe(el.value);
});
onUnmounted(() => watcher?.disconnect());
watch(real, (value) => { if (seen.value) shown.value = value; });
</script>

<template>
    <span ref="el" class="tabular-nums"><NumberFlow :value="shown" :format="format" locales="en-US" :transform-timing="{ duration: 650, easing: 'cubic-bezier(0.2, 0.7, 0.2, 1)' }" /></span>
</template>
