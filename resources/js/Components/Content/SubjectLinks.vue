<script setup>
import { Link } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';

// Subjects in the side menu: a teacher's own, or all of them for those who fill them, by grade: one press opens its files
const props = defineProps({
    subjects: { type: Array, required: true },
    // The open subject
    current: { type: Number, default: null },
    // The page that opens one of them
    base: { type: String, default: '/library' },
    // Larger rows for a finger
    tall: { type: Boolean, default: false },
});
const emit = defineEmits(['go']);

const { t, nameOf } = useNames();
// The grade says it all, unless it has two subjects here; the track is named only when it is what tells two apart
const label = (row) => {
    const grade = props.subjects.filter((other) => other.grade?.id === row.grade?.id);
    const twice = grade.filter((other) => other.subject?.id === row.subject?.id).length > 1;
    return [row.grade, grade.length > 1 && row.subject, twice && row.track].filter(Boolean).map(nameOf).join(t('، ', ', '));
};
</script>

<template>
    <ul class="ms-5 ps-2 border-s border-border-subtle space-y-0.5" data-tour="my-subjects">
        <li v-for="row in subjects" :key="row.id">
            <Link
                :href="row.curriculum_id ? `${base}?curriculum_id=${row.curriculum_id}` : base"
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
