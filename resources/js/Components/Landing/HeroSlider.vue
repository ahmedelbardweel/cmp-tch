<script setup>
import { onMounted, onUnmounted, ref, watch } from 'vue';

// Slides that follow one another sideways by themselves, without end and without buttons. A slide stays four
// seconds. It waits while a link in it is pointed at or focused, so it never slides away from under a click.
const props = defineProps({
    // [{ key, label }]; the slot draws each one
    slides: { type: Array, required: true },
});

const now = ref(0);
const before = ref(-1);
const calm = ref(false);

const go = (n) => {
    const next = (n + props.slides.length) % props.slides.length;
    if (next === now.value) return;
    before.value = now.value;
    now.value = next;
    stayed = 0;
};

// A turned phone can have fewer or more slides: start again from the first
watch(() => props.slides.length, () => { now.value = 0; before.value = -1; stayed = 0; });

const STAY = 4000;
const box = ref(null);
let clock = null;
let stayed = 0;
onMounted(() => {
    calm.value = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (calm.value) return;
    clock = setInterval(() => {
        if (document.hidden || box.value?.closest('.away') || box.value?.querySelector('a:hover, a:focus-visible')) return;
        stayed += 250;
        if (stayed >= STAY) go(now.value + 1);
    }, 250);
});
onUnmounted(() => clearInterval(clock));

// How many places a slide is ahead (+) or behind (-), by the shorter way round. Ahead is to the left.
const place = (n) => {
    const count = props.slides.length;
    const ahead = (n - now.value + count) % count;
    return ahead > count / 2 ? ahead - count : ahead;
};
const moving = (n) => n === now.value || n === before.value;

// A finger drags to the right to bring the next one in from the left
let from = null;
const down = (e) => { from = [e.touches[0].clientX, e.touches[0].clientY]; };
const up = (e) => {
    if (!from) return;
    const x = e.changedTouches[0].clientX - from[0];
    const y = e.changedTouches[0].clientY - from[1];
    from = null;
    if (Math.abs(x) > 45 && Math.abs(x) > Math.abs(y) * 1.5) go(now.value + (x > 0 ? 1 : -1));
};
</script>

<template>
    <div
        ref="box"
        class="relative w-full flex flex-col touch-pan-y"
        role="region"
        aria-roledescription="شرائح"
        aria-label="ما تقدمه المنصة"
        @touchstart.passive="down"
        @touchend.passive="up"
    >
        <div class="flex-1 grid items-center overflow-hidden">
            <div
                v-for="(slide, n) in slides"
                :key="slide.key"
                role="group"
                aria-roledescription="شريحة"
                :aria-label="slide.label"
                :inert="n !== now"
                :class="['slide col-start-1 row-start-1 min-w-0', moving(n) && !calm ? 'moves' : '', moving(n) ? '' : 'invisible']"
                :style="{ transform: `translateX(${place(n) * -100}%)` }"
            >
                <slot :slide="slide" :active="n === now" />
            </div>
        </div>
    </div>
</template>

<style scoped>
.moves {
    transition: transform 420ms cubic-bezier(0.4, 0, 0.2, 1);
}
</style>
