<script setup>
import { computed, ref } from 'vue';
import AppNumber from '../UI/AppNumber.vue';
import { useNames } from '../../composables/useNames';

// Twelve months, each beside the same month a year earlier. Pointing at a month, or pressing it, shows its amounts
// and quiets the others. The two names above are switches: either year can be put away.
const props = defineProps({
    // [{ month: '2026-03', now, before }]
    rows: { type: Array, required: true },
    unit: { type: String, default: '' },
});

const { t, locale } = useNames();
const open = ref(null);
const shown = ref({ now: true, before: true });

const series = computed(() => [
    { key: 'now', name: t('آخر 12 شهرًا', 'Last 12 months'), look: 'bg-logo' },
    { key: 'before', name: t('السنة التي قبلها', 'The year before'), look: 'chart-hatch' },
]);
const drawn = computed(() => series.value.filter(({ key }) => shown.value[key]));
const toggle = (key) => {
    // One of them always stays
    if (shown.value[key] && drawn.value.length === 1) return;
    shown.value = { ...shown.value, [key]: !shown.value[key] };
};

const number = (value) => Number(value).toLocaleString('en-US', { maximumFractionDigits: 0 });
const short = (value) => (value >= 10000 ? `${Number((value / 1000).toFixed(1))}K` : number(value));
const total = (key) => props.rows.reduce((sum, row) => sum + row[key], 0);
const best = computed(() => props.rows.reduce((top, row, i) => (row.now > (props.rows[top]?.now ?? 0) ? i : top), -1));
// The amount stands on the month that is pointed at, or on the best one
const marked = computed(() => (shown.value.now ? open.value ?? best.value : null));

// The top line is a round number at or above the highest bar
const step = computed(() => {
    const max = Math.max(...props.rows.flatMap((row) => drawn.value.map(({ key }) => row[key])), 1);
    const size = 10 ** Math.floor(Math.log10(max / 4));
    return Math.max(1, [1, 2, 2.5, 5, 10].map((n) => n * size).find((n) => n * 4 >= max));
});
const lines = computed(() => [4, 3, 2, 1, 0].map((n) => n * step.value));
const height = (value) => (value ? `max(4px, ${(value / (step.value * 4)) * 100}%)` : '0px');

const name = (month, long) => new Date(`${month}-01T12:00:00`).toLocaleDateString(locale.value === 'ar' ? 'ar-SA-u-ca-gregory-nu-latn' : 'en-GB', long ? { month: 'long', year: 'numeric' } : { month: 'short' });
const yearBefore = (month) => `${Number(month.slice(0, 4)) - 1}${month.slice(4)}`;
const named = (row, key) => name(key === 'now' ? row.month : yearBefore(row.month), true);
const said = (row) => drawn.value.map(({ key }) => `${named(row, key)}: ${number(row[key])} ${props.unit}`).join('. ');
</script>

<template>
    <div>
        <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-4">
            <dl class="flex flex-wrap gap-x-8 gap-y-3">
                <div>
                    <dt class="text-xs text-ink-secondary">{{ t('مجموع 12 شهرًا', '12-month total') }}</dt>
                    <dd class="mt-1 text-xl sm:text-2xl font-bold text-ink leading-tight"><AppNumber :value="Math.round(total('now'))" count /> <span class="text-sm font-medium text-ink-secondary">{{ unit }}</span></dd>
                </div>
                <div v-if="best >= 0">
                    <dt class="text-xs text-ink-secondary">{{ t('أفضل شهر', 'Best month') }}</dt>
                    <dd class="mt-1 text-base sm:text-lg font-bold text-ink leading-8">{{ name(rows[best].month, true) }}</dd>
                </div>
            </dl>
            <div class="flex flex-wrap gap-2" role="group" :aria-label="t('ما يظهر في الرسم', 'Shown in the chart')">
                <button
                    v-for="{ key, name: title, look } in series"
                    :key="key"
                    type="button"
                    :aria-pressed="shown[key]"
                    :class="['min-h-10 px-3.5 inline-flex items-center gap-2 rounded-full border text-xs cursor-pointer transition-colors', shown[key] ? 'border-border-strong bg-surface-subtle text-ink' : 'border-border text-ink-muted line-through']"
                    @click="toggle(key)"
                ><span :class="['w-3 h-3 rounded-[3px]', shown[key] ? look : 'border border-border-strong']" />{{ title }}</button>
            </div>
        </div>

        <div class="mt-8 flex gap-2" @mouseleave="open = null">
            <div class="h-52 sm:h-64 flex flex-col justify-between text-xs text-ink-muted tabular-nums text-end" aria-hidden="true">
                <span v-for="(line, i) in lines" :key="i" class="h-0 flex items-center justify-end">{{ short(line) }}</span>
            </div>
            <div class="relative flex-1 min-w-0">
                <div class="absolute inset-x-0 top-0 h-52 sm:h-64 flex flex-col justify-between" aria-hidden="true">
                    <span v-for="n in 5" :key="n" :class="['h-px', n === 5 ? 'bg-border-strong' : 'bg-border-subtle']" />
                </div>
                <div class="relative flex" data-still>
                    <button
                        v-for="(row, i) in rows"
                        :key="row.month"
                        type="button"
                        class="relative flex-1 min-w-0 cursor-pointer rounded-mini focus:outline-none focus-visible:ring-2 focus-visible:ring-accent"
                        :aria-label="said(row)"
                        @mouseenter="open = i"
                        @focus="open = i"
                        @click="open = i"
                        @blur="open = null"
                    >
                        <span :class="['h-52 sm:h-64 flex items-end justify-center gap-0.5 rounded-t-mini transition duration-200', open === i ? 'bg-surface-subtle' : '', open !== null && open !== i ? 'opacity-30' : '']">
                            <span
                                v-for="{ key, look } in drawn"
                                :key="key"
                                :class="['chart-grow relative w-[40%] max-w-5 rounded-t-[4px] transition-[height] duration-300', look]"
                                :style="{ height: height(row[key]), animationDelay: `${i * 35}ms` }"
                            >
                                <strong v-if="key === 'now' && marked === i && row.now" class="absolute bottom-full left-1/2 -translate-x-1/2 pb-1 text-xs text-ink whitespace-nowrap">{{ short(row.now) }}</strong>
                            </span>
                        </span>
                        <span :class="['block pt-2 text-xs whitespace-nowrap', open === i ? 'text-ink font-semibold' : 'text-ink-muted', i % 2 && open !== i ? 'max-sm:invisible' : '', open !== null && open !== i ? 'max-sm:invisible' : '']"><span class="absolute start-1/2 ltr:-translate-x-1/2 rtl:translate-x-1/2">{{ name(row.month) }}</span>&nbsp;</span>
                    </button>
                </div>
                <div
                    v-if="open !== null"
                    class="sheet fade-in pointer-events-none absolute z-10 top-2 w-max max-w-[220px] rounded-ctl border border-border bg-surface px-3 py-2.5 text-xs space-y-1.5"
                    :style="open < rows.length / 2 ? { insetInlineStart: `calc(${((open + 1) / rows.length) * 100}% + 6px)` } : { insetInlineEnd: `calc(${((rows.length - open) / rows.length) * 100}% + 6px)` }"
                    aria-hidden="true"
                >
                    <p v-for="{ key, look } in drawn" :key="key" class="flex items-center gap-2 text-ink-secondary">
                        <span :class="['w-2.5 h-2.5 shrink-0 rounded-[3px]', look]" />{{ named(rows[open], key) }}
                        <strong class="ms-auto ps-3 text-sm text-ink">{{ number(rows[open][key]) }} {{ unit }}</strong>
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
