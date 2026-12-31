<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue';
import { asked } from '../../utils/confirm';
import { ACTIONS } from '../../utils/actions';
import { useLocale } from '../../composables/useLocale';
import AppButton from './AppButton.vue';

const { locale } = useLocale();
const t = (ar, en) => (locale.value === 'ar' ? ar : en);
const kind = computed(() => ACTIONS[asked.value?.action] || ACTIONS.save);
const danger = computed(() => kind.value.variant === 'danger' || ['cancel', 'disable'].includes(asked.value?.action));
const tint = computed(() => (danger.value ? 'bg-danger-soft text-danger' : 'bg-primary-soft text-primary-dark'));
const label = computed(() => asked.value?.label || (asked.value?.action === 'delete' ? t('حذف', 'Delete') : t('نعم', 'Yes')));

const box = ref(null);
const before = document.activeElement;
const answer = (yes) => asked.value?.answer(yes);
const buttons = () => [...box.value.querySelectorAll('button')];
const onKey = (e) => {
    if (e.key === 'Escape') {
        e.stopPropagation();
        answer(false);
    }
    if (e.key === 'Tab') {
        e.preventDefault();
        const list = buttons();
        list[(list.indexOf(document.activeElement) + 1) % list.length].focus();
    }
};
// The safe answer is the one in focus
onMounted(() => {
    document.addEventListener('keydown', onKey, true);
    nextTick(() => buttons().at(-1)?.focus());
});
onUnmounted(() => {
    document.removeEventListener('keydown', onKey, true);
    if (before?.isConnected) before.focus?.({ preventScroll: true });
});
</script>

<template>
    <div class="fade-in fixed inset-0 z-[80] bg-[#141919]/50 p-4 flex items-end sm:items-center justify-center" @click.self="answer(false)">
        <div ref="box" role="alertdialog" aria-modal="true" aria-labelledby="confirm-title" class="sheet window-in w-full max-w-sm rounded-card border border-border bg-surface p-5 space-y-5">
            <div class="flex items-start gap-3">
                <span :class="['shrink-0 w-10 h-10 rounded-mini inline-flex items-center justify-center', tint]" aria-hidden="true">
                    <component :is="kind.icon" class="w-5 h-5" :stroke-width="1.75" />
                </span>
                <div class="min-w-0 flex-1 space-y-1 self-center">
                    <h2 id="confirm-title" class="text-base font-bold text-ink leading-relaxed break-words">{{ asked?.title }}</h2>
                    <p v-if="asked?.note" class="text-sm text-ink-secondary leading-relaxed">{{ asked?.note }}</p>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <AppButton :action="asked?.action" :variant="danger ? 'danger' : 'primary'" class="min-h-[44px]" @click="answer(true)">{{ label }}</AppButton>
                <AppButton action="back" class="min-h-[44px]" @click="answer(false)">{{ t('تراجع', 'Go back') }}</AppButton>
            </div>
        </div>
    </div>
</template>
