<script setup>
import { computed, watch } from 'vue';
import { useNames } from '../../composables/useNames';

// Picks the subjects of a plan that is sold by number of subjects.
const props = defineProps({
    modelValue: { type: Array, default: () => [] },
    plan: { type: Object, required: true },
    stages: { type: Array, default: () => [] },
    available: { type: Array, default: () => [] },
});
const emit = defineEmits(['update:modelValue']);

const { t, nameOf, subjectName } = useNames();
const keyOf = (r) => `${r.grade_id}-${r.subject_id}-${r.academic_track_id || ''}`;
const allows = (ids, id) => !ids?.length || ids.map(Number).includes(Number(id));
const picked = computed(() => new Set(props.modelValue.map(keyOf)));
const full = computed(() => props.modelValue.length >= props.plan.subjects_limit);

const grades = computed(() =>
    props.stages
        .filter((stage) => allows(props.plan.allowed_stage_ids, stage.id))
        .flatMap((stage) => stage.grades || [])
        .filter((grade) => allows(props.plan.allowed_grade_ids, grade.id))
        .map((grade) => ({ grade, subjects: props.available.filter((r) => r.grade_id === grade.id && allows(props.plan.allowed_subject_ids, r.subject_id)) }))
        .filter((g) => g.subjects.length),
);

const toggle = (row) => {
    const key = keyOf(row);
    if (picked.value.has(key)) return emit('update:modelValue', props.modelValue.filter((r) => keyOf(r) !== key));
    const next = { grade_id: row.grade_id, subject_id: row.subject_id, academic_track_id: row.academic_track_id || null };
    // With one subject allowed, a new choice replaces the old one
    if (props.plan.subjects_limit === 1) return emit('update:modelValue', [next]);
    if (!full.value) emit('update:modelValue', [...props.modelValue, next]);
};
watch(() => props.plan.id, () => emit('update:modelValue', []));
</script>

<template>
    <div class="space-y-3">
        <p class="text-sm font-semibold text-ink">
            {{ t('اختر مقرراتك', 'Choose your subjects') }}
            <span class="text-xs font-normal text-ink-secondary">({{ t(`${modelValue.length} من ${plan.subjects_limit}`, `${modelValue.length} of ${plan.subjects_limit}`) }})</span>
        </p>
        <div class="max-h-72 overflow-y-auto space-y-3">
            <fieldset v-for="g in grades" :key="g.grade.id" class="space-y-1.5">
                <legend class="text-xs font-medium text-ink-secondary">{{ nameOf(g.grade) }}</legend>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="row in g.subjects"
                        :key="keyOf(row)"
                        type="button"
                        :aria-pressed="picked.has(keyOf(row))"
                        :disabled="full && plan.subjects_limit > 1 && !picked.has(keyOf(row))"
                        :class="[
                            'min-h-[40px] px-3 rounded-[5px] border text-sm transition-colors enabled:cursor-pointer disabled:opacity-50',
                            picked.has(keyOf(row)) ? 'bg-primary border-primary text-white' : 'bg-surface border-border text-ink enabled:hover:border-primary',
                        ]"
                        @click="toggle(row)"
                    >{{ picked.has(keyOf(row)) ? '✓ ' : '' }}{{ subjectName(row) }}</button>
                </div>
            </fieldset>
            <p v-if="!grades.length" class="text-sm text-ink-muted">{{ t('لا توجد مقررات متاحة لهذه الباقة بعد.', 'No subjects are available for this plan yet.') }}</p>
        </div>
    </div>
</template>
