<script setup>
import { nextTick, onUnmounted, ref } from 'vue';
import { Eye, ImageUp, Trash2, X } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';

// A photo that is its own button. Without a photo it opens the device's photos at once;
// with one it opens a small menu: view, change, delete. The slot is what the button shows.
const props = defineProps({
    src: { type: String, default: null },
    label: { type: String, required: true },
    accept: { type: String, default: 'image/*' },
    busy: { type: Boolean, default: false },
    round: { type: Boolean, default: false },
});
const emit = defineEmits(['choose', 'remove']);
defineOptions({ inheritAttrs: false });

const { t } = useNames();
const trigger = ref(null);
const picker = ref(null);
const layer = ref(null);
const open = ref(''); // menu, photo
const place = ref({});

// A phone changes only its height when the address bar moves; the menu stays then
let wide = 0;
const onResize = () => { if (window.innerWidth !== wide) close(); };
const show = (what) => {
    if (!open.value) {
        document.addEventListener('keydown', onKey, true);
        wide = window.innerWidth;
        window.addEventListener('resize', onResize);
    }
    open.value = what;
    nextTick(() => layer.value?.querySelector('button')?.focus({ preventScroll: true }));
};
const close = () => {
    if (!open.value) return;
    open.value = '';
    document.removeEventListener('keydown', onKey, true);
    window.removeEventListener('resize', onResize);
    trigger.value?.focus({ preventScroll: true });
};
const onKey = (e) => {
    if (e.key === 'Escape') {
        e.stopPropagation();
        close();
        return;
    }
    const step = { ArrowDown: 1, ArrowUp: -1, Tab: e.shiftKey ? -1 : 1 }[e.key];
    if (!step) return;
    e.preventDefault();
    const list = [...layer.value.querySelectorAll('button')];
    list[(list.indexOf(document.activeElement) + step + list.length) % list.length].focus();
};
onUnmounted(() => {
    document.removeEventListener('keydown', onKey, true);
    window.removeEventListener('resize', onResize);
});

const press = () => {
    if (props.busy) return;
    if (!props.src) {
        picker.value.click();
        return;
    }
    // On the computer the menu hangs from the photo; on the phone it rises from the bottom
    const box = trigger.value.getBoundingClientRect();
    const height = 150;
    place.value = window.innerWidth < 640 ? {} : {
        top: `${box.bottom + 8 + height > window.innerHeight ? Math.max(8, box.top - 8 - height) : box.bottom + 8}px`,
        left: `${Math.min(Math.max(8, box.right - 208), window.innerWidth - 216)}px`,
    };
    show('menu');
};
const change = () => {
    close();
    picker.value.click();
};
const remove = () => {
    close();
    emit('remove');
};
const onChange = (event) => {
    const file = event.target.files?.[0];
    event.target.value = '';
    if (file) emit('choose', file);
};
const row = 'w-full min-h-[48px] sm:min-h-[44px] px-4 flex items-center gap-3 text-sm font-medium text-start hover:bg-surface-subtle focus:outline-none focus-visible:bg-surface-subtle transition-colors cursor-pointer';
</script>

<template>
    <button ref="trigger" type="button" v-bind="$attrs" :aria-label="label" :title="label" :aria-haspopup="src ? 'menu' : undefined" :aria-expanded="src ? open === 'menu' : undefined" :aria-busy="busy || undefined" @click="press"><slot /></button>
    <input ref="picker" type="file" :accept="accept" class="hidden" tabindex="-1" @change="onChange" />

    <Teleport to="body"><Transition name="leave">
        <div v-if="open === 'menu'" ref="layer" class="fade-in fixed inset-0 z-[70] max-sm:bg-[#141919]/50" @click.self="close" @wheel.passive="close">
            <div role="menu" :aria-label="label" :style="place" class="sheet rise-in absolute max-sm:inset-x-3 max-sm:bottom-3 sm:w-52 rounded-card border border-border bg-surface shadow-lg overflow-hidden divide-y divide-border-subtle">
                <button type="button" role="menuitem" :class="[row, 'text-ink']" @click="show('photo')"><Eye class="w-4 h-4 text-ink-secondary" :stroke-width="1.75" aria-hidden="true" />{{ t('عرض الصورة', 'View photo') }}</button>
                <button type="button" role="menuitem" :class="[row, 'text-ink']" @click="change"><ImageUp class="w-4 h-4 text-accent" :stroke-width="1.75" aria-hidden="true" />{{ t('تغيير الصورة', 'Change photo') }}</button>
                <button type="button" role="menuitem" :class="[row, 'text-danger']" @click="remove"><Trash2 class="w-4 h-4" :stroke-width="1.75" aria-hidden="true" />{{ t('حذف الصورة', 'Delete photo') }}</button>
            </div>
        </div>
        <div v-else-if="open" ref="layer" role="dialog" aria-modal="true" :aria-label="t('الصورة', 'Photo')" class="fade-in fixed inset-0 z-[70] bg-[#141919]/85 p-4 flex items-center justify-center" @click.self="close">
            <button type="button" :aria-label="t('إغلاق', 'Close')" class="absolute top-4 end-4 w-11 h-11 rounded-full border border-white/25 bg-black/30 text-white inline-flex items-center justify-center hover:bg-black/60 transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-white/50" @click="close"><X class="w-5 h-5" :stroke-width="1.75" aria-hidden="true" /></button>
            <img :src="src" alt="" :class="['window-in object-cover', round ? 'w-[min(80vw,400px)] aspect-square rounded-full' : 'max-w-full max-h-[80vh] rounded-ctl']" />
        </div>
    </Transition></Teleport>
</template>
