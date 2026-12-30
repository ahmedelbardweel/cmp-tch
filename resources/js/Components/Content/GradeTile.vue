<script setup>
import { computed } from 'vue';
import { gradeParts } from '../../utils/gradeParts';
import AppIcon from '../UI/AppIcon.vue';

// The grade as a teacher says it: a large number with the stage under it. The full name is written beside it.
const props = defineProps({
    grade: { type: Object, default: null },
    muted: { type: Boolean, default: false },
});
const parts = computed(() => gradeParts(props.grade?.name_ar));
</script>

<template>
    <span aria-hidden="true" :class="['shrink-0 w-16 h-16 sm:w-18 sm:h-18 rounded-[5px] flex flex-col items-center justify-center gap-1.5', muted ? 'bg-surface-subtle text-ink-muted' : 'bg-accent-soft text-accent']">
        <template v-if="parts">
            <span class="text-2xl sm:text-3xl font-bold leading-none tabular-nums">{{ parts.number }}</span>
            <span class="text-xs font-semibold leading-none">{{ parts.stage }}</span>
        </template>
        <AppIcon v-else name="library" size="w-7 h-7" />
    </span>
</template>
