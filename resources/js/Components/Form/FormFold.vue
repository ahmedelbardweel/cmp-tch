<script setup>
import { ChevronDown } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import AppBadge from '../UI/AppBadge.vue';
import Unfold from '../UI/Unfold.vue';

// A part of a long form that opens and closes
const open = defineModel('open', { type: Boolean, default: false });
defineProps({
    title: { type: String, required: true },
    note: { type: String, default: '' },
    count: { type: Number, default: null },
    error: { type: Boolean, default: false },
});
const { t } = useNames();
</script>

<template>
    <section class="bg-surface border border-border rounded-[5px]">
        <button
            type="button"
            :aria-expanded="open"
            class="w-full min-h-[56px] px-4 sm:px-6 py-3 flex items-center justify-between gap-3 text-start rounded-[5px] hover:bg-surface-subtle transition-colors cursor-pointer"
            @click="open = !open"
        >
            <span class="min-w-0">
                <span class="flex flex-wrap items-center gap-2">
                    <span class="text-sm sm:text-base font-bold text-ink">{{ title }}</span>
                    <AppBadge v-if="count !== null" variant="neutral">{{ count }}</AppBadge>
                    <AppBadge v-if="error" variant="danger">{{ t('يحتاج تصحيحًا', 'Needs a fix') }}</AppBadge>
                </span>
                <span v-if="note" class="block mt-0.5 text-xs text-ink-secondary leading-relaxed">{{ note }}</span>
            </span>
            <ChevronDown :class="['w-4 h-4 text-ink-muted shrink-0 transition-transform', open ? 'rotate-180' : '']" :stroke-width="1.75" aria-hidden="true" />
        </button>
        <Unfold><div v-show="open" class="@container px-4 sm:px-6 border-t border-border-subtle divide-y divide-border-subtle"><slot /></div></Unfold>
    </section>
</template>
