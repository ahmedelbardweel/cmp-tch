<script setup>
import { computed, onMounted, ref } from 'vue';
import { useNames } from '../../composables/useNames';

// The sections above the services of a subject: exams alone, booklets alone. On a phone the row moves sideways.
const props = defineProps({
    groups: { type: Array, required: true },
    active: { type: String, default: '' },
});
defineEmits(['choose']);

const { t } = useNames();
// A remembered section may be beyond the edge of a phone
const row = ref(null);
onMounted(() => props.active && row.value?.querySelector('[aria-pressed="true"]')?.scrollIntoView({ inline: 'center', block: 'nearest' }));

const options = computed(() => [
    { key: '', name: t('الكل', 'All'), count: props.groups.reduce((sum, g) => sum + g.types.length, 0) },
    ...props.groups.map((g) => ({ key: g.key, name: g.name, count: g.types.length })),
]);
</script>

<template>
    <div v-if="groups.length > 1" ref="row" data-tour="groups" role="group" :aria-label="t('أقسام الخدمات', 'Sections of services')" class="flex gap-2 sm:flex-wrap max-sm:-mx-3 max-sm:px-3 max-sm:overflow-x-auto max-sm:[scrollbar-width:none]">
        <button
            v-for="option in options"
            :key="option.key"
            type="button"
            :aria-pressed="active === option.key"
            :class="['shrink-0 min-h-[42px] px-3.5 rounded-[5px] border text-sm font-medium inline-flex items-center gap-2 whitespace-nowrap transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30', active === option.key ? 'bg-primary border-primary text-white' : 'bg-surface border-border text-ink hover:border-primary']"
            @click="$emit('choose', option.key)"
        >{{ option.name }}<span :class="['text-xs tabular-nums', active === option.key ? 'text-white/80' : 'text-ink-muted']">{{ option.count }}</span></button>
    </div>
</template>
