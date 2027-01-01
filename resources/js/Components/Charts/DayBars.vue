<script setup>
import { computed, ref } from 'vue';
import { useNames } from '../../composables/useNames';

// Every day with its visits, and beside them the different people who made them. Pointing at a day, or pressing it, shows both.
const props = defineProps({
    // [{ day: '2027-01-01', visits, people }]
    rows: { type: Array, required: true },
});

const { t, locale } = useNames();
const open = ref(null);
const series = computed(() => [
    { key: 'visits', name: t('الزيارات', 'Visits'), look: 'bg-logo' },
    { key: 'people', name: t('الأشخاص', 'People'), look: 'chart-hatch' },
]);

const number = (value) => Number(value).toLocaleString('en-US');
// Visits are whole, so are the lines
const step = computed(() => {
    const max = Math.max(...props.rows.map((row) => row.visits), 4);
    const size = 10 ** Math.floor(Math.log10(max / 4));
    return [1, 2, 2.5, 5, 10].map((n) => n * size).find((n) => n * 4 >= max && Number.isInteger(n));
});
const lines = computed(() => [4, 3, 2, 1, 0].map((n) => n * step.value));
const height = (value) => (value ? `max(4px, ${(value / (step.value * 4)) * 100}%)` : '0px');

const name = (day, options) => new Date(`${day}T12:00:00`).toLocaleDateString(locale.value === 'ar' ? 'ar-SA-u-ca-gregory-nu-latn' : 'en-GB', options);
const long = (day) => name(day, { weekday: 'long', day: 'numeric', month: 'long' });
// A week has room for every name; a month names every fifth day, counted back from today
const named = (i) => props.rows.length <= 7 || (props.rows.length - 1 - i) % 5 === 0;
const short = (day) => (props.rows.length <= 7 ? name(day, { weekday: 'short' }) : name(day, { day: 'numeric', month: 'numeric' }));
const said = (row) => `${long(row.day)}: ${series.value.map(({ key, name: title }) => `${title} ${number(row[key])}`).join('، ')}`;
</script>

<template>
    <div>
        <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2 min-h-6 text-xs text-ink-secondary">
            <ul class="flex flex-wrap gap-x-5 gap-y-1">
                <li v-for="{ key, name: title, look } in series" :key="key" class="inline-flex items-center gap-2"><span :class="['w-3 h-3 rounded-[3px]', look]" />{{ title }}</li>
            </ul>
            <p v-if="open !== null" aria-hidden="true">{{ long(rows[open].day) }}: <strong class="text-sm text-ink">{{ number(rows[open].visits) }}</strong> {{ t('زيارة', 'visits') }}، <strong class="text-sm text-ink">{{ number(rows[open].people) }}</strong> {{ t('شخص', 'people') }}</p>
        </div>

        <div class="mt-6 flex gap-2" @mouseleave="open = null">
            <div class="h-44 sm:h-56 flex flex-col justify-between text-xs text-ink-muted tabular-nums text-end" aria-hidden="true">
                <span v-for="line in lines" :key="line" class="h-0 flex items-center justify-end">{{ number(line) }}</span>
            </div>
            <div class="relative flex-1 min-w-0">
                <div class="absolute inset-x-0 top-0 h-44 sm:h-56 flex flex-col justify-between" aria-hidden="true">
                    <span v-for="n in 5" :key="n" :class="['h-px', n === 5 ? 'bg-border-strong' : 'bg-border-subtle']" />
                </div>
                <div class="relative flex" data-still>
                    <button
                        v-for="(row, i) in rows"
                        :key="row.day"
                        type="button"
                        class="relative flex-1 min-w-0 cursor-pointer rounded-mini focus:outline-none focus-visible:ring-2 focus-visible:ring-accent"
                        :aria-label="said(row)"
                        @mouseenter="open = i"
                        @focus="open = i"
                        @click="open = i"
                        @blur="open = null"
                    >
                        <span :class="['h-44 sm:h-56 flex items-end justify-center gap-0.5 rounded-t-mini transition duration-200', open === i ? 'bg-surface-subtle' : '', open !== null && open !== i ? 'opacity-30' : '']">
                            <span v-for="{ key, look } in series" :key="key" :class="['chart-grow w-[38%] max-w-5 rounded-t-[4px] transition-[height] duration-300', look]" :style="{ height: height(row[key]) }" />
                        </span>
                        <span class="relative block h-7 text-xs text-ink-muted" aria-hidden="true"><span v-if="named(i)" class="absolute top-2 start-1/2 ltr:-translate-x-1/2 rtl:translate-x-1/2 whitespace-nowrap">{{ short(row.day) }}</span></span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
