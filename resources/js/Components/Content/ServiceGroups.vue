<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';

// The sections above the services of a subject: exams alone, booklets alone. One row that moves sideways:
// by touch on a phone, and with an arrow at each end that hides more on a computer.
const props = defineProps({
    groups: { type: Array, required: true },
    active: { type: String, default: '' },
});
defineEmits(['choose']);

const { t } = useNames();
const options = computed(() => [
    { key: '', name: t('الكل', 'All'), count: props.groups.reduce((sum, g) => sum + g.types.length, 0) },
    ...props.groups.map((g) => ({ key: g.key, name: g.name, count: g.types.length })),
]);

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
watch(options, () => nextTick(measure));

const arrow = 'sheet max-sm:hidden absolute inset-y-0 z-10 w-10 inline-flex items-center justify-center rounded-full border border-border bg-surface text-ink hover:bg-surface-subtle cursor-pointer';
</script>

<template>
    <div v-if="groups.length > 1" class="relative max-sm:-mx-3">
        <button v-if="more.right" type="button" tabindex="-1" aria-hidden="true" :class="[arrow, 'right-0']" @click="slide(1)"><ChevronRight class="w-4 h-4" :stroke-width="1.75" /></button>
        <div
            ref="row"
            data-tour="groups"
            role="group"
            :aria-label="t('أقسام الخدمات', 'Sections of services')"
            :class="['flex gap-2 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden max-sm:px-3', more.right ? 'sm:mr-12' : '', more.left ? 'sm:ml-12' : '']"
            @scroll.passive="measure"
        >
            <button
                v-for="option in options"
                :key="option.key"
                type="button"
                :aria-pressed="active === option.key"
                :class="[
                    'shrink-0 min-h-[42px] px-3.5 rounded-full border text-sm inline-flex items-center gap-2 whitespace-nowrap transition-colors cursor-pointer focus:outline-none focus-visible:border-ink-muted',
                    active === option.key ? 'bg-primary-soft border-border-strong text-ink font-bold' : 'bg-surface border-border text-ink-secondary font-medium hover:border-border-strong hover:text-ink',
                ]"
                @click="$emit('choose', option.key)"
            >{{ option.name }}<span :class="['text-xs tabular-nums', active === option.key ? 'text-accent' : 'text-ink-muted']">{{ option.count }}</span></button>
        </div>
        <button v-if="more.left" type="button" tabindex="-1" aria-hidden="true" :class="[arrow, 'left-0']" @click="slide(-1)"><ChevronLeft class="w-4 h-4" :stroke-width="1.75" /></button>
    </div>
</template>
