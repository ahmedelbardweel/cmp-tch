<script setup>
import { useNames } from '../../composables/useNames';
import AppIcon from '../UI/AppIcon.vue';

// How many files a subject has, for the top corner of its card
defineProps({ count: { type: Number, required: true } });
const { filesCount } = useNames();
</script>

<template>
    <span class="inline-flex items-center gap-1.5 min-h-7 px-2 rounded-[5px] border border-border bg-canvas text-xs font-semibold text-ink whitespace-nowrap tabular-nums">
        <AppIcon name="file" size="w-3.5 h-3.5" class="text-accent" />{{ filesCount(count) }}
    </span>
</template>
