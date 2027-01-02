<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import { ChevronDown, ChevronUp } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';

// Two round buttons, always in reach at the bottom right of the home page: one section up, one section down.
// Dark in the light look, white in the dark one.
const { t } = useNames();
const canUp = ref(false);
const canDown = ref(true);
let goal = null; // Where a press is taking the page, so that quick presses count from there
let goalTimer = 0;
let frame = 0;

// The places to stop at: the top of the page, then each part right under the bar. The last part and the footer are one section:
// where the screen is too short for both, the end of the page is a place to stop at too.
const stops = () => {
    const bar = document.querySelector('header')?.offsetHeight || 0;
    const last = document.documentElement.scrollHeight - window.innerHeight;
    return [0, ...[...document.querySelectorAll('.home-part')].map((part) => Math.min(last, Math.round(part.getBoundingClientRect().top + window.scrollY - bar))), last];
};
const next = (way) => {
    const from = goal ?? window.scrollY;
    return way > 0 ? stops().find((stop) => stop > from + 4) : stops().reverse().find((stop) => stop < from - 4);
};
const look = () => {
    frame = 0;
    canUp.value = next(-1) !== undefined;
    canDown.value = next(1) !== undefined;
};
const later = () => { frame ||= requestAnimationFrame(look); };
const arrived = () => {
    goal = null;
    later();
};
const go = (way) => {
    const stop = next(way);
    if (stop === undefined) return;
    goal = stop;
    clearTimeout(goalTimer);
    goalTimer = setTimeout(arrived, 1200);
    window.scrollTo({ top: stop, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
};
onMounted(() => {
    look();
    window.addEventListener('scroll', later, { passive: true });
    window.addEventListener('scrollend', arrived);
    window.addEventListener('resize', later);
});
onUnmounted(() => {
    window.removeEventListener('scroll', later);
    window.removeEventListener('scrollend', arrived);
    window.removeEventListener('resize', later);
    clearTimeout(goalTimer);
    cancelAnimationFrame(frame);
});

const BUTTON = 'w-11 h-11 inline-flex items-center justify-center rounded-full cursor-pointer transition-[background-color,opacity] duration-200 bg-[#1F2929] text-white ring-1 ring-white/30 hover:bg-[#344745] dark:bg-white dark:text-[#1F2929] dark:ring-black/10 dark:hover:bg-[#DDE5E5] aria-disabled:opacity-35 aria-disabled:cursor-default';
</script>

<template>
    <div class="section-steps fixed z-20 right-4 sm:right-6 flex flex-col gap-2" role="group" :aria-label="t('التنقل بين الأقسام', 'Move between sections')">
        <button type="button" :class="BUTTON" :aria-disabled="!canUp" :aria-label="t('القسم السابق', 'Previous section')" :title="t('القسم السابق', 'Previous section')" @click="go(-1)">
            <ChevronUp class="w-5 h-5" :stroke-width="2" aria-hidden="true" />
        </button>
        <button type="button" :class="BUTTON" :aria-disabled="!canDown" :aria-label="t('القسم التالي', 'Next section')" :title="t('القسم التالي', 'Next section')" @click="go(1)">
            <ChevronDown class="w-5 h-5" :stroke-width="2" aria-hidden="true" />
        </button>
    </div>
</template>

<style scoped>
.section-steps {
    bottom: max(1rem, env(safe-area-inset-bottom));
}
</style>
