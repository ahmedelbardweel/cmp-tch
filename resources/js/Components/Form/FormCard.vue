<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, onUnmounted, ref } from 'vue';
import { useNames } from '../../composables/useNames';
import { askConfirm } from '../../utils/confirm';
import FormPanel from './FormPanel.vue';

// Every form of the admin (see FormPanel for its look). One that a button opens, so one that can be cancelled,
// comes as a window over the page. "inline" keeps it in its place.
defineOptions({ inheritAttrs: false });
const props = defineProps({
    inline: { type: Boolean, default: false },
    onCancel: { type: Function, default: null },
});
const { t } = useNames();
const floats = computed(() => !!props.onCancel && !props.inline);

const shade = ref(null);
const before = document.activeElement;
// Something was typed or chosen, so a press outside must not lose it
let touched = false;
const touch = (e) => { if (e.type !== 'click' || e.target.closest('[aria-pressed]')) touched = true; };
let asking = false;
const leave = async () => {
    if (asking) return;
    asking = true;
    const yes = !touched || await askConfirm(t('إغلاق النموذج دون حفظ؟ سيضيع ما كتبته.', 'Close without saving? What you wrote will be lost.'), 'cancel', t('إغلاق', 'Close'));
    asking = false;
    if (yes) props.onCancel?.();
};

// An open list closes by itself first. The browser may have closed it just before the key or the press arrives here.
let listLeft = 0;
const onFocusOut = (e) => { if (e.target.tagName === 'OPTION') listLeft = e.timeStamp; };
const listOpen = (e) => e.target.tagName === 'OPTION' || document.activeElement?.tagName === 'OPTION' || e.timeStamp - listLeft < 100;
const outside = (e) => { if (!listOpen(e)) leave(); };

// The page behind does not scroll
const hold = (e) => {
    const panel = shade.value.firstElementChild;
    if (!panel.contains(e.target) || (panel.scrollHeight <= panel.clientHeight && !e.target.closest('textarea, select'))) e.preventDefault();
};

const onKey = (e) => {
    if (e.key === 'Escape') {
        if (listOpen(e)) return;
        e.preventDefault();
        leave();
    }
    if (e.key !== 'Tab') return;
    const all = [...shade.value.querySelectorAll('a[href], button, input, select, textarea, summary')].filter((el) => !el.disabled && el.tabIndex >= 0 && el.getClientRects().length);
    const [first, last] = [all[0], all.at(-1)];
    if (e.shiftKey ? document.activeElement === first : document.activeElement === last) {
        e.preventDefault();
        (e.shiftKey ? last : first)?.focus();
    }
};

onMounted(() => {
    if (!floats.value) return;
    nextTick(() => {
        // On a phone the keyboard would cover the form before it is read
        const field = window.matchMedia('(pointer: coarse)').matches ? null : shade.value?.querySelector('input:not([type=hidden], [type=file]), select, textarea');
        (field || shade.value?.firstElementChild)?.focus({ preventScroll: true });
    });
});
// The window is gone at once, and only the shade fades
onBeforeUnmount(() => {
    if (!floats.value || !shade.value?.animate) return;
    const ghost = shade.value.cloneNode(false);
    ghost.removeAttribute('data-window');
    ghost.classList.remove('fade-in');
    ghost.style.pointerEvents = 'none';
    document.body.append(ghost);
    ghost.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 120, easing: 'ease-in' }).onfinish = () => ghost.remove();
});
onUnmounted(() => { if (floats.value && before?.isConnected) before.focus?.({ preventScroll: true }); });
</script>

<template>
    <Teleport v-if="floats" to="body">
        <div
            ref="shade"
            data-window
            class="fade-in fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-6 bg-black/50"
            @mousedown.self="outside"
            @focusout="onFocusOut"
            @wheel="hold"
            @touchmove="hold"
            @keydown="onKey"
            @input="touch"
            @change="touch"
            @click="touch"
        >
            <FormPanel
                v-bind="$attrs"
                window
                role="dialog"
                aria-modal="true"
                tabindex="-1"
                :aria-label="$attrs.title"
                class="sheet form-window w-full max-w-xl has-[h3]:max-w-3xl max-h-[92dvh] sm:max-h-full overflow-y-auto overscroll-contain max-sm:rounded-b-none focus:outline-none"
                :on-cancel="onCancel"
                :on-close="leave"
            >
                <template v-for="(_, name) in $slots" :key="name" #[name]="data"><slot :name="name" v-bind="data || {}" /></template>
            </FormPanel>
        </div>
    </Teleport>
    <FormPanel v-else v-bind="$attrs" :on-cancel="onCancel">
        <template v-for="(_, name) in $slots" :key="name" #[name]="data"><slot :name="name" v-bind="data || {}" /></template>
    </FormPanel>
</template>
