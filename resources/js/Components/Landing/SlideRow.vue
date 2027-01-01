<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';

// Pages that slide sideways: by finger, by the arrows, by the dots, and by themselves until someone touches them.
const props = defineProps({
    pages: { type: Array, required: true },
    label: { type: String, required: true },
    auto: { type: Boolean, default: false },
});
const { t } = useNames();
const row = ref(null);
const at = ref(0);

// The distance of a page from the first one. It is negative in Arabic, as the browser counts it.
const place = (n) => row.value.children[n].offsetLeft - row.value.children[0].offsetLeft;
const onScroll = () => {
    const now = row.value.scrollLeft;
    at.value = props.pages.reduce((best, _, n) => (Math.abs(place(n) - now) < Math.abs(place(best) - now) ? n : best), 0);
};
const calm = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const show = (n) => row.value.scrollTo({ left: place((n + props.pages.length) % props.pages.length), behavior: calm() ? 'auto' : 'smooth' });

let timer = null;
let watcher = null;
const stop = () => {
    clearInterval(timer);
    watcher?.disconnect();
};
const press = (n) => {
    stop();
    show(n);
};
let over = false;
onMounted(() => {
    if (!props.auto || props.pages.length < 2 || calm()) return;
    watcher = new IntersectionObserver(([entry]) => {
        clearInterval(timer);
        if (entry.isIntersecting) timer = setInterval(() => { if (!over && !document.hidden) show(at.value + 1); }, 6000);
    }, { threshold: 0.5 });
    watcher.observe(row.value);
});
onUnmounted(stop);
</script>

<template>
    <div role="group" :aria-label="label" @mouseenter="over = true" @mouseleave="over = false" @focusin="stop" @touchstart.passive="stop">
        <div ref="row" class="slide-row relative flex gap-4 overflow-x-auto snap-x snap-mandatory py-1.5 -my-1.5" @scroll.passive="onScroll">
            <div v-for="(page, n) in pages" :key="n" class="w-full shrink-0 snap-start"><slot :page="page" :n="n" /></div>
        </div>
        <div v-if="pages.length > 1" class="mt-5 flex items-center justify-center gap-3">
            <button type="button" class="slide-arrow" :aria-label="t('السابق', 'Previous')" @click="press(at - 1)"><ChevronRight class="w-5 h-5 ltr:rotate-180" :stroke-width="1.75" aria-hidden="true" /></button>
            <span class="flex items-center">
                <button v-for="(_, n) in pages" :key="n" type="button" class="h-11 px-1 inline-flex items-center cursor-pointer" :aria-label="t(`الشريحة ${n + 1} من ${pages.length}`, `Slide ${n + 1} of ${pages.length}`)" :aria-current="n === at ? 'true' : undefined" @click="press(n)">
                    <span :class="['h-2 rounded-full transition-all duration-300', n === at ? 'w-7 bg-logo' : 'w-2 bg-border-strong']" />
                </button>
            </span>
            <button type="button" class="slide-arrow" :aria-label="t('التالي', 'Next')" @click="press(at + 1)"><ChevronLeft class="w-5 h-5 ltr:rotate-180" :stroke-width="1.75" aria-hidden="true" /></button>
        </div>
    </div>
</template>

<style scoped>
.slide-row {
    scrollbar-width: none;
}

.slide-row::-webkit-scrollbar {
    display: none;
}

.slide-arrow {
    display: inline-flex;
    width: 44px;
    height: 44px;
    align-items: center;
    justify-content: center;
    border-radius: 9999px;
    border: 1px solid var(--color-border);
    background: var(--color-surface);
    color: var(--color-ink);
    cursor: pointer;
    transition: background-color 150ms;
}

.slide-arrow:hover {
    background: var(--color-surface-subtle);
}
</style>
