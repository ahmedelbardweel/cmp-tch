<script setup>
import { computed } from 'vue';
import AppNumber from '../UI/AppNumber.vue';

// The first few, longest bar on top. The number stands beside every bar, so nothing needs pointing at.
const props = defineProps({
    // [{ name, note, total }]
    rows: { type: Array, required: true },
});
const max = computed(() => Math.max(...props.rows.map((row) => row.total), 1));
</script>

<template>
    <ol class="space-y-3.5">
        <li v-for="(row, i) in rows" :key="`${row.name}-${row.note}`" class="space-y-1.5">
            <p class="flex items-baseline justify-between gap-3 text-sm">
                <span class="min-w-0 text-ink">{{ row.name }} <span v-if="row.note" class="text-xs text-ink-secondary">{{ row.note }}</span></span>
                <strong class="shrink-0 text-ink tabular-nums"><AppNumber :value="row.total" count /></strong>
            </p>
            <div class="h-2 rounded-[4px] bg-accent-soft overflow-hidden" aria-hidden="true">
                <div class="chart-reach transition-[width] duration-500 h-full rounded-e-[4px] bg-logo" :style="{ width: `${(row.total / max) * 100}%`, animationDelay: `${i * 60}ms` }" />
            </div>
        </li>
    </ol>
</template>
