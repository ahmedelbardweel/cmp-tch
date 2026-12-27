<script setup>
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppCard from '../UI/AppCard.vue';
import AppButton from '../UI/AppButton.vue';

// A teacher picks grades and subjects once; the library then opens on them.
const props = defineProps({
    stages: { type: Array, default: () => [] },
    available: { type: Array, default: () => [] },
    chosen: { type: Array, default: () => [] },
});
const emit = defineEmits(['close']);

const { t, nameOf, subjectName } = useNames();
const keyOf = (r) => `${r.grade_id}-${r.subject_id}-${r.academic_track_id || ''}`;
const picked = ref(new Map(props.chosen.map((r) => [keyOf(r), r])));

// Only grades that have subjects this year
const grades = computed(() =>
    props.stages.flatMap((stage) =>
        (stage.grades || [])
            .map((grade) => ({ grade, stage, subjects: props.available.filter((r) => r.grade_id === grade.id) }))
            .filter((g) => g.subjects.length),
    ),
);

const toggle = (row) => {
    const next = new Map(picked.value);
    const key = keyOf(row);
    next.has(key) ? next.delete(key) : next.set(key, row);
    picked.value = next;
};

const form = useForm({});
const save = () =>
    form
        .transform(() => ({
            subjects: [...picked.value.values()].map((r) => ({ grade_id: r.grade_id, subject_id: r.subject_id, academic_track_id: r.academic_track_id || null })),
        }))
        .put('/library/subjects', { preserveScroll: true, onSuccess: () => emit('close') });
</script>

<template>
    <AppCard :title="t('اختر المواد التي تدرّسها', 'Choose the subjects you teach')" :subtitle="t('تختارها مرة واحدة، وتفتح لك مباشرة كل مرة. يمكنك تغييرها لاحقًا.', 'You choose once, and they open directly every time. You can change them later.')">
        <div v-if="grades.length" class="space-y-5">
            <fieldset v-for="g in grades" :key="g.grade.id" class="space-y-2">
                <legend class="text-sm font-semibold text-ink">{{ nameOf(g.grade) }}</legend>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="row in g.subjects"
                        :key="keyOf(row)"
                        type="button"
                        :aria-pressed="picked.has(keyOf(row))"
                        :class="[
                            'min-h-[44px] px-4 rounded-[5px] border text-sm font-medium transition-colors cursor-pointer',
                            picked.has(keyOf(row)) ? 'bg-primary border-primary text-white' : 'bg-surface border-border text-ink hover:border-primary',
                        ]"
                        @click="toggle(row)"
                    >{{ picked.has(keyOf(row)) ? '✓ ' : '' }}{{ subjectName(row) }}</button>
                </div>
            </fieldset>
            <div class="flex flex-wrap items-center gap-2">
                <AppButton :disabled="form.processing || (!picked.size && !chosen.length)" @click="save">{{ t('حفظ موادي', 'Save my subjects') }}</AppButton>
                <slot name="cancel" />
            </div>
            <p v-if="form.hasErrors" class="text-xs text-danger">{{ Object.values(form.errors)[0] }}</p>
        </div>
        <p v-else class="text-sm text-ink-secondary text-center py-6">{{ t('لم تُضف مواد لهذا العام بعد. تظهر هنا بعد أن يضيفها مدير المحتوى.', 'No subjects have been added this year yet.') }}</p>
    </AppCard>
</template>
