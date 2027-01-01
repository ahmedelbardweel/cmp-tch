<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';

// One line that writes a sentence, wipes it, and writes the next
const props = defineProps({
    title: { type: String, required: true },
    lines: { type: Array, required: true },
});

// A letter keeps its marks, such as the shadda
const letters = (line) => line.match(/\P{M}\p{M}*/gu) || [];
const longest = computed(() => Math.max(...props.lines.map((line) => letters(line).length)));

const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches || props.lines.length < 2;
const written = ref('');
const root = ref(null);
let line = 0;
let count = 0;
let wiping = false;
let timer = null;
let watcher = null;
let onScreen = true;

const step = () => {
    const all = letters(props.lines[line % props.lines.length]);
    count += wiping ? -1 : 1;
    written.value = all.slice(0, count).join('');
    let wait = wiping ? 28 : 65;
    if (!wiping && count >= all.length) {
        wiping = true;
        wait = 2000;
    } else if (wiping && count <= 0) {
        wiping = false;
        line += 1;
        wait = 350;
    }
    timer = setTimeout(step, wait);
};
// It writes only while someone can see it
const run = () => {
    clearTimeout(timer);
    if (onScreen && !document.hidden) timer = setTimeout(step, 300);
};

onMounted(() => {
    if (still) return;
    watcher = new IntersectionObserver(([entry]) => { onScreen = entry.isIntersecting; run(); });
    watcher.observe(root.value);
    document.addEventListener('visibilitychange', run);
});
onUnmounted(() => {
    clearTimeout(timer);
    watcher?.disconnect();
    document.removeEventListener('visibilitychange', run);
});
</script>

<template>
    <h1 v-if="still" class="text-balance max-w-[620px] xl:max-w-[760px] mx-auto text-[36px] sm:text-[52px] xl:text-[76px] font-bold text-primary-dark leading-[1.4]">{{ title }}</h1>
    <h1 v-else ref="root" class="typed mx-auto max-w-[560px] xl:max-w-[min(46vw,870px)] font-bold text-primary-dark" :style="{ '--letters': longest }">
        <span class="sr-only">{{ title }}</span>
        <span class="typed-line" aria-hidden="true">{{ written }}</span>
    </h1>
</template>
