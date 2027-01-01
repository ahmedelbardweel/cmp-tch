<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { X } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import { endTour, isOffered, tour } from '../../utils/tours';
import { introOf, stopsOf } from '../../utils/tourStops';
import AppButton from './AppButton.vue';
import AppIcon from './AppIcon.vue';

// The guided tour: lights one part of the page at a time with a small card beside it, and opens
// the next page itself. The same steps explain a single page when its help button is pressed.
const props = defineProps({
    teacher: { type: Boolean, default: false },
    // Every page in this person's menus
    pages: { type: Array, default: () => [] },
});

const GAP = 12;
const EDGE = 8;
const HEADER = 64;

const page = usePage();
const { t } = useNames();
const stops = ref([]);
const steps = ref([]);
const index = ref(0);
const cover = ref(''); // 'welcome' or 'end': a card in the middle, before and after the pages
const card = ref(null);
const lit = ref(null); // The lit part of the screen: { top, left, width, height }
const place = ref({}); // Where the card stands beside it
const single = computed(() => tour.mode === 'page');
const stop = computed(() => stops.value[tour.at]);
const current = computed(() => (single.value ? stops.value.find(matches) : stop.value));
const step = computed(() => steps.value[index.value]);
const isLast = computed(() => index.value === steps.value.length - 1);
const cameFrom = document.activeElement;

const find = (selector) => {
    try {
        return document.querySelector(selector);
    } catch {
        return null; // A selector that an old browser does not know
    }
};
const visible = (el) => el && el.getClientRects().length > 0;
const targetOf = ([where]) => [].concat(where).map(find).find(visible);
const clamp = (value, max) => Math.max(EDGE, Math.min(value, max - EDGE));
const matches = (s) => s.page === page.component && (!s.when || s.when(page.props, page.url));
const allowed = (s) => (!s.nav || props.pages.includes(s.nav)) && (!s.can || page.props.auth.user.permissions.includes(s.can));

/** Light the part and put the card where there is room. A phone keeps the card at the bottom. */
const measure = () => {
    const target = !cover.value && step.value && targetOf(step.value);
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
    // The end of a page cannot scroll up past the card, so there the card moves to the top
    const cardOnTop = phone && r.top + Math.min(r.height, 140) > h - ch - GAP * 2;
    const top = Math.max(r.top - 6, 4);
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
    if (target.closest('[data-window]')) return target.scrollIntoView({ block: 'center', behavior: 'instant' });
    // The menu and the header stay on screen by themselves
    if (target.closest('aside, header')?.matches('aside, header.sticky')) {
        window.scrollTo({ top: 0, behavior: 'instant' });
        if (target.offsetHeight < window.innerHeight && target.getBoundingClientRect().bottom > window.innerHeight) target.scrollIntoView({ block: 'center', behavior: 'instant' });
        return;
    }
    const r = target.getBoundingClientRect();
    const room = window.innerHeight - HEADER - (card.value?.offsetHeight || 0) - GAP * 3;
    const above = HEADER + GAP + Math.max((room - r.height) / 2, 0);
    window.scrollTo({ top: window.scrollY + r.top - above, behavior: 'instant' });
};

const focusNext = () => card.value?.querySelector('[data-next]')?.focus({ preventScroll: true });

// The tour closes again the form that it opened
let openedForm = false;
const closeForm = () => {
    openedForm = false;
    find('[data-window-close]')?.click();
};

/** Shows a step, opening its form or tab first. A step whose part is not there is passed over. */
const show = async (to, direction = 1) => {
    const [, , , , , press] = steps.value[to];
    let target = targetOf(steps.value[to]);
    if (!target && press) {
        const already = find('[data-window]');
        find(press)?.click();
        await nextTick();
        openedForm = !already && !!find('[data-window]');
        target = targetOf(steps.value[to]);
    }
    if (!target) {
        steps.value.splice(to, 1);
        const next = direction < 0 ? to - 1 : to;
        if (steps.value[next]) return show(next, direction);
        return direction < 0 ? show(0) : leave(1);
    }
    // A form that an earlier step opened is over the page
    if (!target.closest('[data-window]') && find('[data-window]')) {
        closeForm();
        await nextTick();
    }
    index.value = to;
    await nextTick();
    bringIntoView(target);
    measure();
    focusNext();
};

const showCover = async (name) => {
    cover.value = name;
    lit.value = null;
    place.value = {};
    await nextTick();
    focusNext();
};

/** Opens the page before or after this one. A page with nothing to open, such as the first subject when there is none, is passed over. */
const leave = (direction) => {
    if (single.value) return endTour(true);
    for (let i = tour.at + direction; stops.value[i]; i += direction) {
        const href = stops.value[i].href || find(stops.value[i].link)?.getAttribute('href') || tour.hrefs[i];
        if (!href) continue;
        tour.hrefs[i] = href;
        open(i, href);
        return;
    }
    if (direction > 0) showCover('end');
};

const open = (i, href) => {
    tour.mode = 'all';
    tour.at = i;
    tour.opening = true;
    router.visit(href, { onFinish: () => { tour.opening = false; } });
};

const explain = () => {
    cover.value = '';
    // Kept now: a later step may open a tab that hides the link to the next page
    const ahead = !single.value && find(stops.value[tour.at + 1]?.link)?.getAttribute('href');
    if (ahead) tour.hrefs[tour.at + 1] = ahead;
    steps.value = [introOf(current.value), ...current.value.steps].filter((s) => targetOf(s) || (s[5] && find(s[5])));
    show(0);
};

const start = (from) => {
    tour.mode = 'all';
    tour.at = from;
    if (matches(stop.value)) return explain();
    // Continued: a page that was reached by a link needs the address found last time
    const href = stop.value.href || tour.hrefs[from] || stops.value.findLast((s, i) => i < from && s.href).href;
    if (!stop.value.href && !tour.hrefs[from]) return open(stops.value.findIndex((s) => s.href === href), href);
    open(from, href);
};

const next = () => {
    if (tour.opening) return;
    if (cover.value === 'welcome') start(tour.at);
    else if (cover.value === 'end') {
        endTour(true);
        router.visit('/dashboard');
    } else if (isLast.value) leave(1);
    else show(index.value + 1);
};
const back = () => {
    if (tour.opening) return;
    if (index.value) show(index.value - 1, -1);
    else leave(-1);
};

const close = () => endTour(cover.value === 'end');

const onKeydown = (e) => {
    if (!card.value) return;
    if (e.key === 'Escape') return close();
    if (e.key !== 'Tab') return;
    // Only the card can be used while it is open
    const buttons = [...card.value.querySelectorAll('button')];
    const at = buttons.indexOf(document.activeElement);
    e.preventDefault();
    buttons[(at + (e.shiftKey ? -1 : 1) + buttons.length) % buttons.length].focus();
};

let size;
onMounted(() => {
    stops.value = stopsOf(props.teacher).filter(allowed);
    tour.at = Math.min(tour.at, stops.value.length - 1);
    if (single.value) {
        if (!current.value) return endTour();
        explain();
    } else if (tour.mode === 'all') {
        // The person was sent somewhere else, or used the browser's own buttons
        if (matches(stop.value)) {
            explain();
        } else {
            tour.mode = '';
            if (isOffered(page)) showCover('welcome');
        }
    } else {
        showCover('welcome');
    }
    window.addEventListener('scroll', follow, { passive: true, capture: true });
    window.addEventListener('resize', follow);
    // A form that slides in is measured again where it stops
    document.addEventListener('animationend', follow);
    document.addEventListener('keydown', onKeydown);
    // Cards and pictures that arrive late move the page
    size = new ResizeObserver(follow);
    size.observe(document.body);
});
onUnmounted(() => {
    cancelAnimationFrame(frame);
    size?.disconnect();
    window.removeEventListener('scroll', follow, { capture: true });
    window.removeEventListener('resize', follow);
    document.removeEventListener('animationend', follow);
    if (openedForm) closeForm();
    document.removeEventListener('keydown', onKeydown);
    if (!tour.mode) cameFrom?.focus?.({ preventScroll: true });
});
</script>

<template>
    <Teleport to="body">
        <div v-if="cover || step" class="fixed inset-0 z-[55]" :class="lit ? '' : 'bg-black/60'">
            <!-- Its shadow darkens everything around it -->
            <div
                v-if="lit"
                aria-hidden="true"
                class="fixed rounded-ctl ring-2 ring-accent shadow-[0_0_0_9999px_rgb(0_0_0/0.6)] motion-safe:transition-all motion-safe:duration-200"
                :style="lit"
            />

            <div
                ref="card"
                role="dialog"
                aria-modal="true"
                aria-labelledby="tour-title"
                aria-describedby="tour-text"
                :aria-busy="tour.opening"
                :style="place"
                :class="[
                    'sheet fixed rounded-card border border-border bg-surface overflow-hidden',
                    cover ? 'inset-x-3 top-1/2 -translate-y-1/2 mx-auto max-w-sm text-center' : 'inset-x-3 bottom-3 sm:inset-x-auto sm:w-[360px]',
                ]"
            >
                <div v-if="cover" class="p-5 space-y-5">
                    <div class="flex flex-col items-center gap-3">
                        <span class="w-12 h-12 rounded-mini bg-primary-soft text-primary-dark inline-flex items-center justify-center"><AppIcon name="star" size="w-5 h-5" /></span>
                        <div class="space-y-1">
                            <h2 id="tour-title" class="text-base font-bold text-ink">
                                {{ cover === 'end' ? t('انتهت الجولة', 'That is the whole tour') : t('أهلًا بك في معلم الحاسب', 'Welcome to cmp-tch') }}
                            </h2>
                            <p id="tour-text" class="text-sm text-ink-secondary leading-relaxed">
                                <template v-if="cover === 'end'">{{ t('تعرّفت على كل الصفحات. ولشرح أي صفحة من جديد اضغط «شرح الصفحة» بجانب عنوانها.', 'You have seen every page. To hear about one again, press "Explain" beside its title.') }}</template>
                                <template v-else>{{ t(`جولة تمر على القائمة وتفتح لك الصفحات واحدة واحدة وتشرح ما فيها. عدد الصفحات: ${stops.length}. اضغط «التالي» فقط.`, `A tour that goes through the menu, opens the ${stops.length} pages one by one, and explains them. You only press Next.`) }}</template>
                            </p>
                        </div>
                    </div>
                    <div class="flex flex-wrap justify-center gap-2">
                        <AppButton data-next @click="next">{{ cover === 'end' ? t('تم', 'Done') : tour.at ? t('أكمل من حيث توقفت', 'Continue') : t('ابدأ الجولة', 'Start the tour') }}</AppButton>
                        <AppButton v-if="cover === 'welcome' && tour.at" variant="secondary" @click="start(0)">{{ t('من البداية', 'Start over') }}</AppButton>
                        <AppButton v-if="cover === 'welcome'" variant="secondary" @click="close">{{ t('تخطي', 'Skip') }}</AppButton>
                    </div>
                </div>

                <template v-else>
                    <div v-if="!single" class="h-1 bg-surface-subtle" aria-hidden="true">
                        <div class="h-full bg-logo" :style="{ width: `${((tour.at + (index + 1) / steps.length) / stops.length) * 100}%` }" />
                    </div>
                    <div class="p-4">
                        <div class="flex items-center justify-between gap-2 -mt-1 mb-2">
                            <span class="text-xs text-ink-muted tabular-nums">
                                <template v-if="!single">{{ t(`الصفحة ${tour.at + 1} من ${stops.length}`, `Page ${tour.at + 1} of ${stops.length}`) }} · </template>{{ t(`الخطوة ${index + 1} من ${steps.length}`, `Step ${index + 1} of ${steps.length}`) }}
                            </span>
                            <button type="button" class="-me-2 h-10 sm:h-8 px-2 inline-flex items-center gap-1 text-xs text-ink-secondary hover:text-ink cursor-pointer" @click="close">
                                <X class="w-3.5 h-3.5" :stroke-width="1.75" aria-hidden="true" />{{ single ? t('إغلاق', 'Close') : t('إنهاء الجولة', 'End tour') }}
                            </button>
                        </div>
                        <div class="flex items-start gap-3" aria-live="polite">
                            <span class="shrink-0 w-10 h-10 rounded-mini bg-primary-soft text-primary-dark inline-flex items-center justify-center"><AppIcon :name="current.icon" size="w-5 h-5" /></span>
                            <div class="min-w-0 space-y-1">
                                <h2 id="tour-title" class="text-base font-bold text-ink">{{ t(step[1], step[2]) }}</h2>
                                <p id="tour-text" class="text-sm text-ink-secondary leading-relaxed">{{ t(step[3], step[4]) }}</p>
                            </div>
                        </div>
                        <div class="mt-4 flex items-center gap-2">
                            <button v-if="!single && !isLast" type="button" class="me-auto min-h-[42px] sm:min-h-[36px] text-sm text-ink-secondary underline underline-offset-4 hover:text-ink cursor-pointer" @click="leave(1)">{{ t('تخطي الصفحة', 'Skip page') }}</button>
                            <AppButton v-if="index || (!single && tour.at)" variant="secondary" class="ms-auto" @click="back">{{ t('السابق', 'Back') }}</AppButton>
                            <AppButton data-next :class="index || (!single && tour.at) ? '' : 'ms-auto'" @click="next">{{ single && isLast ? t('تم', 'Done') : t('التالي', 'Next') }}</AppButton>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </Teleport>
</template>
