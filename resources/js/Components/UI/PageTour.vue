<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue';
import { useNames } from '../../composables/useNames';
import { endTour } from '../../utils/tours';
import { stepsOf } from '../../utils/tourSteps';
import AppButton from './AppButton.vue';
import AppIcon from './AppIcon.vue';

// Shown on a first visit: lights one part of the page at a time with a small card beside it
const props = defineProps({
    name: { type: String, required: true },
    teacher: { type: Boolean, default: false },
});

const GAP = 12;
const EDGE = 8;
const HEADER = 64;

const { t } = useNames();
const steps = ref([]);
const index = ref(0);
const card = ref(null);
const lit = ref(null); // The lit part of the screen: { top, left, width, height }
const inMenu = ref(false); // The part is a page inside the closed menu of a phone
const place = ref({}); // Where the card stands beside it
const step = computed(() => steps.value[index.value]);
const isLast = computed(() => index.value === steps.value.length - 1);
// The welcome card is not counted
const counted = computed(() => steps.value.filter((s) => s.at));
const number = computed(() => counted.value.indexOf(step.value) + 1);
const cameFrom = document.activeElement;

const visible = (el) => el && el.getClientRects().length > 0;
const targetOf = (s) => s.at?.map((selector) => document.querySelector(selector)).find(visible);
const clamp = (value, max) => Math.max(EDGE, Math.min(value, max - EDGE));

/** Light the part and put the card where there is room. A phone keeps the card at the bottom. */
const measure = () => {
    const target = step.value && targetOf(step.value);
    if (!target || !card.value) {
        lit.value = null;
        place.value = {};
        return;
    }
    const w = document.documentElement.clientWidth;
    const h = window.innerHeight;
    const phone = w < 640;
    const { offsetWidth: cw, offsetHeight: ch } = card.value;
    const r = target.getBoundingClientRect();
    const top = Math.max(r.top - 6, 4);
    // The end of a page cannot scroll up past the card, so there the card moves to the top
    const cardOnTop = phone && r.top > h - ch - GAP * 4;
    const bottom = Math.min(r.bottom + 6, phone && !cardOnTop ? h - ch - GAP * 2 : h - 4);
    const left = Math.max(r.left - 6, 4);
    const right = Math.min(r.right + 6, w - 4);
    lit.value = { top: `${top}px`, left: `${left}px`, width: `${right - left}px`, height: `${Math.max(bottom - top, 0)}px` };
    if (phone) {
        place.value = cardOnTop ? { top: `${HEADER + GAP}px`, bottom: 'auto' } : {};
        return;
    }
    const beside = left - GAP - cw >= EDGE ? left - GAP - cw : right + GAP;
    const fitsBeside = beside + cw <= w - EDGE;
    let x = clamp((left + right - cw) / 2, w - cw);
    let y = bottom + GAP;
    if (right - left < w * 0.4 && fitsBeside) {
        x = beside;
        y = top;
    } else if (y + ch > h - EDGE) {
        y = top - GAP - ch >= EDGE ? top - GAP - ch : h - ch - GAP * 2;
    }
    place.value = { left: `${x}px`, top: `${clamp(y, h - ch)}px`, right: 'auto', bottom: 'auto' };
};

let frame = 0;
const follow = () => {
    cancelAnimationFrame(frame);
    frame = requestAnimationFrame(measure);
};

const bringIntoView = (target) => {
    // The menu and the header stay on screen by themselves
    if (target.closest('aside, header')) {
        window.scrollTo({ top: 0, behavior: 'instant' });
        if (target.getBoundingClientRect().bottom > window.innerHeight) target.scrollIntoView({ block: 'center', behavior: 'instant' });
        return;
    }
    const r = target.getBoundingClientRect();
    const room = window.innerHeight - HEADER - (card.value?.offsetHeight || 0) - GAP * 3;
    const above = HEADER + GAP + Math.max((room - r.height) / 2, 0);
    window.scrollTo({ top: window.scrollY + r.top - above, behavior: 'instant' });
};

const show = async (to) => {
    index.value = to;
    await nextTick();
    const target = targetOf(step.value);
    inMenu.value = target?.dataset.tour === 'menu';
    await nextTick();
    if (target) bringIntoView(target);
    measure();
    card.value?.querySelector('[data-next]')?.focus({ preventScroll: true });
};

const finish = (skipped) => {
    window.scrollTo({ top: 0, behavior: 'instant' });
    endTour(props.name, skipped);
};
const next = () => (isLast.value ? finish(false) : show(index.value + 1));

const onKeydown = (e) => {
    if (!step.value) return;
    if (e.key === 'Escape') return finish(true);
    if (e.key !== 'Tab') return;
    // Only the card can be used while it is open
    const buttons = [...card.value.querySelectorAll('button')];
    const at = buttons.indexOf(document.activeElement);
    e.preventDefault();
    buttons[(at + (e.shiftKey ? -1 : 1) + buttons.length) % buttons.length].focus();
};

let size;
onMounted(() => {
    steps.value = stepsOf(props.name, props.teacher, t).filter((s) => !s.at || (document.querySelector(s.at[0]) && targetOf(s)));
    if (!counted.value.length) {
        steps.value = [];
        return;
    }
    show(0);
    window.addEventListener('scroll', follow, { passive: true });
    window.addEventListener('resize', follow);
    document.addEventListener('keydown', onKeydown);
    // Cards and pictures that arrive late move the page
    size = new ResizeObserver(follow);
    size.observe(document.body);
});
onUnmounted(() => {
    cancelAnimationFrame(frame);
    size?.disconnect();
    window.removeEventListener('scroll', follow);
    window.removeEventListener('resize', follow);
    document.removeEventListener('keydown', onKeydown);
    cameFrom?.focus?.({ preventScroll: true });
});
</script>

<template>
    <Teleport to="body">
        <div v-if="step" class="fixed inset-0 z-[55]" :class="lit ? '' : 'bg-black/60'">
            <!-- Its shadow darkens everything around it -->
            <div
                v-if="lit"
                aria-hidden="true"
                class="fixed rounded-[8px] ring-2 ring-accent shadow-[0_0_0_9999px_rgb(0_0_0/0.6)] motion-safe:transition-all motion-safe:duration-200"
                :style="lit"
            />

            <div
                ref="card"
                role="dialog"
                aria-modal="true"
                aria-labelledby="tour-title"
                aria-describedby="tour-text"
                :style="place"
                :class="[
                    'fixed w-auto sm:w-[340px] p-4 sm:p-5 rounded-[5px] border border-border bg-surface shadow-xl',
                    lit ? 'inset-x-3 bottom-3 sm:inset-x-auto' : 'inset-x-3 top-1/2 -translate-y-1/2 mx-auto max-w-sm text-center',
                ]"
            >
                <div :class="['flex gap-3', lit ? 'items-start' : 'flex-col items-center']">
                    <span :class="['shrink-0 rounded-[5px] bg-primary-soft text-primary-dark inline-flex items-center justify-center', lit ? 'w-10 h-10' : 'w-12 h-12']"><AppIcon :name="step.icon" size="w-5 h-5" /></span>
                    <div class="min-w-0 space-y-1" aria-live="polite">
                        <h2 id="tour-title" class="text-base font-bold text-ink">{{ step.title }}</h2>
                        <p id="tour-text" class="text-sm text-ink-secondary leading-relaxed">{{ step.text }}</p>
                        <p v-if="inMenu" class="text-xs font-semibold text-accent">{{ t('تجدها داخل القائمة من الزر المضاء', 'Find it in the menu, from the lit button') }}</p>
                    </div>
                </div>

                <div v-if="step.at" class="mt-4 flex items-center gap-2">
                    <span class="me-auto text-xs text-ink-muted tabular-nums">{{ t(`${number} من ${counted.length}`, `${number} of ${counted.length}`) }}</span>
                    <button v-if="!isLast" type="button" class="min-h-[42px] sm:min-h-[36px] px-2 text-sm text-ink-secondary hover:text-ink cursor-pointer" @click="finish(true)">{{ t('تخطي', 'Skip') }}</button>
                    <AppButton v-if="index" variant="secondary" @click="show(index - 1)">{{ t('السابق', 'Back') }}</AppButton>
                    <AppButton data-next @click="next">{{ isLast ? t('تم', 'Done') : t('التالي', 'Next') }}</AppButton>
                </div>
                <div v-else class="mt-5 flex justify-center gap-2">
                    <AppButton data-next @click="next">{{ t('ابدأ الجولة', 'Start the tour') }}</AppButton>
                    <AppButton variant="secondary" @click="finish(true)">{{ t('تخطي', 'Skip') }}</AppButton>
                </div>
            </div>
        </div>
    </Teleport>
</template>
