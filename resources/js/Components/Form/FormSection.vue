<script setup>
import { useNames } from '../../composables/useNames';

// A part of a form: its name at the side (above on a phone) and its fields in two columns.
// A field that needs the whole width takes the class "wide".
defineProps({
    title: { type: String, default: '' },
    note: { type: String, default: '' },
    optional: { type: Boolean, default: false },
});
const { t } = useNames();
</script>

<template>
    <section :class="['py-5 sm:py-6', title ? 'grid gap-4 @2xl:grid-cols-[9.5rem_minmax(0,1fr)] @2xl:gap-6' : '']">
        <header v-if="title" class="min-w-0">
            <h3 class="text-sm font-bold text-ink">{{ title }} <span v-if="optional" class="text-xs font-normal text-ink-muted">{{ t('(اختياري)', '(optional)') }}</span></h3>
            <p v-if="note" class="mt-1 text-xs text-ink-secondary leading-relaxed">{{ note }}</p>
        </header>
        <div class="min-w-0 grid grid-cols-1 @lg:grid-cols-2 gap-x-4 gap-y-4 sm:gap-y-5 items-start [&>.wide]:col-span-full">
            <slot />
        </div>
    </section>
</template>
