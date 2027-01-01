<script setup>
import { ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { X } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';

// A strip above the site header: where a teacher stands, and one thing to press.
const props = defineProps({
    // Remembers closing this strip apart from the others
    name: { type: String, required: true },
    variant: { type: String, default: 'accent' }, // accent, success
});

const { t } = useNames();
const looks = {
    accent: ['border-accent/30 bg-accent-soft', 'border-accent/35 hover:bg-accent/10 focus-visible:outline-accent'],
    success: ['border-success/25 bg-success-soft', 'border-success/35 hover:bg-success/10 focus-visible:outline-success'],
};

// Closed until the site is opened again: the browser forgets this when the tab is closed
const key = `${props.name}-closed-${usePage().props.auth.user.id}`;
const closed = ref(false);
try {
    closed.value = sessionStorage.getItem(key) === '1';
} catch {
    // Storage is blocked: the strip simply shows on every page
}

const close = () => {
    closed.value = true;
    try {
        sessionStorage.setItem(key, '1');
    } catch {
        // Same: closed on this page only
    }
};
</script>

<template>
    <div v-if="!closed" data-tour="access" :class="['border-b', looks[variant][0]]">
        <div class="max-w-7xl mx-auto px-2.5 sm:px-6 py-2 min-h-[52px] flex items-center justify-between gap-3">
            <p class="min-w-0 text-sm text-ink leading-relaxed"><slot /></p>
            <div class="shrink-0 flex items-center gap-2">
                <slot name="action" />
                <button type="button" :class="['h-10 w-10 inline-flex items-center justify-center rounded-full border bg-surface/50 text-ink-secondary hover:text-ink cursor-pointer focus-visible:outline-2', looks[variant][1]]" :aria-label="t('إغلاق الشريط', 'Close')" @click="close">
                    <X class="h-4 w-4" :stroke-width="1.75" aria-hidden="true" />
                </button>
            </div>
        </div>
    </div>
</template>
