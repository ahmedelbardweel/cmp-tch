<script setup>
import { onMounted, ref } from 'vue';
import { ChevronLeft, ChevronRight, Pause, Play } from 'lucide-vue-next';

// Slides that follow one another sideways without end. A slide stays seven seconds: the line that fills under its
// name is the clock, so stopping the line stops the slides. It rests while someone points at it or types in it.
const props = defineProps({
    // [{ key, label }]; the slot draws each one
    slides: { type: Array, required: true },
});

const now = ref(0);
const before = ref(-1);
const stopped = ref(false);
const over = ref(false);
const calm = ref(false);
onMounted(() => { calm.value = window.matchMedia('(prefers-reduced-motion: reduce)').matches; });

const go = (n) => {
    const next = (n + props.slides.length) % props.slides.length;
    if (next === now.value) return;
    before.value = now.value;
    now.value = next;
};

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
        class="relative w-full flex flex-col touch-pan-y"
        role="region"
        aria-roledescription="شرائح"
        aria-label="ما تقدمه المنصة"
        @pointerenter="over = $event.pointerType === 'mouse'"
        @pointerleave="over = false"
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

        <div class="relative w-full max-w-6xl mx-auto px-4 sm:px-6 pb-5 sm:pb-7 flex items-center gap-2 lg:gap-4">
            <button type="button" class="arrow side" aria-label="السابق" @click="go(now - 1)"><ChevronRight class="w-5 h-5" aria-hidden="true" /></button>
            <div class="flex-1 flex max-lg:justify-center lg:gap-3">
                <button
                    v-for="(slide, n) in slides"
                    :key="slide.key"
                    type="button"
                    :aria-label="slide.label"
                    :aria-current="n === now ? 'true' : undefined"
                    class="group min-h-[44px] max-lg:px-1 lg:flex-1 flex flex-col justify-center gap-2 cursor-pointer"
                    @click="go(n)"
                >
                    <span :class="['max-lg:hidden block text-sm font-semibold text-center transition', n === now ? 'text-ink' : 'text-ink-muted group-hover:text-ink']">{{ slide.label }}</span>
                    <span :class="['block h-1 rounded-full overflow-hidden bg-ink/25 transition-all duration-300 lg:w-full', n === now ? 'w-9' : 'w-3']">
                        <i
                            v-if="n === now"
                            :key="now"
                            :class="['block h-full rounded-full bg-logo', calm ? '' : 'clock']"
                            :style="{ animationPlayState: over || stopped ? 'paused' : 'running' }"
                            @animationend="go(now + 1)"
                        />
                    </span>
                </button>
            </div>
            <button v-if="!calm" type="button" class="arrow max-lg:absolute max-lg:start-3" :aria-label="stopped ? 'تشغيل الحركة' : 'إيقاف الحركة'" @click="stopped = !stopped">
                <component :is="stopped ? Play : Pause" class="w-4 h-4" aria-hidden="true" />
            </button>
            <button type="button" class="arrow side" aria-label="التالي" @click="go(now + 1)"><ChevronLeft class="w-5 h-5" aria-hidden="true" /></button>
        </div>
    </div>
</template>

<style scoped>
.moves {
    transition: transform 750ms cubic-bezier(0.65, 0, 0.2, 1);
}

.arrow {
    width: 40px;
    height: 40px;
    flex-shrink: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 5px;
    border: 1px solid var(--color-border-strong);
    background: color-mix(in srgb, var(--color-surface) 70%, transparent);
    color: var(--color-ink);
    cursor: pointer;
    transition: background-color 150ms;
}

.arrow:hover {
    background: var(--color-surface);
}

@media (max-width: 1023.9px) {
    .arrow {
        border-color: transparent;
        background: transparent;
    }

    /* A finger drags instead */
    .side {
        display: none;
    }
}

.clock {
    animation: clock 7s linear both;
}

@keyframes clock {
    from {
        width: 0;
    }
    to {
        width: 100%;
    }
}
</style>
