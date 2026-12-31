<script setup>
import { onUnmounted, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { CircleCheck, X } from 'lucide-vue-next';
import { useLocale } from '../../composables/useLocale';

// "Saved", "Deleted"... appears at the bottom, wherever the person has scrolled, and leaves on its own
const page = usePage();
const { locale } = useLocale();
const text = ref('');
let timer;
const start = () => {
    clearTimeout(timer);
    timer = setTimeout(() => { text.value = ''; }, Math.max(4500, text.value.length * 90));
};
const stop = () => clearTimeout(timer);
watch(() => page.props.flash, (flash) => {
    if (!flash?.success) return;
    text.value = flash.success;
    start();
}, { immediate: true });
onUnmounted(stop);
</script>

<template>
    <div class="fixed inset-x-0 bottom-0 z-[70] p-4 flex justify-center pointer-events-none" role="status" aria-live="polite">
        <Transition name="toast">
            <div v-if="text" class="sheet pointer-events-auto max-w-md flex items-center gap-3 rounded-card border border-success/40 bg-surface ps-3 pe-1.5 py-1.5" @mouseenter="stop" @mouseleave="start">
                <CircleCheck class="toast-mark shrink-0 w-5 h-5 text-success" :stroke-width="1.75" aria-hidden="true" />
                <p class="min-w-0 text-sm font-medium text-ink leading-relaxed break-words">{{ text }}</p>
                <button type="button" class="shrink-0 w-10 h-10 inline-flex items-center justify-center rounded-full text-ink-muted hover:text-ink hover:bg-surface-subtle cursor-pointer" :aria-label="locale === 'ar' ? 'إغلاق' : 'Close'" @click="text = ''">
                    <X class="w-4 h-4" :stroke-width="1.75" aria-hidden="true" />
                </button>
            </div>
        </Transition>
    </div>
</template>
