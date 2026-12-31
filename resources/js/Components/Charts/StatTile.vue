<script setup>
import { computed, useId } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp } from 'lucide-vue-next';
import AppNumber from '../UI/AppNumber.vue';
import { useNames } from '../../composables/useNames';

// One number of the dashboard: its change against the time before, and a small line of how it moved.
// The strong one leads the row and wears the dark colour of the logo.
const props = defineProps({
    href: { type: String, required: true },
    label: { type: String, required: true },
    value: { type: Number, required: true },
    unit: { type: String, default: '' },
    note: { type: String, default: '' },
    change: { type: Number, default: null },
    points: { type: Array, required: true },
    strong: { type: Boolean, default: false },
});

const { t } = useNames();
const id = useId();
const moved = computed(() => props.points.some((value) => value));
// Time runs from right to left, like the page
const spots = computed(() => {
    const max = Math.max(...props.points) || 1;
    return props.points.map((value, i) => [100 - (i / (props.points.length - 1)) * 100, 30 - (value / max) * 26]);
});
const line = computed(() => spots.value.map(([x, y], i) => `${i ? 'L' : 'M'}${x.toFixed(1)} ${y.toFixed(1)}`).join(' '));
</script>

<template>
    <Link
        :href="href"
        :class="['group card-link relative flex flex-col min-w-0 p-4 pb-14 rounded-[5px] border border-border bg-surface overflow-hidden focus:outline-none focus-visible:ring-2 focus-visible:ring-accent', strong ? 'logo-panel' : '']"
    >
        <span class="text-xs sm:text-sm text-ink-secondary">{{ label }}</span>
        <span class="mt-1.5 text-xl sm:text-2xl font-bold text-ink leading-tight"><AppNumber :value="Math.round(value)" count /> <span v-if="unit" class="text-sm font-medium text-ink-secondary">{{ unit }}</span></span>
        <span class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-ink-secondary">
            <span v-if="change !== null" class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-[5px] bg-accent-soft text-ink font-semibold">
                <component :is="change < 0 ? ArrowDown : ArrowUp" class="w-3 h-3 text-accent" :stroke-width="2.25" aria-hidden="true" />
                <span class="sr-only">{{ change < 0 ? t('انخفض', 'Down') : t('ارتفع', 'Up') }}</span>
                <bdi><AppNumber :value="Math.abs(change)" />%</bdi>
            </span>
            <span v-if="note">{{ note }}</span>
        </span>
        <svg v-if="moved" :key="line" class="chart-wipe absolute inset-x-0 bottom-0 w-full h-10 text-logo" viewBox="0 0 100 32" preserveAspectRatio="none" aria-hidden="true">
            <defs>
                <linearGradient :id="id" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="currentColor" stop-opacity=".22" /><stop offset="1" stop-color="currentColor" stop-opacity="0" /></linearGradient>
            </defs>
            <path :d="`${line} L0 32 L100 32 Z`" :fill="`url(#${id})`" />
            <path :d="line" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
        </svg>
    </Link>
</template>
