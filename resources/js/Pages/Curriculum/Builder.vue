<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AddOption from '../../Components/UI/AddOption.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';

const props = defineProps({
    years: Array,
    stages: Array,
    subjects: Array,
    curricula: Array,
});

const { locale } = useLocale();

const assignForm = useForm({
    academic_year_id: props.years?.find((y) => y.is_current)?.id || props.years?.[0]?.id || '',
    educational_stage_id: '',
    grade_id: '',
    academic_track_id: '',
    semester_id: '',
    subject_id: '',
});

const selectedYear = computed(() => props.years.find((y) => String(y.id) === String(assignForm.academic_year_id)));
const availableSemesters = computed(() => selectedYear.value?.semesters || []);

const selectedStage = computed(() => props.stages.find((s) => String(s.id) === String(assignForm.educational_stage_id)));
const availableGrades = computed(() => selectedStage.value?.grades || []);
const availableTracks = computed(() => selectedStage.value?.tracks || []);

const onYearChange = () => {
    assignForm.semester_id = '';
};

const onStageChange = () => {
    assignForm.grade_id = '';
    assignForm.academic_track_id = '';
};

const submitAssign = () => {
    assignForm.post('/curriculum/assign', {
        preserveScroll: true,
        onSuccess: () => {
            assignForm.subject_id = '';
        },
    });
};

const expandedCurriculum = ref(props.curricula?.[0]?.id || null);

const unitInputs = reactive({});
const lessonInputs = reactive({});
const objectiveInputs = reactive({});

const addUnit = (curriculumId) => {
    const title = (unitInputs[curriculumId] || '').trim();
    if (!title) return;
    router.post(
        '/curriculum/units',
        { curriculum_id: curriculumId, title_ar: title },
        {
            preserveScroll: true,
            onSuccess: () => {
                unitInputs[curriculumId] = '';
            },
        },
    );
};

const addLesson = (unitId) => {
    const title = (lessonInputs[unitId] || '').trim();
    if (!title) return;
    router.post(
        '/curriculum/lessons',
        { curriculum_unit_id: unitId, title_ar: title },
        {
            preserveScroll: true,
            onSuccess: () => {
                lessonInputs[unitId] = '';
            },
        },
    );
};

const addObjective = (lessonId) => {
    const text = (objectiveInputs[lessonId] || '').trim();
    if (!text) return;
    router.post(
        '/curriculum/objectives',
        { curriculum_lesson_id: lessonId, objective_ar: text },
        {
            preserveScroll: true,
            onSuccess: () => {
                objectiveInputs[lessonId] = '';
            },
        },
    );
};

const nameOf = (obj, arKey = 'name_ar', enKey = 'name_en') => {
    if (!obj) return '';
    return locale.value === 'ar' ? obj[arKey] : (obj[enKey] || obj[arKey]);
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'المناهج والوحدات والدروس' : 'Curricula, Units & Lessons'" />

    <AppLayout
        :title="locale === 'ar' ? 'المناهج والوحدات والدروس' : 'Curricula, Units & Lessons'"
        :intro="locale === 'ar' ? 'أضف المادة إلى صفها، ثم وحداتها ودروسها.' : 'Add a subject to its grade, then its units and lessons.'"
        :back="{ href: '/content', label: locale === 'ar' ? 'كل المواد' : 'All subjects' }"
    >
        <!-- Assign Subject to Grade/Track/Semester -->
        <AppCard :title="locale === 'ar' ? 'توزيع مادة على صف وفصل دراسي' : 'Assign Subject to Curriculum'">
            <form @submit.prevent="submitAssign" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 items-end">
                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-ink">{{ locale === 'ar' ? 'العام الدراسي' : 'Academic Year' }}</label>
                    <select
                        v-model="assignForm.academic_year_id"
                        @change="onYearChange"
                        required
                        class="w-full rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                    >
                        <AddOption kind="year" @added="assignForm.academic_year_id = $event; onYearChange()" />
                        <option value="">{{ locale === 'ar' ? 'اختر العام...' : 'Select year...' }}</option>
                        <option v-for="y in years" :key="y.id" :value="y.id">{{ nameOf(y) }}</option>
                    </select>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-ink">{{ locale === 'ar' ? 'الفصل الدراسي' : 'Semester' }}</label>
                    <select
                        v-model="assignForm.semester_id"
                        required
                        class="w-full rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                    >
                        <AddOption v-if="assignForm.academic_year_id" kind="semester" :extra="{ academic_year_id: assignForm.academic_year_id }" @added="assignForm.semester_id = $event" />
                        <option value="">{{ locale === 'ar' ? 'اختر الفصل...' : 'Select semester...' }}</option>
                        <option v-for="s in availableSemesters" :key="s.id" :value="s.id">{{ nameOf(s) }}</option>
                    </select>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-ink">{{ locale === 'ar' ? 'المرحلة' : 'Stage' }}</label>
                    <select
                        v-model="assignForm.educational_stage_id"
                        @change="onStageChange"
                        required
                        class="w-full rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                    >
                        <AddOption kind="stage" @added="assignForm.educational_stage_id = $event; onStageChange()" />
                        <option value="">{{ locale === 'ar' ? 'اختر المرحلة...' : 'Select stage...' }}</option>
                        <option v-for="st in stages" :key="st.id" :value="st.id">{{ nameOf(st) }}</option>
                    </select>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-ink">{{ locale === 'ar' ? 'الصف الدراسي' : 'Grade' }}</label>
                    <select
                        v-model="assignForm.grade_id"
                        required
                        class="w-full rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                    >
                        <AddOption v-if="assignForm.educational_stage_id" kind="grade" :extra="{ educational_stage_id: assignForm.educational_stage_id }" @added="assignForm.grade_id = $event" />
                        <option value="">{{ locale === 'ar' ? 'اختر الصف...' : 'Select grade...' }}</option>
                        <option v-for="g in availableGrades" :key="g.id" :value="g.id">{{ nameOf(g) }}</option>
                    </select>
                </div>

                <div v-if="availableTracks.length" class="space-y-1.5">
                    <label class="block text-sm font-medium text-ink">{{ locale === 'ar' ? 'المسار (اختياري)' : 'Track (Optional)' }}</label>
                    <select
                        v-model="assignForm.academic_track_id"
                        class="w-full rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                    >
                        <AddOption kind="track" :extra="{ educational_stage_id: assignForm.educational_stage_id }" @added="assignForm.academic_track_id = $event" />
                        <option value="">{{ locale === 'ar' ? 'بدون مسار محدد' : 'No specific track' }}</option>
                        <option v-for="t in availableTracks" :key="t.id" :value="t.id">{{ nameOf(t) }}</option>
                    </select>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-ink">{{ locale === 'ar' ? 'المادة الدراسية' : 'Subject' }}</label>
                    <select
                        v-model="assignForm.subject_id"
                        required
                        class="w-full rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                    >
                        <AddOption kind="subject" @added="assignForm.subject_id = $event" />
                        <option value="">{{ locale === 'ar' ? 'اختر المادة...' : 'Select subject...' }}</option>
                        <option v-for="sub in subjects" :key="sub.id" :value="sub.id">{{ nameOf(sub) }}</option>
                    </select>
                </div>

                <div>
                    <AppButton type="submit" variant="primary" class="w-full" :loading="assignForm.processing">
                        {{ locale === 'ar' ? 'ربط المادة بالمنهج' : 'Assign Subject' }}
                    </AppButton>
                </div>
            </form>
        </AppCard>

        <!-- Curricula Hierarchy: Units -> Lessons -> Objectives -->
        <div class="space-y-4">
            <AppCard
                v-for="cur in curricula"
                :key="cur.id"
                :title="`${nameOf(cur.subject)} — ${nameOf(cur.stage)} / ${nameOf(cur.grade)}`"
            >
                <template #header>
                    <div class="flex flex-wrap items-center gap-2">
                        <AppBadge variant="primary">{{ nameOf(cur.academic_year) }}</AppBadge>
                        <AppBadge variant="accent">{{ nameOf(cur.semester) }}</AppBadge>
                        <AppBadge v-if="cur.track" variant="neutral">{{ nameOf(cur.track) }}</AppBadge>
                        <AppButton
                            size="sm"
                            variant="secondary"
                            @click="expandedCurriculum = expandedCurriculum === cur.id ? null : cur.id"
                        >
                            {{ expandedCurriculum === cur.id
                                ? (locale === 'ar' ? 'إخفاء التفاصيل' : 'Collapse')
                                : (locale === 'ar' ? 'إدارة الوحدات والدروس' : 'Manage Units & Lessons') }}
                        </AppButton>
                    </div>
                </template>

                <div v-if="expandedCurriculum === cur.id" class="space-y-4">
                    <!-- Add Unit -->
                    <div class="flex flex-col sm:flex-row gap-2">
                        <input
                            v-model="unitInputs[cur.id]"
                            type="text"
                            :placeholder="locale === 'ar' ? 'أضف وحدة دراسية جديدة (مثال: البرمجة مع بايثون)...' : 'Add new unit...'"
                            class="flex-1 rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                            @keyup.enter="addUnit(cur.id)"
                        />
                        <AppButton size="sm" variant="primary" @click="addUnit(cur.id)">
                            {{ locale === 'ar' ? 'إضافة وحدة' : 'Add Unit' }}
                        </AppButton>
                    </div>

                    <!-- Units List -->
                    <div v-if="cur.units?.length" class="space-y-3">
                        <div
                            v-for="unit in cur.units"
                            :key="unit.id"
                            class="rounded-[5px] border border-border bg-surface-subtle p-3.5 space-y-3"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <h4 class="font-semibold text-ink">
                                    {{ locale === 'ar' ? 'الوحدة:' : 'Unit:' }} {{ nameOf(unit, 'title_ar', 'title_en') }}
                                </h4>
                                <AppBadge variant="primary">
                                    {{ unit.lessons?.length || 0 }} {{ locale === 'ar' ? 'دروس' : 'lessons' }}
                                </AppBadge>
                            </div>

                            <!-- Add Lesson -->
                            <div class="flex flex-col sm:flex-row gap-2">
                                <input
                                    v-model="lessonInputs[unit.id]"
                                    type="text"
                                    :placeholder="locale === 'ar' ? 'أضف درساً داخل هذه الوحدة (مثال: المتغيرات والإدخال)...' : 'Add lesson to unit...'"
                                    class="flex-1 rounded-[5px] border border-border bg-surface px-3 py-1.5 text-[16px] text-ink focus:outline-none focus:border-primary"
                                    @keyup.enter="addLesson(unit.id)"
                                />
                                <AppButton size="sm" variant="accent" @click="addLesson(unit.id)">
                                    {{ locale === 'ar' ? 'إضافة درس' : 'Add Lesson' }}
                                </AppButton>
                            </div>

                            <!-- Lessons & Objectives -->
                            <div v-if="unit.lessons?.length" class="space-y-2 ps-3 border-s border-border">
                                <div
                                    v-for="lesson in unit.lessons"
                                    :key="lesson.id"
                                    class="rounded-[5px] border border-border bg-surface p-3 space-y-2"
                                >
                                    <div class="font-medium text-sm text-ink">
                                        {{ nameOf(lesson, 'title_ar', 'title_en') }}
                                    </div>

                                    <!-- Objectives List -->
                                    <ul v-if="lesson.objectives?.length" class="list-disc list-inside text-xs text-ink-secondary space-y-1">
                                        <li v-for="obj in lesson.objectives" :key="obj.id">
                                            {{ nameOf(obj, 'objective_ar', 'objective_en') }}
                                        </li>
                                    </ul>

                                    <!-- Add Objective -->
                                    <div class="flex flex-col sm:flex-row gap-2 pt-1">
                                        <input
                                            v-model="objectiveInputs[lesson.id]"
                                            type="text"
                                            :placeholder="locale === 'ar' ? 'مثال: أن يميّز الطالب بين أنواع المتغيرات' : 'e.g. Tell variable types apart'"
                                            class="flex-1 rounded-[5px] border border-border bg-surface-subtle px-3 py-1 text-[16px] text-ink focus:outline-none focus:border-primary"
                                            @keyup.enter="addObjective(lesson.id)"
                                        />
                                        <AppButton size="sm" variant="secondary" @click="addObjective(lesson.id)">
                                            {{ locale === 'ar' ? 'إضافة هدف' : 'Add Objective' }}
                                        </AppButton>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <p v-else class="text-sm text-ink-muted">
                        {{ locale === 'ar' ? 'لا توجد وحدات مضافة لهذا المنهج بعد.' : 'No units added to this curriculum yet.' }}
                    </p>
                </div>
                <p v-else class="text-xs text-ink-muted">
                    {{ cur.units?.length || 0 }} {{ locale === 'ar' ? 'وحدات دراسية مسجلة' : 'units registered' }}
                </p>
            </AppCard>
        </div>
    </AppLayout>
</template>
