<script setup>
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp } from 'lucide-vue-next';
import AppNumber from '../UI/AppNumber.vue';
import TilePlot from './TilePlot.vue';
import { useNames } from '../../composables/useNames';

// One number of the dashboard: its change against the time before, and a small chart of how it moved.
// The chart answers to the pointer, a finger or the arrow keys; the rest of the card opens the page.
// The strong one leads the row and wears the dark colour of the logo.
const props = defineProps({
    href: { type: String, required: true },
    label: { type: String, required: true },
    value: { type: Number, required: true },
    unit: { type: String, default: '' },
    note: { type: String, default: '' },
    change: { type: Number, default: null },
    points: { type: Array, required: true },
    // The first day the points count, and how many days they share
    since: { type: String, required: true },
    days: { type: Number, required: true },
    // area, live, people, bars, steps or pulse
    kind: { type: String, default: 'area' },
    strong: { type: Boolean, default: false },
    // A part of a whole, in percent: a ring in the corner draws it
    share: { type: Number, default: null },
});

const { t, locale } = useNames();
const open = ref(null);

// The same division the server makes: point i holds the days from its first to the day before the next one's first
const names = computed(() => {
    const format = new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-SA-u-ca-gregory-nu-latn' : 'en-GB', { day: 'numeric', month: 'short' });
    const day = (n) => {
        const date = new Date(`${props.since}T12:00:00`);
        date.setDate(date.getDate() + n);
        return date;
    };
    const first = (i) => Math.ceil((i * props.days) / props.points.length);
    return props.points.map((_, i) => format.formatRange(day(first(i)), day(first(i + 1) - 1)));
});
const amounts = computed(() => props.points.map((value) => `${Math.round(value).toLocaleString('en-US')}${props.unit ? ` ${props.unit}` : ''}`));
const said = computed(() => names.value.map((name, i) => `${name}: ${amounts.value[i]}`));
</script>

<template>
    <div :class="['card-link relative flex flex-col min-w-0 rounded-card border border-border bg-surface overflow-hidden focus-within:border-border-strong', strong ? 'logo-panel' : '']">
        <span v-if="share !== null" class="absolute top-3 end-3 w-11 h-11 sm:w-12 sm:h-12 max-[359px]:hidden" role="img" :aria-label="`${share}%`">
            <svg viewBox="0 0 44 44" class="w-full h-full -rotate-90" aria-hidden="true">
                <circle cx="22" cy="22" r="19" fill="none" stroke-width="4" class="stroke-border-subtle" />
                <circle v-if="share" cx="22" cy="22" r="19" fill="none" stroke-width="4" stroke-linecap="round" pathLength="100" stroke-dasharray="100 100" :stroke-dashoffset="100 - share" class="chart-ring stroke-logo" />
            </svg>
            <span class="absolute inset-0 flex items-center justify-center text-[11px] font-bold text-ink tabular-nums" aria-hidden="true"><bdi>{{ share }}%</bdi></span>
        </span>
        <div class="p-4 pb-2">
            <Link :href="href" class="text-xs sm:text-sm text-ink-secondary focus:outline-none after:absolute after:inset-0 after:rounded-card focus-visible:after:ring-2 focus-visible:after:ring-inset focus-visible:after:ring-accent">{{ label }}</Link>
            <p class="mt-1.5 text-xl sm:text-2xl font-bold text-ink leading-tight"><AppNumber :value="Math.round(value)" count /> <span v-if="unit" class="text-sm font-medium text-ink-secondary">{{ unit }}</span></p>
            <!-- What is pointed at takes the place of the note, so nothing moves -->
            <div class="mt-2 min-h-10 sm:min-h-6 text-xs text-ink-secondary">
                <p v-if="open !== null" class="flex flex-wrap items-baseline gap-x-2" aria-hidden="true"><strong class="text-sm leading-5 text-ink">{{ amounts[open] }}</strong> <span>{{ names[open] }}</span></p>
                <p v-else class="flex flex-wrap items-center gap-x-2 gap-y-1">
                    <span v-if="change !== null" class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-ctl bg-accent-soft text-ink font-semibold">
                        <component :is="change < 0 ? ArrowDown : ArrowUp" class="w-3 h-3 text-accent" :stroke-width="2.25" aria-hidden="true" />
                        <span class="sr-only">{{ change < 0 ? t('انخفض', 'Down') : t('ارتفع', 'Up') }}</span>
                        <bdi><AppNumber :value="Math.abs(change)" />%</bdi>
                    </span>
                    <span v-if="note">{{ note }}</span>
                </p>
            </div>
        </div>
        <TilePlot v-model="open" :kind="kind" :points="points" :said="said" :label="label" class="mt-auto" />
    </div>
</template>
