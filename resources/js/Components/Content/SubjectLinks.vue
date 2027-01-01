<script setup>
import { Link } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';

// The teacher's own subjects in the side menu, by grade: one press opens its files
const props = defineProps({
    subjects: { type: Array, required: true },
    // The open subject
    current: { type: Number, default: null },
    // Larger rows for a finger
    tall: { type: Boolean, default: false },
});
const emit = defineEmits(['go']);

const { t, nameOf } = useNames();
// The grade says it all, unless the teacher has two subjects in it
const label = (row) => {
    const alone = props.subjects.filter((other) => other.grade?.id === row.grade?.id).length === 1;
    return (alone ? [row.grade] : [row.grade, row.subject, row.track]).filter(Boolean).map(nameOf).join(t('، ', ', '));
};
</script>

<template>
    <ul class="ms-5 ps-2 border-s border-border-subtle space-y-0.5" data-tour="my-subjects">
        <li v-for="row in subjects" :key="row.id">
            <Link
                :href="row.curriculum_id ? `/library?curriculum_id=${row.curriculum_id}` : '/library'"
                :aria-current="current && row.curriculum_id === current ? 'page' : undefined"
                :class="[
                    'flex items-center px-3 text-[13px] leading-snug rounded-full transition-colors duration-150 text-start',
                    tall ? 'min-h-[44px] py-2' : 'min-h-9 py-1.5',
                    current && row.curriculum_id === current ? 'bg-primary-soft text-primary-dark font-semibold' : 'text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                ]"
                @click="emit('go')"
            >
                {{ label(row) }}
            </Link>
        </li>
    </ul>
</template>
