<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { X } from 'lucide-vue-next';
import { usePage } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import { actionOf } from '../../utils/actions';
import AppButton from '../UI/AppButton.vue';

// What FormCard shows, in the page or in a window: a title, the sections (FormSection), and the buttons always in the same place.
// The cancel button shows when the page listens to it.
const props = defineProps({
    title: { type: String, default: '' },
    note: { type: String, default: '' },
    submit: { type: String, default: '' },
    busy: { type: Boolean, default: false },
    // What the button says while it works, such as "Uploading 40%"
    busyText: { type: String, default: '' },
    disabled: { type: Boolean, default: false },
    error: { type: String, default: '' },
    // Keeps the buttons in sight. A form that can be cancelled always does.
    sticky: { type: Boolean, default: false },
    onCancel: { type: Function, default: null },
    // In a window over the page: the title stays in sight, with a button that closes
    window: { type: Boolean, default: false },
    onClose: { type: Function, default: null },
});
defineEmits(['submit']);
const { t } = useNames();

// The button itself says that the save worked
const page = usePage();
const saved = ref(false);
let timer;
watch(() => props.busy, (now, before) => {
    clearTimeout(timer);
    saved.value = before && !now && !props.error && !!page.props.flash?.success && !Object.keys(page.props.errors || {}).length;
    if (saved.value) timer = setTimeout(() => { saved.value = false; }, 2000);
});
onUnmounted(() => clearTimeout(timer));
const label = computed(() => props.submit || t('حفظ', 'Save'));

// Opened from a button further down the page, the form is brought into sight
const root = ref(null);
onMounted(() => {
    if (!props.onCancel || props.window) return;
    const { top } = root.value.getBoundingClientRect();
    if (top < 0 || top > document.documentElement.clientHeight * 0.6) root.value.scrollIntoView({ block: 'start' });
});
</script>

<template>
    <section ref="root" class="scroll-mt-20 bg-surface border border-border rounded-card min-w-0 flex flex-col">
        <form class="flex-1 flex flex-col" @submit.prevent="$emit('submit')">
            <header v-if="title || $slots.header" :class="['px-4 sm:px-6 border-b border-border flex items-center justify-between gap-3', window ? 'sheet bg-surface sticky top-0 z-20 py-3' : 'py-4 flex-wrap']">
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-ink break-words">{{ title }}</h2>
                    <p v-if="note" class="mt-0.5 text-xs text-ink-secondary leading-relaxed">{{ note }}</p>
                </div>
                <slot name="header" />
                <button v-if="window" type="button" data-window-close class="shrink-0 w-10 h-10 inline-flex items-center justify-center rounded-full border border-border text-ink-secondary hover:text-ink hover:bg-surface-subtle transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30" :aria-label="t('إغلاق', 'Close')" :title="t('إغلاق', 'Close')" @click="onClose()"><X class="w-4 h-4" :stroke-width="1.75" aria-hidden="true" /></button>
            </header>

            <div class="flex-1 @container px-4 sm:px-6 divide-y divide-border-subtle">
                <slot />
            </div>

            <footer :class="['px-4 sm:px-6 py-3.5 border-t border-border rounded-b-card space-y-3', sticky || onCancel ? 'sheet bg-surface sticky bottom-0 z-10' : 'bg-surface-subtle']">
                <slot name="status" />
                <p v-if="error" role="alert" class="text-sm text-danger">{{ error }}</p>
                <div class="flex flex-wrap items-center gap-3 [&_button]:whitespace-nowrap">
                    <slot name="buttons">
                        <AppButton type="submit" :action="saved ? 'publish' : actionOf(label)" class="min-h-[44px] px-6 max-sm:flex-1" :loading="busy" :disabled="disabled">{{ busy ? busyText || t('جارٍ الحفظ', 'Saving') : saved ? t('تم', 'Done') : label }}</AppButton>
                        <AppButton v-if="onCancel" action="cancel" class="min-h-[44px] px-5" @click="onCancel()">{{ t('إلغاء', 'Cancel') }}</AppButton>
                    </slot>
                    <slot name="more" />
                </div>
            </footer>
        </form>
    </section>
</template>
