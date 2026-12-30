<script setup>
import { computed, ref } from 'vue';
import { useNames } from '../../composables/useNames';

// Any number of a list of ids. Nothing chosen means all of them, so "all" is the first answer.
const ids = defineModel({ type: Array, default: () => [] });
const props = defineProps({
    // [{ id, label }], or groups of them: [{ key, name, options }]
    options: { type: Array, default: () => [] },
    groups: { type: Array, default: () => [] },
    label: { type: String, required: true },
    all: { type: String, required: true },
});
const lists = computed(() => (props.groups.length ? props.groups : [{ key: 'all', name: '', options: props.options }]));
const { t } = useNames();
// A long list stays closed while the answer is "all"
const long = computed(() => lists.value.reduce((n, list) => n + list.options.length, 0) > 12);
const open = ref(!long.value || ids.value.length > 0);
const has = (id) => ids.value.includes(Number(id));
const toggle = (id) => { ids.value = has(id) ? ids.value.filter((n) => n !== Number(id)) : [...ids.value, Number(id)]; };
const chip = (on) => [
    'min-h-[40px] px-3.5 rounded-[5px] border text-sm transition-colors cursor-pointer',
    on ? 'bg-primary text-white border-primary font-medium' : 'bg-surface border-border text-ink-secondary hover:border-primary hover:text-ink',
];
</script>

<template>
    <div role="group" :aria-label="label" class="space-y-3">
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" :aria-pressed="!ids.length" :class="chip(!ids.length)" @click="ids = []">{{ all }}</button>
            <button v-if="long" type="button" :aria-expanded="open" :class="chip(ids.length > 0)" @click="open = !open">{{ ids.length ? t(`المختار: ${ids.length}`, `Chosen: ${ids.length}`) : t('اختيار محدد', 'Choose some') }} {{ open ? '−' : '+' }}</button>
            <template v-if="!groups.length && open">
                <button v-for="row in options" :key="row.id" type="button" :aria-pressed="has(row.id)" :class="chip(has(row.id))" @click="toggle(row.id)">{{ row.label }}</button>
            </template>
        </div>
        <div v-for="group in open ? groups : []" :key="group.key" class="space-y-1.5">
            <p class="text-xs text-ink-secondary">{{ group.name }}</p>
            <div class="flex flex-wrap gap-2">
                <button v-for="row in group.options" :key="row.id" type="button" :aria-pressed="has(row.id)" :class="chip(has(row.id))" @click="toggle(row.id)">{{ row.label }}</button>
            </div>
        </div>
    </div>
</template>
