<script setup>
import { computed, useId } from 'vue';
import { useNames } from '../../composables/useNames';

// The small chart of a card, in the shape that suits its number:
//   area  - money, which rises and falls
//   live  - visits: the same line, with a light that beats where it is now
//   people - a small figure for every few days, as tall as the number who came
//   bars  - sales, counted one by one
//   steps - people who joined: each step adds to the ones before it
//   pulse - downloads, a beat for every few days
// It works like a slider: the pointer, a finger or the arrow keys choose a point, and the card shows its amount.
const props = defineProps({
    kind: { type: String, required: true },
    points: { type: Array, required: true },
    // What each point says to a screen reader
    said: { type: Array, required: true },
    label: { type: String, required: true },
});
const open = defineModel({ type: Number, default: null });

const { locale } = useNames();
const id = useId();
const rtl = computed(() => locale.value === 'ar');
const count = computed(() => props.points.length);

// Each point stands in the middle of its own share of the width. Time runs the way the page is read.
const across = (i) => {
    const place = ((i + 0.5) / count.value) * 100;
    return rtl.value ? 100 - place : place;
};
const heights = computed(() => {
    let sum = 0;
    const values = props.kind === 'steps' ? props.points.map((value) => (sum += value)) : props.points;
    const max = Math.max(...values) || 1;
    return values.map((value) => (value / max) * 100);
});
const spots = computed(() => heights.value.map((height, i) => [across(i), 100 - height]));

const line = computed(() => {
    const start = rtl.value ? 100 : 0;
    const end = 100 - start;
    const [first] = spots.value;
    let path = `M${start} ${first[1]} L${first[0]} ${first[1]}`;
    spots.value.slice(1).forEach(([x, y], i) => {
        const [fromX, fromY] = spots.value[i];
        const middle = (fromX + x) / 2;
        path += props.kind === 'steps' ? ` H${middle} V${y} H${x}` : ` C${middle} ${fromY} ${middle} ${y} ${x} ${y}`;
    });
    return { edge: `${path} L${end} ${spots.value.at(-1)[1]}`, fill: `${path} L${end} ${spots.value.at(-1)[1]} L${end} 100 L${start} 100 Z` };
});
const drawn = computed(() => ['area', 'live', 'steps'].includes(props.kind));

const point = (event) => {
    const box = event.currentTarget.getBoundingClientRect();
    const place = (event.clientX - box.left) / box.width;
    open.value = Math.min(count.value - 1, Math.max(0, Math.floor((rtl.value ? 1 - place : place) * count.value)));
};
const leave = (event) => { if (event.pointerType === 'mouse') open.value = null; };
const press = (event) => {
    const now = open.value ?? count.value - 1;
    const later = rtl.value ? 'ArrowLeft' : 'ArrowRight';
    const earlier = rtl.value ? 'ArrowRight' : 'ArrowLeft';
    const next = { [later]: now + 1, ArrowUp: now + 1, [earlier]: now - 1, ArrowDown: now - 1, Home: 0, End: count.value - 1 }[event.key];
    if (event.key === 'Escape') open.value = null;
    if (next === undefined) return;
    event.preventDefault();
    open.value = Math.min(count.value - 1, Math.max(0, next));
};
</script>

<template>
    <div
        role="slider"
        tabindex="0"
        :aria-label="label"
        aria-valuemin="1"
        :aria-valuemax="count"
        :aria-valuenow="(open ?? count - 1) + 1"
        :aria-valuetext="said[open ?? count - 1]"
        class="relative z-10 h-20 px-3 pt-3 cursor-crosshair touch-pan-y select-none rounded-b-card focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-accent"
        @focus="open ??= count - 1"
        @blur="open = null"
        @keydown="press"
    >
        <div class="relative h-full" @pointermove="point" @pointerdown="point" @pointerleave="leave">
            <!-- The day line every shape stands on -->
            <span class="absolute inset-x-0 bottom-3 h-px bg-border" />

            <div class="absolute inset-x-0 top-0 bottom-3">
                <template v-if="drawn">
                    <svg :key="line.edge" class="chart-wipe absolute inset-0 w-full h-full overflow-visible text-logo" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                        <defs><linearGradient :id="id" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="currentColor" stop-opacity=".3" /><stop offset="1" stop-color="currentColor" stop-opacity=".02" /></linearGradient></defs>
                        <path :d="line.fill" :fill="`url(#${id})`" />
                        <path :d="line.edge" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
                    </svg>
                    <span v-if="kind === 'live' && open === null" class="absolute w-2 h-2 -translate-x-1/2 -translate-y-1/2 rounded-full bg-logo" :style="{ left: `${spots.at(-1)[0]}%`, top: `${spots.at(-1)[1]}%` }"><span class="chart-beat absolute inset-0 rounded-full bg-logo" /></span>
                    <template v-if="open !== null">
                        <span class="absolute inset-y-0 w-px bg-border-strong" :style="{ left: `${spots[open][0]}%` }" />
                        <span class="absolute w-2.5 h-2.5 -translate-x-1/2 -translate-y-1/2 rounded-full bg-logo border-2 border-white dark:border-[#1E2626] transition-[left,top] duration-150" :style="{ left: `${spots[open][0]}%`, top: `${spots[open][1]}%` }" />
                    </template>
                </template>

                <div v-else class="absolute inset-0 flex" data-still>
                    <span v-for="(height, i) in heights" :key="i" :class="['relative flex-1 min-w-0 flex items-end justify-center transition-opacity duration-150', open !== null && open !== i ? 'opacity-35' : '']">
                        <template v-if="kind === 'bars'">
                            <span class="absolute inset-y-0 w-[62%] max-w-3 rounded-full bg-border-subtle" />
                            <span v-if="height" class="chart-grow relative w-[62%] max-w-3 rounded-full bg-logo transition-[height] duration-300" :style="{ height: `max(6px, ${height}%)`, animationDelay: `${i * 30}ms` }" />
                        </template>
                        <span v-else-if="kind === 'people' && height" :class="['chart-stand relative w-[62%] max-w-2.5 flex flex-col items-center', open === i ? 'chart-jump' : '']" :style="{ height: `max(16px, ${height}%)`, animationDelay: `${i * 55}ms` }">
                            <span class="w-1.5 h-1.5 shrink-0 rounded-full bg-logo" />
                            <span class="mt-0.5 flex-1 w-full rounded-t-full bg-logo" />
                        </span>
                        <span v-else-if="height" class="chart-grow relative w-0.5 rounded-full bg-logo transition-[height] duration-300" :style="{ height: `max(6px, ${height}%)`, animationDelay: `${i * 30}ms` }">
                            <span class="absolute top-0 left-1/2 w-2 h-2 -translate-x-1/2 -translate-y-1/2 rounded-full bg-logo" />
                        </span>
                        <span v-else :class="['w-1.5 h-1.5 translate-y-1/2 rounded-full transition-colors', open === i ? 'bg-logo' : 'bg-border-strong']" />
                    </span>
                </div>
            </div>
        </div>
    </div>
</template>
