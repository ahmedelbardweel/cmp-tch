<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import AppPagination from '../../Components/UI/AppPagination.vue';

const props = defineProps({
    view: { type: String, default: 'cards' },
    pendingCount: { type: Number, default: 0 },
    items: Object,
    stages: Array,
    contentTypes: Array,
    filters: Object,
    years: Array,
    selectedYear: Object,
    semesters: Array,
    selectedSemester: Object,
    cardStages: Array,
    selectedStage: Object,
    grades: Array,
    tracks: Array,
    selectedGrade: Object,
    selectedTrack: Object,
    curricula: Array,
    selectedCurriculum: Object,
    cardItems: Array,
    allSubjects: Array,
});

const page = usePage();
const { locale } = useLocale();
const perms = computed(() => page.props.auth?.user?.permissions || []);
const can = (p) => perms.value.includes(p);

const nameOf = (obj, arKey = 'name_ar', enKey = 'name_en') =>
    obj ? (locale.value === 'ar' ? obj[arKey] : (obj[enKey] || obj[arKey])) : '—';

// Mode & Navigation helpers
const searchInput = ref(props.filters?.search || '');
const subjectTab = ref('content'); // 'content' | 'distribution'
const selectedUnitId = ref('');
const selectedLessonId = ref('');
const selectedContentTypeId = ref('');

// Inline Add Panels (toggled right inside each card step)
const showAddYear = ref(false);
const cloneSourceYearId = ref(null);
const showAddSemester = ref(false);
const showAssignSubject = ref(false);
const showAddUnit = ref(false);
const showAddLesson = ref(false);
const showAddWeek = ref(false);

const yearForm = useForm({ name_ar: '', name_en: '', is_current: false });
const cloneForm = useForm({ name_ar: '', name_en: '' });
const semesterForm = useForm({ academic_year_id: '', name_ar: '', name_en: '', sort_order: 1 });
const assignSubjectForm = useForm({
    academic_year_id: '',
    educational_stage_id: '',
    grade_id: '',
    academic_track_id: '',
    semester_id: '',
    subject_id: '',
});
const unitForm = useForm({ curriculum_id: '', title_ar: '', title_en: '' });
const lessonForm = useForm({ curriculum_unit_id: '', title_ar: '', title_en: '' });
const weekForm = useForm({
    curriculum_id: '',
    week_number: 1,
    title_ar: '',
    curriculum_lesson_id: '',
    notes: '',
});

const submitYear = () => {
    yearForm.post('/curriculum/years', {
        preserveScroll: true,
        onSuccess: () => {
            yearForm.reset();
            showAddYear.value = false;
        },
    });
};

const submitCloneYear = () => {
    if (!cloneSourceYearId.value) return;
    cloneForm.post(`/curriculum/years/${cloneSourceYearId.value}/clone`, {
        preserveScroll: true,
        onSuccess: () => {
            cloneForm.reset();
            cloneSourceYearId.value = null;
        },
    });
};

const submitSemester = () => {
    semesterForm.academic_year_id = props.selectedYear?.id || '';
    semesterForm.post('/curriculum/semesters', {
        preserveScroll: true,
        onSuccess: () => {
            semesterForm.reset('name_ar', 'name_en');
            showAddSemester.value = false;
        },
    });
};

const submitAssignSubject = () => {
    assignSubjectForm.academic_year_id = props.selectedYear?.id || '';
    assignSubjectForm.semester_id = props.selectedSemester?.id || '';
    assignSubjectForm.educational_stage_id = props.selectedStage?.id || '';
    assignSubjectForm.grade_id = props.selectedGrade?.id || '';
    assignSubjectForm.academic_track_id = props.selectedTrack?.id || '';
    assignSubjectForm.post('/curriculum/assign', {
        preserveScroll: true,
        onSuccess: () => {
            assignSubjectForm.subject_id = '';
            showAssignSubject.value = false;
        },
    });
};

const submitUnit = () => {
    unitForm.curriculum_id = props.selectedCurriculum?.id || '';
    unitForm.post('/curriculum/units', {
        preserveScroll: true,
        onSuccess: () => {
            unitForm.reset('title_ar', 'title_en');
            showAddUnit.value = false;
        },
    });
};

const submitLesson = () => {
    lessonForm.curriculum_unit_id = selectedUnit.value?.id || '';
    lessonForm.post('/curriculum/lessons', {
        preserveScroll: true,
        onSuccess: () => {
            lessonForm.reset('title_ar', 'title_en');
            showAddLesson.value = false;
        },
    });
};

const submitWeek = () => {
    weekForm.curriculum_id = props.selectedCurriculum?.id || '';
    weekForm.post('/curriculum/distribution', {
        preserveScroll: true,
        onSuccess: () => {
            weekForm.week_number = Number(weekForm.week_number) + 1;
            weekForm.title_ar = '';
            weekForm.curriculum_lesson_id = '';
            weekForm.notes = '';
            showAddWeek.value = false;
        },
    });
};

const deleteWeek = (id) => {
    if (confirm(locale.value === 'ar' ? 'حذف هذا الأسبوع؟' : 'Delete this week?')) {
        router.delete(`/curriculum/distribution/${id}`, { preserveScroll: true });
    }
};

const allCurriculumLessons = computed(() => {
    const list = [];
    for (const u of props.selectedCurriculum?.units || []) {
        for (const l of u.lessons || []) {
            list.push({ id: l.id, label: `${nameOf(u, 'title_ar', 'title_en')} — ${nameOf(l, 'title_ar', 'title_en')}` });
        }
    }
    return list;
});

const goToCards = (params = {}) => {
    router.get('/content', { view: 'cards', ...params }, { preserveScroll: true });
};

const switchView = (mode) => {
    router.get('/content', { view: mode }, { preserveScroll: true });
};

const submitCardSearch = () => {
    const q = searchInput.value.trim();
    if (!q) {
        goToCards({});
        return;
    }
    goToCards({ search: q });
};

const clearCardSearch = () => {
    searchInput.value = '';
    goToCards({});
};

const selectYear = (yearId) => goToCards({ year_id: yearId });
const selectSemester = (semesterId) => goToCards({ year_id: props.selectedYear.id, semester_id: semesterId });
const selectStage = (stageId) => goToCards({ year_id: props.selectedYear.id, semester_id: props.selectedSemester.id, stage_id: stageId });

const selectGrade = (gradeId) => {
    const p = { year_id: props.selectedYear.id, semester_id: props.selectedSemester.id, stage_id: props.selectedStage.id, grade_id: gradeId };
    if (props.selectedTrack) p.track_id = props.selectedTrack.id;
    goToCards(p);
};

const selectTrack = (trackId) => {
    const p = { year_id: props.selectedYear.id, semester_id: props.selectedSemester.id, stage_id: props.selectedStage.id };
    if (props.selectedGrade) p.grade_id = props.selectedGrade.id;
    if (trackId) p.track_id = trackId;
    goToCards(p);
};

const selectCurriculum = (curriculumId) => {
    subjectTab.value = 'content';
    selectedUnitId.value = '';
    selectedLessonId.value = '';
    selectedContentTypeId.value = '';
    goToCards({ curriculum_id: curriculumId });
};

const selectedUnit = computed(() =>
    (props.selectedCurriculum?.units || []).find((u) => String(u.id) === String(selectedUnitId.value)) || null,
);

const selectedLesson = computed(() =>
    (selectedUnit.value?.lessons || []).find((l) => String(l.id) === String(selectedLessonId.value)) || null,
);

const selectedContentType = computed(() =>
    (props.contentTypes || []).find((ct) => String(ct.id) === String(selectedContentTypeId.value)) || null,
);

const countForUnit = (unitId) => (props.cardItems || []).filter((i) => String(i.curriculum_unit_id) === String(unitId)).length;
const pendingForUnit = (unitId) =>
    (props.cardItems || []).filter((i) => String(i.curriculum_unit_id) === String(unitId) && ['draft', 'in_review'].includes(i.status)).length;

const countForLesson = (lessonId) => (props.cardItems || []).filter((i) => String(i.curriculum_lesson_id) === String(lessonId)).length;
const pendingForLesson = (lessonId) =>
    (props.cardItems || []).filter((i) => String(i.curriculum_lesson_id) === String(lessonId) && ['draft', 'in_review'].includes(i.status)).length;

const lessonItems = computed(() => {
    let list = props.cardItems || [];
    if (selectedUnitId.value && selectedUnitId.value !== 'all') {
        list = list.filter((i) => String(i.curriculum_unit_id) === String(selectedUnitId.value));
    }
    if (selectedLessonId.value && selectedLessonId.value !== 'all') {
        list = list.filter((i) => String(i.curriculum_lesson_id) === String(selectedLessonId.value));
    }
    return list;
});

const countForType = (typeId) => lessonItems.value.filter((i) => String(i.content_type_id) === String(typeId)).length;

const filteredCardItems = computed(() => {
    if (!selectedContentTypeId.value || selectedContentTypeId.value === 'all') {
        return lessonItems.value;
    }
    return lessonItems.value.filter((i) => String(i.content_type_id) === String(selectedContentTypeId.value));
});

const pickUnit = (id) => {
    selectedUnitId.value = id;
    selectedLessonId.value = '';
    selectedContentTypeId.value = '';
};

const pickLesson = (id) => {
    selectedLessonId.value = id;
    selectedContentTypeId.value = '';
};

const pickContentType = (id) => {
    selectedContentTypeId.value = id;
};

const resetToSubject = () => {
    selectedUnitId.value = '';
    selectedLessonId.value = '';
    selectedContentTypeId.value = '';
};

// Smart "+ Add Content Here" link carrying current card path
const createHereUrl = computed(() => {
    const p = new URLSearchParams();
    if (props.selectedYear?.id) p.set('academic_year_id', props.selectedYear.id);
    if (props.selectedSemester?.id) p.set('semester_id', props.selectedSemester.id);
    if (props.selectedStage?.id) p.set('educational_stage_id', props.selectedStage.id);
    if (props.selectedGrade?.id) p.set('grade_id', props.selectedGrade.id);
    if (props.selectedTrack?.id) p.set('academic_track_id', props.selectedTrack.id);
    if (props.selectedCurriculum?.subject?.id) p.set('subject_id', props.selectedCurriculum.subject.id);
    if (selectedUnit.value?.id) p.set('curriculum_unit_id', selectedUnit.value.id);
    if (selectedLesson.value?.id) p.set('curriculum_lesson_id', selectedLesson.value.id);
    if (selectedContentType.value?.id) p.set('content_type_id', selectedContentType.value.id);
    const qs = p.toString();
    return qs ? `/content/create?${qs}` : '/content/create';
});

// Queue / Table view filters
const filterForm = reactive({
    view: 'queue',
    search: props.filters?.search || '',
    status: props.filters?.status || '',
    stage_id: props.filters?.stage_id || '',
    content_type_id: props.filters?.content_type_id || '',
});

const applyQueueFilters = () => {
    router.get('/content', filterForm, { preserveState: true, replace: true });
};

const changeStatus = (id, status) => {
    router.patch(`/content/${id}/status`, { status }, { preserveScroll: true });
};

const destroy = (id) => {
    if (confirm(locale.value === 'ar' ? 'هل تريد حذف هذا المحتوى؟' : 'Delete this content item?')) {
        router.delete(`/content/${id}`, { preserveScroll: true });
    }
};

const statusBadge = (status) => {
    const map = {
        draft: { variant: 'neutral', ar: 'مسودة', en: 'Draft' },
        in_review: { variant: 'warning', ar: 'قيد المراجعة', en: 'In Review' },
        published: { variant: 'success', ar: 'منشور', en: 'Published' },
        archived: { variant: 'danger', ar: 'مؤرشف', en: 'Archived' },
    };
    const item = map[status] || map.draft;
    return { variant: item.variant, label: locale.value === 'ar' ? item.ar : item.en };
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'إدارة المناهج والمحتوى' : 'Curricula & Content Management'" />

    <AppLayout :title="locale === 'ar' ? 'إدارة المناهج والمحتوى' : 'Curricula & Content Management'">
        <!-- ==================== CARDS MODE ==================== -->
        <template v-if="view === 'cards'">
            <!-- Breadcrumb + Search Bar -->
            <AppCard>
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <nav class="flex flex-wrap items-center gap-1.5 text-sm">
                        <button
                            type="button"
                            @click="goToCards({})"
                            :class="[
                                'px-2.5 py-1 rounded-[5px] transition cursor-pointer',
                                !selectedYear && !filters?.search
                                    ? 'bg-primary-soft text-primary-dark font-semibold'
                                    : 'text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                            ]"
                        >
                            {{ locale === 'ar' ? 'الأعوام الدراسية' : 'Academic Years' }}
                        </button>

                        <template v-if="selectedYear">
                            <span class="text-ink-muted">/</span>
                            <button
                                type="button"
                                @click="selectYear(selectedYear.id)"
                                :class="[
                                    'px-2.5 py-1 rounded-[5px] transition cursor-pointer',
                                    selectedYear && !selectedSemester
                                        ? 'bg-primary-soft text-primary-dark font-semibold'
                                        : 'text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                                ]"
                            >
                                {{ nameOf(selectedYear) }}
                            </button>
                        </template>

                        <template v-if="selectedSemester">
                            <span class="text-ink-muted">/</span>
                            <button
                                type="button"
                                @click="selectSemester(selectedSemester.id)"
                                :class="[
                                    'px-2.5 py-1 rounded-[5px] transition cursor-pointer',
                                    selectedSemester && !selectedStage
                                        ? 'bg-primary-soft text-primary-dark font-semibold'
                                        : 'text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                                ]"
                            >
                                {{ nameOf(selectedSemester) }}
                            </button>
                        </template>

                        <template v-if="selectedStage">
                            <span class="text-ink-muted">/</span>
                            <button
                                type="button"
                                @click="selectStage(selectedStage.id)"
                                :class="[
                                    'px-2.5 py-1 rounded-[5px] transition cursor-pointer',
                                    selectedStage && !selectedGrade
                                        ? 'bg-primary-soft text-primary-dark font-semibold'
                                        : 'text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                                ]"
                            >
                                {{ nameOf(selectedStage) }}
                            </button>
                        </template>

                        <template v-if="selectedGrade">
                            <span class="text-ink-muted">/</span>
                            <button
                                type="button"
                                @click="selectGrade(selectedGrade.id)"
                                :class="[
                                    'px-2.5 py-1 rounded-[5px] transition cursor-pointer',
                                    selectedGrade && !selectedCurriculum
                                        ? 'bg-primary-soft text-primary-dark font-semibold'
                                        : 'text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                                ]"
                            >
                                {{ nameOf(selectedGrade) }}
                            </button>
                        </template>

                        <template v-if="selectedCurriculum">
                            <span class="text-ink-muted">/</span>
                            <button
                                type="button"
                                @click="resetToSubject"
                                :class="[
                                    'px-2.5 py-1 rounded-[5px] transition cursor-pointer',
                                    !selectedUnitId
                                        ? 'bg-primary-soft text-primary-dark font-semibold'
                                        : 'text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                                ]"
                            >
                                {{ nameOf(selectedCurriculum.subject) }}
                            </button>
                        </template>

                        <template v-if="selectedUnit">
                            <span class="text-ink-muted">/</span>
                            <button
                                type="button"
                                @click="pickUnit(selectedUnit.id)"
                                :class="[
                                    'px-2.5 py-1 rounded-[5px] transition cursor-pointer',
                                    selectedUnit && !selectedLessonId
                                        ? 'bg-primary-soft text-primary-dark font-semibold'
                                        : 'text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                                ]"
                            >
                                {{ nameOf(selectedUnit, 'title_ar', 'title_en') }}
                            </button>
                        </template>

                        <template v-if="selectedLesson">
                            <span class="text-ink-muted">/</span>
                            <button
                                type="button"
                                @click="pickLesson(selectedLesson.id)"
                                :class="[
                                    'px-2.5 py-1 rounded-[5px] transition cursor-pointer',
                                    selectedLesson && !selectedContentTypeId
                                        ? 'bg-primary-soft text-primary-dark font-semibold'
                                        : 'text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                                ]"
                            >
                                {{ nameOf(selectedLesson, 'title_ar', 'title_en') }}
                            </button>
                        </template>

                        <template v-if="selectedContentType">
                            <span class="text-ink-muted">/</span>
                            <span class="px-2.5 py-1 rounded-[5px] bg-primary-soft text-primary-dark font-semibold">
                                {{ nameOf(selectedContentType) }}
                            </span>
                        </template>
                    </nav>

                    <form @submit.prevent="submitCardSearch" class="flex flex-col min-[380px]:flex-row items-stretch min-[380px]:items-center gap-2 w-full md:w-96 min-w-0">
                        <input
                            v-model="searchInput"
                            type="text"
                            :placeholder="locale === 'ar' ? 'ابحث في المحتوى...' : 'Search content...'"
                            class="flex-1 min-w-0 min-h-[42px] sm:h-10 rounded-[5px] border border-border bg-surface px-3.5 text-[16px] text-ink focus:outline-none focus:border-primary"
                        />
                        <div class="flex items-center gap-2 shrink-0">
                            <AppButton type="submit" variant="primary" class="flex-1 min-[380px]:flex-initial min-h-[42px] sm:h-10 px-4">
                                {{ locale === 'ar' ? 'بحث' : 'Search' }}
                            </AppButton>
                            <AppButton v-if="filters?.search" type="button" variant="secondary" class="min-h-[42px] sm:h-10 px-3" @click="clearCardSearch">
                                ×
                            </AppButton>
                        </div>
                    </form>
                </div>
            </AppCard>

            <!-- SEARCH RESULTS -->
            <template v-if="filters?.search">
                <h2 class="text-base font-bold text-primary-dark">
                    {{ locale === 'ar' ? `نتائج البحث عن: «${filters.search}»` : `Search results for: ${filters.search}` }}
                </h2>
                <div v-if="cardItems.length" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div
                        v-for="item in cardItems"
                        :key="item.id"
                        class="rounded-[5px] border border-border bg-surface p-4 flex flex-col justify-between gap-3"
                    >
                        <div class="space-y-1.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="font-semibold text-ink">{{ item.title }}</div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <AppBadge variant="primary">{{ nameOf(item.content_type) }}</AppBadge>
                                    <AppBadge :variant="statusBadge(item.status).variant">{{ statusBadge(item.status).label }}</AppBadge>
                                </div>
                            </div>
                            <p class="text-xs text-ink-muted">{{ nameOf(item.stage) }} · {{ nameOf(item.grade) }} · {{ nameOf(item.subject) }}</p>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-2.5 border-t border-border-subtle">
                            <span class="text-xs text-ink-muted">{{ item.attachments_count || 0 }} {{ locale === 'ar' ? 'مرفق' : 'files' }}</span>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <Link v-if="can('content.update')" :href="`/content/${item.id}/edit`">
                                    <AppButton size="sm" variant="secondary">{{ locale === 'ar' ? 'تعديل' : 'Edit' }}</AppButton>
                                </Link>
                                <AppButton v-if="can('content.review') && item.status !== 'published'" size="sm" variant="primary" @click="changeStatus(item.id, 'published')">
                                    {{ locale === 'ar' ? 'نشر' : 'Publish' }}
                                </AppButton>
                                <AppButton v-if="can('content.delete')" size="sm" variant="danger" @click="destroy(item.id)">
                                    {{ locale === 'ar' ? 'حذف' : 'Delete' }}
                                </AppButton>
                            </div>
                        </div>
                    </div>
                </div>
                <AppCard v-else>
                    <p class="text-sm text-ink-muted py-6 text-center">{{ locale === 'ar' ? 'لا توجد نتائج مطابقة.' : 'No matching content.' }}</p>
                </AppCard>
            </template>

            <!-- STEP 1: ACADEMIC YEARS (+ INLINE ADD & CLONE) -->
            <template v-else-if="!selectedYear">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                    <h2 class="text-base font-bold text-primary-dark">
                        {{ locale === 'ar' ? 'اختر العام الدراسي' : 'Select Academic Year' }}
                    </h2>
                    <AppButton v-if="can('curriculum.manage')" size="sm" variant="primary" class="w-full sm:w-auto" @click="showAddYear = !showAddYear">
                        {{ showAddYear ? (locale === 'ar' ? 'إغلاق' : 'Close') : (locale === 'ar' ? '+ إضافة عام دراسي' : '+ Add Academic Year') }}
                    </AppButton>
                </div>

                <!-- Inline Add Year -->
                <AppCard v-if="showAddYear" :title="locale === 'ar' ? 'إضافة عام دراسي جديد' : 'Add Academic Year'">
                    <form @submit.prevent="submitYear" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                        <AppInput v-model="yearForm.name_ar" :label="locale === 'ar' ? 'العام الدراسي (عربي)' : 'Year (AR)'" placeholder="1449–1450 هـ" required />
                        <AppInput v-model="yearForm.name_en" :label="locale === 'ar' ? 'العام (إنجليزي)' : 'Year (EN)'" placeholder="2027–2028" />
                        <label class="flex items-center gap-2 text-sm text-ink pb-2.5 cursor-pointer">
                            <input type="checkbox" v-model="yearForm.is_current" class="rounded-[5px] border-border" />
                            <span>{{ locale === 'ar' ? 'تعيين كعام حالي' : 'Set current' }}</span>
                        </label>
                        <AppButton type="submit" variant="primary" :loading="yearForm.processing">
                            {{ locale === 'ar' ? 'حفظ العام' : 'Save Year' }}
                        </AppButton>
                    </form>
                </AppCard>

                <!-- Inline Clone Year -->
                <AppCard v-if="cloneSourceYearId" :title="locale === 'ar' ? 'نسخ إعدادات العام الدراسي لعام جديد' : 'Clone Academic Year'">
                    <p class="text-xs text-ink-secondary mb-3">
                        {{ locale === 'ar' ? 'سيتم نسخ جميع الفصول والمناهج والوحدات والدروس والتوزيع الأسبوعي تلقائياً.' : 'Copies all semesters, curricula, units, lessons, and weekly plans.' }}
                    </p>
                    <form @submit.prevent="submitCloneYear" class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
                        <AppInput v-model="cloneForm.name_ar" :label="locale === 'ar' ? 'اسم العام الجديد (عربي)' : 'New Year (AR)'" placeholder="1449–1450 هـ" required />
                        <AppInput v-model="cloneForm.name_en" :label="locale === 'ar' ? 'الاسم (إنجليزي)' : 'New Year (EN)'" placeholder="2027–2028" />
                        <div class="flex items-center gap-2">
                            <AppButton type="submit" variant="accent" :loading="cloneForm.processing">{{ locale === 'ar' ? 'تنفيذ النسخ' : 'Clone' }}</AppButton>
                            <AppButton type="button" variant="secondary" @click="cloneSourceYearId = null">{{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}</AppButton>
                        </div>
                    </form>
                </AppCard>

                <div v-if="years.length" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5 sm:gap-4">
                    <div
                        v-for="year in years"
                        :key="year.id"
                        class="rounded-[5px] border border-border bg-surface p-4 sm:p-5 hover:border-primary transition flex flex-col justify-between gap-3.5"
                    >
                        <button type="button" @click="selectYear(year.id)" class="w-full text-start space-y-1.5 cursor-pointer group min-h-[44px]">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-base sm:text-lg font-bold text-primary-dark group-hover:text-primary transition">{{ nameOf(year) }}</span>
                                <span class="text-ink-secondary group-hover:text-primary transition text-base shrink-0">{{ locale === 'ar' ? '←' : '→' }}</span>
                            </div>
                            <p class="text-xs sm:text-sm text-ink-secondary">{{ year.semesters_count || 0 }} {{ locale === 'ar' ? 'فصول دراسية' : 'semesters' }}</p>
                        </button>
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-border-subtle">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <AppBadge v-if="year.is_current" variant="success">{{ locale === 'ar' ? 'الحالي' : 'Current' }}</AppBadge>
                                <AppBadge variant="primary">{{ year.items_count || 0 }} {{ locale === 'ar' ? 'محتوى' : 'items' }}</AppBadge>
                                <AppBadge v-if="year.pending_count" variant="warning">{{ year.pending_count }}</AppBadge>
                            </div>
                            <button
                                v-if="can('curriculum.manage')"
                                type="button"
                                @click="cloneSourceYearId = year.id"
                                class="min-h-[36px] px-2.5 py-1 rounded-[5px] border border-border-subtle text-xs font-medium text-accent hover:bg-accent-soft transition cursor-pointer"
                            >
                                {{ locale === 'ar' ? 'نسخ لعام جديد' : 'Clone' }}
                            </button>
                        </div>
                    </div>
                </div>
            </template>

            <!-- STEP 2: SEMESTERS (+ INLINE ADD) -->
            <template v-else-if="!selectedSemester">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                    <h2 class="text-base font-bold text-primary-dark">
                        {{ locale === 'ar' ? 'اختر الفصل الدراسي' : 'Select Semester' }}
                    </h2>
                    <AppButton v-if="can('curriculum.manage')" size="sm" variant="primary" class="w-full sm:w-auto" @click="showAddSemester = !showAddSemester">
                        {{ showAddSemester ? (locale === 'ar' ? 'إغلاق' : 'Close') : (locale === 'ar' ? '+ إضافة فصل دراسي' : '+ Add Semester') }}
                    </AppButton>
                </div>

                <AppCard v-if="showAddSemester" :title="locale === 'ar' ? 'إضافة فصل دراسي جديد' : 'Add Semester'">
                    <form @submit.prevent="submitSemester" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                        <AppInput v-model="semesterForm.name_ar" :label="locale === 'ar' ? 'اسم الفصل (عربي)' : 'Semester (AR)'" placeholder="الفصل الدراسي الأول" required />
                        <AppInput v-model="semesterForm.name_en" :label="locale === 'ar' ? 'الاسم (إنجليزي)' : 'Semester (EN)'" placeholder="Term 1" />
                        <AppInput v-model="semesterForm.sort_order" type="number" :label="locale === 'ar' ? 'الترتيب' : 'Order'" />
                        <AppButton type="submit" variant="primary" :loading="semesterForm.processing">{{ locale === 'ar' ? 'حفظ الفصل' : 'Save' }}</AppButton>
                    </form>
                </AppCard>

                <div v-if="semesters.length" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                    <button
                        v-for="sem in semesters"
                        :key="sem.id"
                        type="button"
                        @click="selectSemester(sem.id)"
                        class="group text-start rounded-[5px] border border-border bg-surface p-6 hover:border-primary hover:bg-surface-subtle transition cursor-pointer flex flex-col justify-between gap-4"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-lg font-bold text-primary-dark group-hover:text-primary transition">{{ nameOf(sem) }}</span>
                            <span class="text-ink-muted group-hover:text-primary transition">{{ locale === 'ar' ? '←' : '→' }}</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <AppBadge variant="primary">{{ sem.items_count || 0 }} {{ locale === 'ar' ? 'محتوى' : 'items' }}</AppBadge>
                            <AppBadge v-if="sem.pending_count" variant="warning">{{ sem.pending_count }} {{ locale === 'ar' ? 'بانتظار النشر' : 'pending' }}</AppBadge>
                        </div>
                    </button>
                </div>
            </template>

            <!-- STEP 3: STAGES -->
            <template v-else-if="!selectedStage">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-base font-bold text-primary-dark">
                        {{ locale === 'ar' ? 'اختر المرحلة التعليمية' : 'Select Educational Stage' }}
                    </h2>
                    <Link v-if="can('edu_settings.manage')" href="/edu/setup" class="text-xs text-primary hover:underline">
                        {{ locale === 'ar' ? 'تعديل المراحل من الإعدادات الأساسية' : 'Manage stages in setup' }}
                    </Link>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <button
                        v-for="stage in cardStages"
                        :key="stage.id"
                        type="button"
                        @click="selectStage(stage.id)"
                        class="group text-start rounded-[5px] border border-border bg-surface p-6 hover:border-primary hover:bg-surface-subtle transition cursor-pointer flex flex-col justify-between gap-4"
                    >
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-lg font-bold text-primary-dark group-hover:text-primary transition">{{ nameOf(stage) }}</span>
                                <span class="text-ink-muted group-hover:text-primary transition">{{ locale === 'ar' ? '←' : '→' }}</span>
                            </div>
                            <p class="text-xs text-ink-muted">{{ stage.grades_count || 0 }} {{ locale === 'ar' ? 'صفوف دراسية' : 'grades' }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <AppBadge variant="primary">{{ stage.items_count || 0 }} {{ locale === 'ar' ? 'محتوى' : 'items' }}</AppBadge>
                            <AppBadge v-if="stage.pending_count" variant="warning">{{ stage.pending_count }} {{ locale === 'ar' ? 'بانتظار النشر' : 'pending' }}</AppBadge>
                        </div>
                    </button>
                </div>
            </template>

            <!-- STEP 4: GRADES (+ TRACKS) -->
            <template v-else-if="!selectedGrade">
                <AppCard v-if="tracks.length" :title="locale === 'ar' ? 'اختر المسار (اختياري)' : 'Select Track (Optional)'">
                    <div class="flex flex-wrap gap-2">
                        <button
                            type="button"
                            @click="selectTrack(null)"
                            :class="[
                                'px-3.5 py-1.5 rounded-[5px] border text-sm transition cursor-pointer',
                                !selectedTrack ? 'bg-primary text-white border-primary font-medium' : 'bg-surface border-border text-ink-secondary hover:bg-surface-subtle',
                            ]"
                        >
                            {{ locale === 'ar' ? 'جميع المسارات' : 'All Tracks' }}
                        </button>
                        <button
                            v-for="track in tracks"
                            :key="track.id"
                            type="button"
                            @click="selectTrack(track.id)"
                            :class="[
                                'px-3.5 py-1.5 rounded-[5px] border text-sm transition cursor-pointer',
                                selectedTrack && selectedTrack.id === track.id ? 'bg-primary text-white border-primary font-medium' : 'bg-surface border-border text-ink-secondary hover:bg-surface-subtle',
                            ]"
                        >
                            {{ nameOf(track) }}
                        </button>
                    </div>
                </AppCard>

                <h2 class="text-base font-bold text-primary-dark">
                    {{ locale === 'ar' ? 'اختر الصف الدراسي' : 'Select Grade' }}
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                    <button
                        v-for="grade in grades"
                        :key="grade.id"
                        type="button"
                        @click="selectGrade(grade.id)"
                        class="group text-start rounded-[5px] border border-border bg-surface p-5 hover:border-primary hover:bg-surface-subtle transition cursor-pointer flex items-center justify-between gap-3"
                    >
                        <div class="space-y-1.5">
                            <div class="font-bold text-ink group-hover:text-primary transition">{{ nameOf(grade) }}</div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <AppBadge variant="primary">{{ grade.items_count || 0 }} {{ locale === 'ar' ? 'محتوى' : 'items' }}</AppBadge>
                                <AppBadge v-if="grade.pending_count" variant="warning">{{ grade.pending_count }} {{ locale === 'ar' ? 'بانتظار النشر' : 'pending' }}</AppBadge>
                            </div>
                        </div>
                        <span class="text-ink-muted group-hover:text-primary transition">{{ locale === 'ar' ? '←' : '→' }}</span>
                    </button>
                </div>
            </template>

            <!-- STEP 5: SUBJECTS (+ INLINE ASSIGN SUBJECT HERE) -->
            <template v-else-if="!selectedCurriculum">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-base font-bold text-primary-dark">
                        {{ locale === 'ar' ? 'اختر المادة الدراسية' : 'Select Subject' }}
                    </h2>
                    <AppButton v-if="can('curriculum.manage')" size="sm" variant="primary" @click="showAssignSubject = !showAssignSubject">
                        {{ showAssignSubject ? (locale === 'ar' ? 'إغلاق' : 'Close') : (locale === 'ar' ? '+ إضافة مادة لهذا الصف' : '+ Assign Subject Here') }}
                    </AppButton>
                </div>

                <AppCard v-if="showAssignSubject" :title="locale === 'ar' ? 'ربط مادة دراسية بهذا الصف والفصل' : 'Assign Subject'">
                    <form @submit.prevent="submitAssignSubject" class="flex flex-col sm:flex-row gap-3 items-end">
                        <div class="flex-1 w-full space-y-1.5">
                            <label class="block text-sm font-medium text-ink">{{ locale === 'ar' ? 'اختر المادة' : 'Select Subject' }}</label>
                            <select
                                v-model="assignSubjectForm.subject_id"
                                required
                                class="w-full rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                            >
                                <option value="">{{ locale === 'ar' ? 'اختر مادة...' : 'Choose subject...' }}</option>
                                <option v-for="sub in allSubjects" :key="sub.id" :value="sub.id">{{ nameOf(sub) }}</option>
                            </select>
                        </div>
                        <AppButton type="submit" variant="primary" :loading="assignSubjectForm.processing">
                            {{ locale === 'ar' ? 'ربط المادة' : 'Assign' }}
                        </AppButton>
                    </form>
                </AppCard>

                <div v-if="curricula.length" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <button
                        v-for="cur in curricula"
                        :key="cur.id"
                        type="button"
                        @click="selectCurriculum(cur.id)"
                        class="group text-start rounded-[5px] border border-border bg-surface p-5 hover:border-primary hover:bg-surface-subtle transition cursor-pointer flex flex-col justify-between gap-4"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="font-bold text-base text-primary-dark group-hover:text-primary transition">{{ nameOf(cur.subject) }}</div>
                                <div v-if="cur.track" class="text-xs text-ink-muted mt-0.5">{{ nameOf(cur.track) }}</div>
                            </div>
                            <AppBadge v-if="cur.subject?.code" variant="neutral">{{ cur.subject.code }}</AppBadge>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <AppBadge variant="primary">{{ cur.items_count || 0 }} {{ locale === 'ar' ? 'محتوى' : 'items' }}</AppBadge>
                            <AppBadge v-if="cur.pending_count" variant="warning">{{ cur.pending_count }} {{ locale === 'ar' ? 'بانتظار النشر' : 'pending' }}</AppBadge>
                            <AppBadge variant="neutral">{{ cur.units_count || 0 }} {{ locale === 'ar' ? 'وحدات' : 'units' }}</AppBadge>
                        </div>
                    </button>
                </div>
                <AppCard v-else>
                    <p class="text-sm text-ink-muted py-6 text-center">
                        {{ locale === 'ar' ? 'لا توجد مواد مربوطة بهذا الصف بعد. اضغط «+ إضافة مادة لهذا الصف» بالأعلى.' : 'No subjects linked yet. Click "+ Assign Subject Here" above.' }}
                    </p>
                </AppCard>
            </template>

            <!-- STEP 6: SUBJECT WORKSPACE (UNITS/LESSONS/CONTENT + WEEKLY DISTRIBUTION) -->
            <template v-else>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="subjectTab = 'content'"
                            :class="[
                                'px-4 py-2 rounded-[5px] border text-sm font-medium transition cursor-pointer',
                                subjectTab === 'content' ? 'bg-primary text-white border-primary' : 'bg-surface border-border text-ink-secondary hover:bg-surface-subtle',
                            ]"
                        >
                            {{ locale === 'ar' ? 'الوحدات والدروس والمحتوى' : 'Units, Lessons & Content' }}
                        </button>
                        <button
                            type="button"
                            @click="subjectTab = 'distribution'"
                            :class="[
                                'px-4 py-2 rounded-[5px] border text-sm font-medium transition cursor-pointer',
                                subjectTab === 'distribution' ? 'bg-primary text-white border-primary' : 'bg-surface border-border text-ink-secondary hover:bg-surface-subtle',
                            ]"
                        >
                            {{ locale === 'ar' ? 'التوزيع الأسبوعي' : 'Weekly Plan' }}
                            ({{ selectedCurriculum.weekly_distributions?.length || 0 }})
                        </button>
                    </div>
                </div>

                <!-- TAB 1: UNITS -> LESSONS -> CONTENT TYPES -> ITEMS -->
                <template v-if="subjectTab === 'content'">
                    <!-- LEVEL A: UNITS (+ INLINE ADD UNIT) -->
                    <template v-if="!selectedUnitId">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="text-base font-bold text-primary-dark">
                                {{ locale === 'ar' ? 'اختر الوحدة الدراسية' : 'Select Unit' }}
                            </h2>
                            <AppButton v-if="can('curriculum.manage')" size="sm" variant="primary" @click="showAddUnit = !showAddUnit">
                                {{ showAddUnit ? (locale === 'ar' ? 'إغلاق' : 'Close') : (locale === 'ar' ? '+ إضافة وحدة' : '+ Add Unit') }}
                            </AppButton>
                        </div>

                        <AppCard v-if="showAddUnit" :title="locale === 'ar' ? 'إضافة وحدة دراسية جديدة' : 'Add Unit'">
                            <form @submit.prevent="submitUnit" class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
                                <AppInput v-model="unitForm.title_ar" :label="locale === 'ar' ? 'عنوان الوحدة (عربي)' : 'Unit Title (AR)'" placeholder="الكسور" required />
                                <AppInput v-model="unitForm.title_en" :label="locale === 'ar' ? 'العنوان (إنجليزي)' : 'Unit Title (EN)'" placeholder="Fractions" />
                                <AppButton type="submit" variant="primary" :loading="unitForm.processing">{{ locale === 'ar' ? 'حفظ الوحدة' : 'Save Unit' }}</AppButton>
                            </form>
                        </AppCard>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            <button
                                v-for="unit in selectedCurriculum.units"
                                :key="unit.id"
                                type="button"
                                @click="pickUnit(unit.id)"
                                class="group text-start rounded-[5px] border border-border bg-surface p-5 hover:border-primary hover:bg-surface-subtle transition cursor-pointer flex flex-col justify-between gap-4"
                            >
                                <div class="space-y-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-base text-primary-dark group-hover:text-primary transition">{{ nameOf(unit, 'title_ar', 'title_en') }}</span>
                                        <span class="text-ink-muted group-hover:text-primary transition">{{ locale === 'ar' ? '←' : '→' }}</span>
                                    </div>
                                    <p class="text-xs text-ink-muted">{{ unit.lessons?.length || 0 }} {{ locale === 'ar' ? 'دروس' : 'lessons' }}</p>
                                </div>
                                <div class="flex flex-wrap gap-1.5">
                                    <AppBadge variant="primary">{{ countForUnit(unit.id) }} {{ locale === 'ar' ? 'محتوى' : 'items' }}</AppBadge>
                                    <AppBadge v-if="pendingForUnit(unit.id)" variant="warning">{{ pendingForUnit(unit.id) }} {{ locale === 'ar' ? 'بانتظار النشر' : 'pending' }}</AppBadge>
                                </div>
                            </button>

                            <button
                                type="button"
                                @click="pickUnit('all'); pickLesson('all')"
                                class="group text-start rounded-[5px] border border-dashed border-border bg-surface-subtle p-5 hover:border-primary transition cursor-pointer flex flex-col justify-between gap-4"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-base text-ink group-hover:text-primary transition">{{ locale === 'ar' ? 'جميع محتويات المادة' : 'All Subject Content' }}</span>
                                    <span class="text-ink-muted group-hover:text-primary transition">{{ locale === 'ar' ? '←' : '→' }}</span>
                                </div>
                                <div>
                                    <AppBadge variant="accent">{{ cardItems.length }} {{ locale === 'ar' ? 'محتوى' : 'items' }}</AppBadge>
                                </div>
                            </button>
                        </div>
                    </template>

                    <!-- LEVEL B: LESSONS (+ INLINE ADD LESSON) -->
                    <template v-else-if="selectedUnit && !selectedLessonId">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="text-base font-bold text-primary-dark">
                                {{ locale === 'ar' ? 'اختر الدرس' : 'Select Lesson' }}
                            </h2>
                            <AppButton v-if="can('curriculum.manage')" size="sm" variant="primary" @click="showAddLesson = !showAddLesson">
                                {{ showAddLesson ? (locale === 'ar' ? 'إغلاق' : 'Close') : (locale === 'ar' ? '+ إضافة درس' : '+ Add Lesson') }}
                            </AppButton>
                        </div>

                        <AppCard v-if="showAddLesson" :title="locale === 'ar' ? 'إضافة درس جديد داخل الوحدة' : 'Add Lesson'">
                            <form @submit.prevent="submitLesson" class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
                                <AppInput v-model="lessonForm.title_ar" :label="locale === 'ar' ? 'عنوان الدرس (عربي)' : 'Lesson Title (AR)'" placeholder="جمع الكسور" required />
                                <AppInput v-model="lessonForm.title_en" :label="locale === 'ar' ? 'العنوان (إنجليزي)' : 'Lesson Title (EN)'" placeholder="Adding Fractions" />
                                <AppButton type="submit" variant="primary" :loading="lessonForm.processing">{{ locale === 'ar' ? 'حفظ الدرس' : 'Save Lesson' }}</AppButton>
                            </form>
                        </AppCard>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            <button
                                v-for="lesson in selectedUnit.lessons"
                                :key="lesson.id"
                                type="button"
                                @click="pickLesson(lesson.id)"
                                class="group text-start rounded-[5px] border border-border bg-surface p-5 hover:border-primary hover:bg-surface-subtle transition cursor-pointer flex flex-col justify-between gap-4"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-base text-primary-dark group-hover:text-primary transition">{{ nameOf(lesson, 'title_ar', 'title_en') }}</span>
                                    <span class="text-ink-muted group-hover:text-primary transition">{{ locale === 'ar' ? '←' : '→' }}</span>
                                </div>
                                <div class="flex flex-wrap gap-1.5">
                                    <AppBadge variant="primary">{{ countForLesson(lesson.id) }} {{ locale === 'ar' ? 'محتوى' : 'items' }}</AppBadge>
                                    <AppBadge v-if="pendingForLesson(lesson.id)" variant="warning">{{ pendingForLesson(lesson.id) }} {{ locale === 'ar' ? 'بانتظار النشر' : 'pending' }}</AppBadge>
                                </div>
                            </button>

                            <button
                                type="button"
                                @click="pickLesson('all')"
                                class="group text-start rounded-[5px] border border-dashed border-border bg-surface-subtle p-5 hover:border-primary transition cursor-pointer flex flex-col justify-between gap-4"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-base text-ink group-hover:text-primary transition">{{ locale === 'ar' ? 'جميع محتويات الوحدة' : 'All Unit Content' }}</span>
                                    <span class="text-ink-muted group-hover:text-primary transition">{{ locale === 'ar' ? '←' : '→' }}</span>
                                </div>
                                <div>
                                    <AppBadge variant="accent">{{ countForUnit(selectedUnit.id) }} {{ locale === 'ar' ? 'محتوى' : 'items' }}</AppBadge>
                                </div>
                            </button>
                        </div>
                    </template>

                    <!-- LEVEL C: CONTENT TYPES -->
                    <template v-else-if="!selectedContentTypeId">
                        <h2 class="text-base font-bold text-primary-dark">
                            {{ locale === 'ar' ? 'اختر نوع المحتوى' : 'Select Content Type' }}
                        </h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            <button
                                v-for="ct in contentTypes"
                                :key="ct.id"
                                type="button"
                                @click="pickContentType(ct.id)"
                                class="group text-start rounded-[5px] border border-border bg-surface p-5 hover:border-primary hover:bg-surface-subtle transition cursor-pointer flex items-center justify-between gap-3"
                            >
                                <div class="space-y-1">
                                    <div class="font-bold text-base text-primary-dark group-hover:text-primary transition">{{ nameOf(ct) }}</div>
                                    <div class="text-xs text-ink-muted">{{ countForType(ct.id) }} {{ locale === 'ar' ? 'محتوى مسجل' : 'items' }}</div>
                                </div>
                                <span class="text-ink-muted group-hover:text-primary transition">{{ locale === 'ar' ? '←' : '→' }}</span>
                            </button>

                            <button
                                type="button"
                                @click="pickContentType('all')"
                                class="group text-start rounded-[5px] border border-dashed border-border bg-surface-subtle p-5 hover:border-primary transition cursor-pointer flex items-center justify-between gap-3"
                            >
                                <div class="space-y-1">
                                    <div class="font-bold text-base text-ink group-hover:text-primary transition">{{ locale === 'ar' ? 'عرض جميع الأنواع' : 'View All Types' }}</div>
                                    <div class="text-xs text-ink-muted">{{ lessonItems.length }} {{ locale === 'ar' ? 'محتوى' : 'items' }}</div>
                                </div>
                                <span class="text-ink-muted group-hover:text-primary transition">{{ locale === 'ar' ? '←' : '→' }}</span>
                            </button>
                        </div>
                    </template>

                    <!-- LEVEL D: FINAL CONTENT MANAGEMENT CARDS -->
                    <template v-else>
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="text-base font-bold text-primary-dark">
                                {{ locale === 'ar' ? 'المحتوى التعليمي وإجراءات المراجعة' : 'Educational Content & Review Actions' }}
                            </h2>
                            <Link v-if="can('content.create')" :href="createHereUrl">
                                <AppButton size="sm" variant="accent">{{ locale === 'ar' ? '+ إضافة محتوى هنا' : '+ Add Content Here' }}</AppButton>
                            </Link>
                        </div>

                        <div v-if="filteredCardItems.length" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div
                                v-for="item in filteredCardItems"
                                :key="item.id"
                                class="rounded-[5px] border border-border bg-surface p-4 flex flex-col justify-between gap-3"
                            >
                                <div class="space-y-1.5">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="font-semibold text-ink">{{ item.title }}</div>
                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <AppBadge variant="primary">{{ nameOf(item.content_type) }}</AppBadge>
                                            <AppBadge :variant="statusBadge(item.status).variant">{{ statusBadge(item.status).label }}</AppBadge>
                                        </div>
                                    </div>
                                    <p v-if="item.unit || item.lesson" class="text-xs text-ink-muted">
                                        <span v-if="item.unit">{{ nameOf(item.unit, 'title_ar', 'title_en') }}</span>
                                        <span v-if="item.unit && item.lesson"> · </span>
                                        <span v-if="item.lesson">{{ nameOf(item.lesson, 'title_ar', 'title_en') }}</span>
                                    </p>
                                    <p v-if="item.description" class="text-sm text-ink-secondary line-clamp-2">{{ item.description }}</p>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-2 pt-2.5 border-t border-border-subtle">
                                    <span class="text-xs text-ink-muted">
                                        {{ item.attachments_count || 0 }} {{ locale === 'ar' ? 'مرفق' : 'files' }}
                                        <span v-if="item.creator"> · {{ item.creator.name }}</span>
                                    </span>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <Link v-if="can('content.update')" :href="`/content/${item.id}/edit`">
                                            <AppButton size="sm" variant="secondary">{{ locale === 'ar' ? 'تعديل' : 'Edit' }}</AppButton>
                                        </Link>
                                        <AppButton v-if="can('content.review') && item.status !== 'published'" size="sm" variant="primary" @click="changeStatus(item.id, 'published')">
                                            {{ locale === 'ar' ? 'نشر' : 'Publish' }}
                                        </AppButton>
                                        <AppButton v-if="can('content.review') && item.status === 'published'" size="sm" variant="soft" @click="changeStatus(item.id, 'archived')">
                                            {{ locale === 'ar' ? 'أرشفة' : 'Archive' }}
                                        </AppButton>
                                        <AppButton v-if="can('content.delete')" size="sm" variant="danger" @click="destroy(item.id)">
                                            {{ locale === 'ar' ? 'حذف' : 'Delete' }}
                                        </AppButton>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <AppCard v-else>
                            <div class="py-6 text-center space-y-3">
                                <p class="text-sm text-ink-muted">{{ locale === 'ar' ? 'لا يوجد محتوى مسجل هنا بعد.' : 'No content added here yet.' }}</p>
                                <div class="flex items-center justify-center gap-2">
                                    <Link v-if="can('content.create')" :href="createHereUrl">
                                        <AppButton size="sm" variant="accent">{{ locale === 'ar' ? '+ إضافة محتوى هنا' : '+ Add Content Here' }}</AppButton>
                                    </Link>
                                    <AppButton size="sm" variant="secondary" @click="selectedContentTypeId = ''">
                                        {{ locale === 'ar' ? 'العودة لأنواع المحتوى' : 'Back to Types' }}
                                    </AppButton>
                                </div>
                            </div>
                        </AppCard>
                    </template>
                </template>

                <!-- TAB 2: WEEKLY DISTRIBUTION (+ INLINE ADD WEEK) -->
                <template v-else>
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-bold text-primary-dark">
                            {{ locale === 'ar' ? 'التوزيع الأسبوعي للمادة' : 'Weekly Curriculum Plan' }}
                        </h2>
                        <AppButton v-if="can('curriculum.manage')" size="sm" variant="primary" @click="showAddWeek = !showAddWeek">
                            {{ showAddWeek ? (locale === 'ar' ? 'إغلاق' : 'Close') : (locale === 'ar' ? '+ إضافة أسبوع' : '+ Add Week') }}
                        </AppButton>
                    </div>

                    <AppCard v-if="showAddWeek" :title="locale === 'ar' ? 'إضافة أسبوع للخطة' : 'Add Week'">
                        <form @submit.prevent="submitWeek" class="grid grid-cols-1 md:grid-cols-5 gap-3 items-end">
                            <AppInput v-model="weekForm.week_number" type="number" min="1" max="30" :label="locale === 'ar' ? 'رقم الأسبوع' : 'Week #'" required />
                            <AppInput v-model="weekForm.title_ar" :label="locale === 'ar' ? 'العنوان' : 'Title'" placeholder="الأسبوع الأول" required />
                            <div class="space-y-1.5">
                                <label class="block text-sm font-medium text-ink">{{ locale === 'ar' ? 'الدرس (اختياري)' : 'Lesson' }}</label>
                                <select
                                    v-model="weekForm.curriculum_lesson_id"
                                    class="w-full rounded-[5px] border border-border bg-surface px-3 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                                >
                                    <option value="">{{ locale === 'ar' ? '— اختياري —' : '— Optional —' }}</option>
                                    <option v-for="l in allCurriculumLessons" :key="l.id" :value="l.id">{{ l.label }}</option>
                                </select>
                            </div>
                            <AppInput v-model="weekForm.notes" :label="locale === 'ar' ? 'ملاحظات' : 'Notes'" />
                            <AppButton type="submit" variant="primary" :loading="weekForm.processing">{{ locale === 'ar' ? 'حفظ' : 'Save' }}</AppButton>
                        </form>
                    </AppCard>

                    <AppCard>
                        <div v-if="selectedCurriculum.weekly_distributions?.length" class="space-y-2.5">
                            <div
                                v-for="w in selectedCurriculum.weekly_distributions"
                                :key="w.id"
                                class="rounded-[5px] border border-border bg-surface-subtle p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2"
                            >
                                <div class="flex items-center gap-3">
                                    <AppBadge variant="primary">{{ locale === 'ar' ? `أسبوع ${w.week_number}` : `Week ${w.week_number}` }}</AppBadge>
                                    <div>
                                        <div class="font-semibold text-sm text-ink">{{ w.title_ar }}</div>
                                        <div v-if="w.lesson" class="text-xs text-ink-secondary">{{ nameOf(w.lesson, 'title_ar', 'title_en') }}</div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span v-if="w.notes" class="text-xs text-ink-muted">{{ w.notes }}</span>
                                    <AppButton v-if="can('curriculum.manage')" size="sm" variant="danger" @click="deleteWeek(w.id)">
                                        {{ locale === 'ar' ? 'حذف' : 'Delete' }}
                                    </AppButton>
                                </div>
                            </div>
                        </div>
                        <p v-else class="text-sm text-ink-muted py-6 text-center">
                            {{ locale === 'ar' ? 'لا يوجد توزيع أسبوعي لهذه المادة بعد.' : 'No weekly plan added yet.' }}
                        </p>
                    </AppCard>
                </template>
            </template>
        </template>

        <!-- ==================== QUICK REVIEW QUEUE MODE ==================== -->
        <template v-else>
            <AppCard>
                <form @submit.prevent="applyQueueFilters" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                    <input
                        v-model="filterForm.search"
                        type="text"
                        :placeholder="locale === 'ar' ? 'بحث بعنوان المحتوى...' : 'Search content...'"
                        class="w-full rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                    />
                    <select
                        v-model="filterForm.status"
                        class="w-full rounded-[5px] border border-border bg-surface px-3 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                    >
                        <option value="">{{ locale === 'ar' ? 'كل الحالات' : 'All Statuses' }}</option>
                        <option value="draft">{{ locale === 'ar' ? 'مسودة' : 'Draft' }}</option>
                        <option value="in_review">{{ locale === 'ar' ? 'قيد المراجعة' : 'In Review' }}</option>
                        <option value="published">{{ locale === 'ar' ? 'منشور' : 'Published' }}</option>
                        <option value="archived">{{ locale === 'ar' ? 'مؤرشف' : 'Archived' }}</option>
                    </select>
                    <select
                        v-model="filterForm.stage_id"
                        class="w-full rounded-[5px] border border-border bg-surface px-3 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                    >
                        <option value="">{{ locale === 'ar' ? 'كل المراحل' : 'All Stages' }}</option>
                        <option v-for="s in stages" :key="s.id" :value="s.id">{{ nameOf(s) }}</option>
                    </select>
                    <select
                        v-model="filterForm.content_type_id"
                        class="w-full rounded-[5px] border border-border bg-surface px-3 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                    >
                        <option value="">{{ locale === 'ar' ? 'كل أنواع المحتوى' : 'All Types' }}</option>
                        <option v-for="ct in contentTypes" :key="ct.id" :value="ct.id">{{ nameOf(ct) }}</option>
                    </select>
                    <AppButton type="submit" variant="primary">{{ locale === 'ar' ? 'تصفية' : 'Filter' }}</AppButton>
                </form>
            </AppCard>

            <AppCard>
                <div v-if="items?.data?.length" class="overflow-x-auto">
                    <table class="w-full text-sm text-start">
                        <thead>
                            <tr class="border-b border-border text-ink-muted">
                                <th class="py-2.5 px-3 text-start">{{ locale === 'ar' ? 'المحتوى' : 'Content' }}</th>
                                <th class="py-2.5 px-3 text-start">{{ locale === 'ar' ? 'التصنيف التعليمي' : 'Curriculum Path' }}</th>
                                <th class="py-2.5 px-3 text-start">{{ locale === 'ar' ? 'النوع' : 'Type' }}</th>
                                <th class="py-2.5 px-3 text-start">{{ locale === 'ar' ? 'الحالة' : 'Status' }}</th>
                                <th class="py-2.5 px-3 text-end">{{ locale === 'ar' ? 'إجراءات' : 'Actions' }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle">
                            <tr v-for="item in items.data" :key="item.id">
                                <td class="py-3 px-3">
                                    <div class="font-medium text-ink">{{ item.title }}</div>
                                    <div class="text-xs text-ink-muted mt-0.5">
                                        {{ item.attachments_count || 0 }} {{ locale === 'ar' ? 'مرفق' : 'files' }}
                                        <span v-if="item.creator"> · {{ item.creator.name }}</span>
                                    </div>
                                </td>
                                <td class="py-3 px-3 text-xs text-ink-secondary space-y-0.5">
                                    <div>{{ nameOf(item.stage) }} / {{ nameOf(item.grade) }} — {{ nameOf(item.subject) }}</div>
                                    <div class="text-ink-muted">
                                        {{ nameOf(item.academic_year) }} · {{ nameOf(item.semester) }}
                                        <span v-if="item.unit"> · {{ nameOf(item.unit, 'title_ar', 'title_en') }}</span>
                                        <span v-if="item.lesson"> / {{ nameOf(item.lesson, 'title_ar', 'title_en') }}</span>
                                    </div>
                                </td>
                                <td class="py-3 px-3"><AppBadge variant="primary">{{ nameOf(item.content_type) }}</AppBadge></td>
                                <td class="py-3 px-3"><AppBadge :variant="statusBadge(item.status).variant">{{ statusBadge(item.status).label }}</AppBadge></td>
                                <td class="py-3 px-3 text-end">
                                    <div class="inline-flex flex-wrap justify-end gap-1.5">
                                        <Link v-if="can('content.update')" :href="`/content/${item.id}/edit`">
                                            <AppButton size="sm" variant="secondary">{{ locale === 'ar' ? 'تعديل' : 'Edit' }}</AppButton>
                                        </Link>
                                        <AppButton v-if="can('content.review') && item.status !== 'published'" size="sm" variant="primary" @click="changeStatus(item.id, 'published')">
                                            {{ locale === 'ar' ? 'نشر' : 'Publish' }}
                                        </AppButton>
                                        <AppButton v-if="can('content.review') && item.status === 'published'" size="sm" variant="soft" @click="changeStatus(item.id, 'archived')">
                                            {{ locale === 'ar' ? 'أرشفة' : 'Archive' }}
                                        </AppButton>
                                        <AppButton v-if="can('content.delete')" size="sm" variant="danger" @click="destroy(item.id)">
                                            {{ locale === 'ar' ? 'حذف' : 'Delete' }}
                                        </AppButton>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p v-else class="text-sm text-ink-muted py-4 text-center">
                    {{ locale === 'ar' ? 'لا يوجد محتوى تعليمي مطابق حالياً.' : 'No matching educational content found.' }}
                </p>

                <AppPagination v-if="items?.links?.length > 3" :links="items.links" class="mt-4" />
            </AppCard>
        </template>
    </AppLayout>
</template>
