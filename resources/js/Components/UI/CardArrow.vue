<script setup>
import { ArrowLeft } from 'lucide-vue-next';

// Says that a card opens a page: an arrow, with a line of text under the larger cards.
// The card itself carries the classes `group card-link`.
defineProps({ text: { type: String, default: '' } });
</script>

<template>
    <span :class="text ? 'pt-3 border-t border-border-subtle flex items-center justify-between gap-2 text-xs sm:text-sm font-medium text-ink' : 'inline-flex shrink-0'">
        {{ text }}
        <ArrowLeft class="w-4 h-4 shrink-0 text-ink-muted ltr:rotate-180 motion-safe:transition-transform rtl:group-hover:-translate-x-1 ltr:group-hover:translate-x-1" :stroke-width="1.75" aria-hidden="true" />
    </span>
</template>
