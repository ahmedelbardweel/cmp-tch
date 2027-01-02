<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';

// One row of buttons that moves sideways: by touch on a phone, and with an arrow at each end that hides more on a computer.
defineOptions({ inheritAttrs: false });
const props = defineProps({
    // What is chosen, and what the row holds: when they change, the row measures itself again
    active: { type: String, default: '' },
    items: { type: Array, required: true },
});

const row = ref(null);
const more = ref({ left: false, right: false });
const measure = () => {
    const el = row.value;
    if (!el) return;
    const box = el.getBoundingClientRect();
    const [a, b] = [el.firstElementChild, el.lastElementChild].map((button) => button.getBoundingClientRect());
    more.value = { left: Math.min(a.left, b.left) < box.left - 2, right: Math.max(a.right, b.right) > box.right + 2 };
};
const calm = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const slide = (side) => row.value.scrollBy({ left: side * row.value.clientWidth * 0.6, behavior: calm() ? 'auto' : 'smooth' });
// The chosen section stays in sight. Only the row moves, never the page.
const reveal = (behavior) => {
    const el = row.value;
    const button = el?.querySelector('[aria-pressed="true"]');
    if (!button) return;
    const [box, own] = [el.getBoundingClientRect(), button.getBoundingClientRect()];
    el.scrollBy({ left: own.left + own.width / 2 - box.left - box.width / 2, behavior });
};

let observer;
watch(row, (el) => {
    observer?.disconnect();
    if (!el) return;
    observer = new ResizeObserver(measure);
    observer.observe(el);
}, { flush: 'post' });
onMounted(() => { reveal('auto'); measure(); });
onBeforeUnmount(() => observer?.disconnect());
watch(() => props.active, () => nextTick(() => reveal(calm() ? 'auto' : 'smooth')));
watch(() => props.items, () => nextTick(measure));

const arrow = 'sheet max-sm:hidden absolute inset-y-0 z-10 w-10 inline-flex items-center justify-center rounded-full border border-border bg-surface text-ink hover:bg-surface-subtle cursor-pointer';
</script>

<template>
    <div class="relative max-sm:-mx-3">
        <button v-if="more.right" type="button" tabindex="-1" aria-hidden="true" :class="[arrow, 'right-0']" @click="slide(1)"><ChevronRight class="w-4 h-4" :stroke-width="1.75" /></button>
        <div
            ref="row"
            role="group"
            v-bind="$attrs"
            :class="['flex gap-2 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden max-sm:px-3', more.right ? 'sm:mr-12' : '', more.left ? 'sm:ml-12' : '']"
            @scroll.passive="measure"
        ><slot /></div>
        <button v-if="more.left" type="button" tabindex="-1" aria-hidden="true" :class="[arrow, 'left-0']" @click="slide(-1)"><ChevronLeft class="w-4 h-4" :stroke-width="1.75" /></button>
    </div>
</template>
