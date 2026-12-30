<script setup>
import { onMounted, ref } from 'vue';
import { useNames } from '../../composables/useNames';
import AppButton from '../UI/AppButton.vue';

// Every form of the admin: a title, the sections (FormSection), and the buttons always in the same place.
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
});
defineEmits(['submit']);
const { t } = useNames();

// Opened from a button further down the page, the form is brought into sight
const root = ref(null);
onMounted(() => {
    if (!props.onCancel) return;
    const { top } = root.value.getBoundingClientRect();
    if (top < 0 || top > window.innerHeight * 0.6) root.value.scrollIntoView({ block: 'start' });
});
</script>

<template>
    <section ref="root" class="scroll-mt-20 bg-surface border border-border rounded-[5px] min-w-0 flex flex-col">
        <form class="flex-1 flex flex-col" @submit.prevent="$emit('submit')">
            <header v-if="title || $slots.header" class="px-4 sm:px-6 py-4 border-b border-border flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-ink break-words">{{ title }}</h2>
                    <p v-if="note" class="mt-0.5 text-xs text-ink-secondary leading-relaxed">{{ note }}</p>
                </div>
                <slot name="header" />
            </header>

            <div class="flex-1 @container px-4 sm:px-6 divide-y divide-border-subtle">
                <slot />
            </div>

            <footer :class="['px-4 sm:px-6 py-3.5 border-t border-border bg-surface-subtle rounded-b-[5px] space-y-3', sticky || onCancel ? 'sticky bottom-0 z-10' : '']">
                <slot name="status" />
                <p v-if="error" role="alert" class="text-sm text-danger">{{ error }}</p>
                <div class="flex flex-wrap items-center gap-2.5">
                    <slot name="buttons">
                        <AppButton type="submit" class="min-h-[44px] px-6 max-sm:flex-1" :disabled="busy || disabled">{{ busy ? busyText || t('جارٍ الحفظ...', 'Saving...') : submit || t('حفظ', 'Save') }}</AppButton>
                        <AppButton v-if="onCancel" variant="secondary" class="min-h-[44px] px-5" @click="onCancel()">{{ t('إلغاء', 'Cancel') }}</AppButton>
                    </slot>
                    <slot name="more" />
                </div>
            </footer>
        </form>
    </section>
</template>
