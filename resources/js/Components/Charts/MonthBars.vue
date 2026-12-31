<script setup>
import { computed, ref } from 'vue';
import { useNames } from '../../composables/useNames';

// Twelve months, each beside the same month a year earlier. Pointing at a month, or pressing it, shows its amounts.
const props = defineProps({
    // [{ month: '2026-03', now, before }]
    rows: { type: Array, required: true },
    unit: { type: String, default: '' },
});

const { t, locale } = useNames();
const open = ref(null);

const number = (value) => Number(value).toLocaleString('en-US', { maximumFractionDigits: 0 });
const short = (value) => (value >= 10000 ? `${Number((value / 1000).toFixed(1))}K` : number(value));

// The top line is a round number at or above the highest bar
const step = computed(() => {
    const max = Math.max(...props.rows.flatMap((row) => [row.now, row.before]), 1);
    const size = 10 ** Math.floor(Math.log10(max / 4));
    return Math.max(1, [1, 2, 2.5, 5, 10].map((n) => n * size).find((n) => n * 4 >= max));
});
const lines = computed(() => [4, 3, 2, 1, 0].map((n) => n * step.value));
const height = (value) => (value ? `max(3px, ${(value / (step.value * 4)) * 100}%)` : '0');

const name = (month, long) => new Date(`${month}-01T12:00:00`).toLocaleDateString(locale.value === 'ar' ? 'ar-SA-u-ca-gregory-nu-latn' : 'en-GB', long ? { month: 'long', year: 'numeric' } : { month: 'short' });
const yearBefore = (month) => `${Number(month.slice(0, 4)) - 1}${month.slice(4)}`;
const said = (row) => `${name(row.month, true)}: ${number(row.now)} ${props.unit}. ${name(yearBefore(row.month), true)}: ${number(row.before)} ${props.unit}`;
</script>

<template>
    <div>
        <ul class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-ink-secondary">
            <li class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-[2px] bg-logo" />{{ t('آخر 12 شهرًا', 'Last 12 months') }}</li>
            <li class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-[2px] bg-primary/35 dark:bg-primary/80" />{{ t('السنة التي قبلها', 'The year before') }}</li>
        </ul>

        <div class="mt-4 flex gap-2" @mouseleave="open = null">
            <div class="h-48 sm:h-56 flex flex-col justify-between text-xs text-ink-muted tabular-nums text-end" aria-hidden="true">
                <span v-for="line in lines" :key="line" class="h-0 flex items-center justify-end">{{ short(line) }}</span>
            </div>
            <div class="relative flex-1 min-w-0">
                <div class="absolute inset-x-0 top-0 h-48 sm:h-56 flex flex-col justify-between" aria-hidden="true">
                    <span v-for="line in lines" :key="line" class="h-px bg-border-subtle" />
                </div>
                <div class="relative flex" data-still>
                    <button
                        v-for="(row, i) in rows"
                        :key="row.month"
                        type="button"
                        class="group relative flex-1 min-w-0 cursor-pointer focus:outline-none"
                        :aria-label="said(row)"
                        @mouseenter="open = i"
                        @focus="open = i"
                        @click="open = i"
                        @blur="open = null"
                    >
                        <span :class="['h-48 sm:h-56 flex items-end justify-center gap-0.5 rounded-t-mini transition-colors', open === i ? 'bg-accent-soft' : '']">
                            <span class="chart-grow w-[38%] max-w-3.5 rounded-t-mini bg-logo" :style="{ height: height(row.now), animationDelay: `${i * 35}ms` }" />
                            <span class="chart-grow w-[38%] max-w-3.5 rounded-t-mini bg-primary/35 dark:bg-primary/80" :style="{ height: height(row.before), animationDelay: `${i * 35}ms` }" />
                        </span>
                        <span :class="['block pt-2 text-xs whitespace-nowrap', open === i ? 'text-ink font-semibold' : 'text-ink-muted', i % 2 ? 'max-sm:invisible' : '']"><span class="absolute start-1/2 ltr:-translate-x-1/2 rtl:translate-x-1/2">{{ name(row.month) }}</span>&nbsp;</span>
                    </button>
                </div>
                <div
                    v-if="open !== null"
                    class="sheet fade-in pointer-events-none absolute z-10 -top-2 w-max max-w-[220px] rounded-ctl border border-border bg-surface px-3 py-2 text-xs shadow-sm"
                    :style="open < rows.length / 2 ? { insetInlineStart: `calc(${((open + 1) / rows.length) * 100}% + 4px)` } : { insetInlineEnd: `calc(${((rows.length - open) / rows.length) * 100}% + 4px)` }"
                    aria-hidden="true"
                >
                    <p class="flex items-center gap-1.5 text-ink"><span class="w-2 h-2 rounded-[2px] bg-logo" />{{ name(rows[open].month, true) }} <strong class="ms-auto ps-3">{{ number(rows[open].now) }} {{ unit }}</strong></p>
                    <p class="mt-1 flex items-center gap-1.5 text-ink-secondary"><span class="w-2 h-2 rounded-[2px] bg-primary/35 dark:bg-primary/80" />{{ name(yearBefore(rows[open].month), true) }} <span class="ms-auto ps-3">{{ number(rows[open].before) }} {{ unit }}</span></p>
                </div>
            </div>
        </div>
    </div>
</template>
