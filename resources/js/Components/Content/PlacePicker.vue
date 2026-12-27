<script setup>
import { computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';

// Year, semester, grade and subject on one line. Shared by the staff and teacher pages.
const props = defineProps({
    base: { type: String, required: true },
    years: { type: Array, default: () => [] },
    semesters: { type: Array, default: () => [] },
    stages: { type: Array, default: () => [] },
    place: { type: Object, required: true },
    subjects: { type: Array, default: () => [] },
    curriculum: { type: Object, default: null },
});

const { t, nameOf, subjectName, filesCount } = useNames();
const selectClass =
    'w-full min-h-[44px] rounded-[5px] border border-border bg-surface px-3 py-2 text-[16px] text-ink focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/15';

const activeStages = computed(() => props.stages.filter((s) => s.grades?.length));

const go = (params) => router.get(props.base, params, { preserveScroll: true });

const pickGrade = (id) => go({ year_id: props.place.year_id, semester_id: props.place.semester_id, grade_id: id });
const pickYear = (id) => go({ year_id: id, ...(props.place.grade_id ? { grade_id: props.place.grade_id } : {}) });
const pickSemester = (id) =>
    go({
        year_id: props.place.year_id,
        semester_id: id,
        ...(props.place.grade_id ? { grade_id: props.place.grade_id } : {}),
        // Stay on the same subject in the other semester
        ...(props.curriculum ? { subject_id: props.curriculum.subject_id } : {}),
        ...(props.curriculum?.academic_track_id ? { track_id: props.curriculum.academic_track_id } : {}),
    });
</script>

<template>
    <div class="space-y-4">
        <div :class="['grid grid-cols-1 gap-3', years.length > 1 ? 'sm:grid-cols-3' : 'sm:grid-cols-2']">
            <label class="space-y-1.5 block">
                <span class="block text-sm font-medium text-ink">{{ t('الصف', 'Grade') }}</span>
                <select :value="place.grade_id || ''" :class="selectClass" @change="pickGrade($event.target.value)">
                    <option value="" disabled>{{ t('اختر الصف', 'Choose a grade') }}</option>
                    <optgroup v-for="stage in activeStages" :key="stage.id" :label="nameOf(stage)">
                        <option v-for="grade in stage.grades" :key="grade.id" :value="grade.id">{{ nameOf(grade) }}</option>
                    </optgroup>
                </select>
            </label>
            <label class="space-y-1.5 block">
                <span class="block text-sm font-medium text-ink">{{ t('الفصل الدراسي', 'Semester') }}</span>
                <select :value="place.semester_id || ''" :class="selectClass" @change="pickSemester($event.target.value)">
                    <option v-if="!semesters.length" value="">{{ t('لا توجد فصول', 'No semesters') }}</option>
                    <option v-for="s in semesters" :key="s.id" :value="s.id">{{ nameOf(s) }}</option>
                </select>
            </label>
            <label v-if="years.length > 1" class="space-y-1.5 block">
                <span class="block text-sm font-medium text-ink">{{ t('العام الدراسي', 'Academic year') }}</span>
                <select :value="place.year_id || ''" :class="selectClass" @change="pickYear($event.target.value)">
                    <option v-for="y in years" :key="y.id" :value="y.id">{{ nameOf(y) }}</option>
                </select>
            </label>
        </div>

        <div v-if="place.grade_id" class="space-y-2">
            <p class="text-sm font-medium text-ink">{{ t('المادة', 'Subject') }}</p>
            <div class="flex flex-wrap gap-2">
                <button
                    v-for="row in subjects"
                    :key="row.id"
                    type="button"
                    :aria-pressed="curriculum?.id === row.id"
                    :class="[
                        'min-h-[44px] px-4 py-2 rounded-[5px] border text-sm font-medium transition-colors cursor-pointer inline-flex items-center gap-2',
                        curriculum?.id === row.id
                            ? 'bg-primary border-primary text-white'
                            : 'bg-surface border-border text-ink hover:border-primary',
                    ]"
                    @click="go({ curriculum_id: row.id })"
                >
                    <span>{{ subjectName(row) }}</span>
                    <span :class="['text-xs font-normal', curriculum?.id === row.id ? 'text-white/85' : 'text-ink-muted']">{{ filesCount(row.files_count) }}</span>
                </button>
                <slot name="subjects-end" />
            </div>
            <p v-if="!subjects.length" class="text-sm text-ink-muted">
                {{ t('لا توجد مواد لهذا الصف في هذا الفصل بعد.', 'No subjects for this grade in this semester yet.') }}
            </p>
        </div>
    </div>
</template>
