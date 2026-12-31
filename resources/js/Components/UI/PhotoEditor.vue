<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue';
import { ZoomIn, ZoomOut } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import { cropSquare } from '../../utils/shrinkImage';
import AppButton from './AppButton.vue';

// Before a personal photo is saved: drag it into place and zoom, then save the circle
const props = defineProps({ file: { type: File, required: true } });
const emit = defineEmits(['done', 'close', 'unreadable']);

const { t } = useNames();
const FRAME = 256;
const MOST = 4;
const url = URL.createObjectURL(props.file);
const box = ref(null);
const size = ref(null);
const zoom = ref(1);
const at = ref({ x: 0, y: 0 });
const saving = ref(false);

const scale = computed(() => (size.value ? (FRAME / Math.min(size.value.w, size.value.h)) * zoom.value : 1));
const look = computed(() => (size.value ? {
    width: `${size.value.w * scale.value}px`,
    height: `${size.value.h * scale.value}px`,
    transform: `translate(calc(-50% + ${at.value.x}px), calc(-50% + ${at.value.y}px))`,
} : { opacity: 0 }));

// The photo always fills the circle
const move = (x, y) => {
    const free = (side) => Math.max(0, (side * scale.value - FRAME) / 2);
    const keep = (v, most) => Math.min(most, Math.max(-most, v));
    at.value = { x: keep(x, free(size.value.w)), y: keep(y, free(size.value.h)) };
};
const zoomTo = (value) => {
    if (!size.value) return;
    const next = Math.min(MOST, Math.max(1, value));
    const by = next / zoom.value;
    zoom.value = next;
    move(at.value.x * by, at.value.y * by);
};

const fingers = new Map();
const spread = () => {
    const [a, b] = [...fingers.values()];
    return Math.hypot(a.x - b.x, a.y - b.y);
};
const down = (e) => {
    e.currentTarget.setPointerCapture(e.pointerId);
    fingers.set(e.pointerId, { x: e.clientX, y: e.clientY });
};
const drag = (e) => {
    const last = fingers.get(e.pointerId);
    if (!last || !size.value) return;
    const before = fingers.size === 2 ? spread() : 0;
    fingers.set(e.pointerId, { x: e.clientX, y: e.clientY });
    if (before) zoomTo(zoom.value * (spread() / before));
    else if (fingers.size === 1) move(at.value.x + e.clientX - last.x, at.value.y + e.clientY - last.y);
};
const up = (e) => fingers.delete(e.pointerId);
const arrows = { ArrowUp: [0, -10], ArrowDown: [0, 10], ArrowLeft: [-10, 0], ArrowRight: [10, 0] };
const nudge = (e) => {
    if (!arrows[e.key] || !size.value) return;
    e.preventDefault();
    move(at.value.x + arrows[e.key][0], at.value.y + arrows[e.key][1]);
};

const save = async () => {
    if (!size.value || saving.value) return;
    saving.value = true;
    const side = FRAME / scale.value;
    const photo = await cropSquare(props.file, [
        size.value.w / 2 - at.value.x / scale.value - side / 2,
        size.value.h / 2 - at.value.y / scale.value - side / 2,
        side,
    ]);
    photo ? emit('done', photo) : emit('unreadable');
};

const before = document.activeElement;
const onKey = (e) => {
    if (e.key === 'Escape') {
        e.stopPropagation();
        emit('close');
    }
    if (e.key === 'Tab') {
        e.preventDefault();
        const list = [...box.value.querySelectorAll('button, input, [tabindex="0"]')];
        list[(list.indexOf(document.activeElement) + (e.shiftKey ? -1 : 1) + list.length) % list.length].focus();
    }
};
onMounted(() => {
    document.addEventListener('keydown', onKey, true);
    nextTick(() => box.value?.querySelector('[tabindex="0"]')?.focus({ preventScroll: true }));
});
onUnmounted(() => {
    document.removeEventListener('keydown', onKey, true);
    URL.revokeObjectURL(url);
    if (before?.isConnected) before.focus?.({ preventScroll: true });
});
</script>

<template>
    <Teleport to="body">
        <div class="fade-in fixed inset-0 z-[70] bg-[#141919]/50 p-4 flex items-end sm:items-center justify-center" @click.self="emit('close')">
            <div ref="box" role="dialog" aria-modal="true" aria-labelledby="photo-editor-title" class="sheet window-in w-full max-w-sm rounded-card border border-border bg-surface p-5 space-y-5">
                <h2 id="photo-editor-title" class="text-base font-bold text-ink text-center">{{ t('اضبط صورتك', 'Adjust your photo') }}</h2>
                <div
                    tabindex="0"
                    role="group"
                    :aria-label="t('اسحب الصورة لتحريكها', 'Drag the photo to move it')"
                    class="relative mx-auto rounded-full overflow-hidden bg-primary-soft cursor-grab active:cursor-grabbing touch-none select-none focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/40"
                    :style="{ width: `${FRAME}px`, height: `${FRAME}px` }"
                    @pointerdown="down"
                    @pointermove="drag"
                    @pointerup="up"
                    @pointercancel="up"
                    @wheel.prevent="zoomTo(zoom * ($event.deltaY < 0 ? 1.08 : 0.92))"
                    @keydown="nudge"
                >
                    <img :src="url" alt="" draggable="false" class="absolute max-w-none pointer-events-none" style="left: 50%; top: 50%" :style="look" @load="size = { w: $event.target.naturalWidth, h: $event.target.naturalHeight }" @error="emit('unreadable')" />
                </div>
                <div dir="ltr" class="flex items-center gap-3 text-ink-secondary">
                    <ZoomOut class="w-4 h-4 shrink-0" :stroke-width="1.75" aria-hidden="true" />
                    <input type="range" min="1" :max="MOST" step="0.01" :value="zoom" :aria-label="t('التكبير', 'Zoom')" class="flex-1 min-w-0 h-10 accent-[var(--color-accent)] cursor-pointer" @input="zoomTo(Number($event.target.value))" />
                    <ZoomIn class="w-4 h-4 shrink-0" :stroke-width="1.75" aria-hidden="true" />
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <AppButton action="save" class="min-h-[44px]" :loading="saving" :disabled="!size" @click="save">{{ t('حفظ', 'Save') }}</AppButton>
                    <AppButton action="cancel" class="min-h-[44px]" @click="emit('close')">{{ t('إلغاء', 'Cancel') }}</AppButton>
                </div>
            </div>
        </div>
    </Teleport>
</template>
