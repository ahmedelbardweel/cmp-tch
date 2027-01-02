<script setup>
import { computed } from 'vue';
import { useNames } from '../../composables/useNames';
import SideRow from './SideRow.vue';

// The sections above the services of a subject: exams alone, booklets alone. One row that moves sideways.
const props = defineProps({
    groups: { type: Array, required: true },
    active: { type: String, default: '' },
});
defineEmits(['choose']);

const { t } = useNames();
const options = computed(() => [
    { key: '', name: t('الكل', 'All'), count: props.groups.reduce((sum, g) => sum + g.types.length, 0) },
    ...props.groups.map((g) => ({ key: g.key, name: g.name, count: g.types.length })),
]);
</script>

<template>
    <SideRow v-if="groups.length > 1" :active="active" :items="options" data-tour="groups" :aria-label="t('أقسام الخدمات', 'Sections of services')">
        <button
            v-for="option in options"
            :key="option.key"
            type="button"
            :aria-pressed="active === option.key"
            :class="[
                'shrink-0 min-h-[42px] px-3.5 rounded-full border text-sm inline-flex items-center gap-2 whitespace-nowrap transition-colors cursor-pointer focus:outline-none focus-visible:border-ink-muted',
                active === option.key ? 'bg-primary-soft border-border-strong text-ink font-bold' : 'bg-surface border-border text-ink-secondary font-medium hover:border-border-strong hover:text-ink',
            ]"
            @click="$emit('choose', option.key)"
        >{{ option.name }}<span :class="['text-xs tabular-nums', active === option.key ? 'text-accent' : 'text-ink-muted']">{{ option.count }}</span></button>
    </SideRow>
</template>
