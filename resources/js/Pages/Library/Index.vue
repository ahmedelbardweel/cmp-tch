<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';

const props = defineProps({
    years: Array,
    selectedYear: Object,
    semesters: Array,
    selectedSemester: Object,
    stages: Array,
    selectedStage: Object,
    grades: Array,
    tracks: Array,
    selectedGrade: Object,
    selectedTrack: Object,
    curricula: Array,
    selectedCurriculum: Object,
    contentItems: Array,
    contentTypes: Array,
    bookmarkedIds: Array,
    hasActiveSubscription: Boolean,
    accessSummary: { type: Object, default: () => ({}) },
    search: String,
});

const { locale } = useLocale();
const searchInput = ref(props.search || '');
const activeTab = ref('content'); // 'content' | 'distribution'
const selectedUnitId = ref('');
const selectedLessonId = ref('');
const selectedContentTypeId = ref('');

const selectedUnit = computed(() =>
    (props.selectedCurriculum?.units || []).find((u) => String(u.id) === String(selectedUnitId.value)) || null,
);

const selectedLesson = computed(() =>
    (selectedUnit.value?.lessons || []).find((l) => String(l.id) === String(selectedLessonId.value)) || null,
);

const selectedContentType = computed(() =>
    (props.contentTypes || []).find((ct) => String(ct.id) === String(selectedContentTypeId.value)) || null,
);

const countForUnit = (unitId) =>
    (props.contentItems || []).filter((i) => String(i.curriculum_unit_id) === String(unitId)).length;

const countForLesson = (lessonId) =>
    (props.contentItems || []).filter((i) => String(i.curriculum_lesson_id) === String(lessonId)).length;

const lessonItems = computed(() => {
    let list = props.contentItems || [];
    if (selectedUnitId.value && selectedUnitId.value !== 'all') {
        list = list.filter((i) => String(i.curriculum_unit_id) === String(selectedUnitId.value));
    }
    if (selectedLessonId.value && selectedLessonId.value !== 'all') {
        list = list.filter((i) => String(i.curriculum_lesson_id) === String(selectedLessonId.value));
    }
    return list;
});

const countForType = (typeId) =>
    lessonItems.value.filter((i) => String(i.content_type_id) === String(typeId)).length;

const filteredContentItems = computed(() => {
    if (!selectedContentTypeId.value || selectedContentTypeId.value === 'all') {
        return lessonItems.value;
    }
    return lessonItems.value.filter((i) => String(i.content_type_id) === String(selectedContentTypeId.value));
});

const pickUnit = (unitId) => {
    selectedUnitId.value = unitId;
    selectedLessonId.value = '';
    selectedContentTypeId.value = '';
};

const pickLesson = (lessonId) => {
    selectedLessonId.value = lessonId;
    selectedContentTypeId.value = '';
};

const pickContentType = (typeId) => {
    selectedContentTypeId.value = typeId;
};

const resetToSubject = () => {
    selectedUnitId.value = '';
    selectedLessonId.value = '';
    selectedContentTypeId.value = '';
};

const nameOf = (obj, arKey = 'name_ar', enKey = 'name_en') =>
    obj ? (locale.value === 'ar' ? obj[arKey] : (obj[enKey] || obj[arKey])) : '';

const goTo = (params = {}) => {
    router.get('/library', params, { preserveScroll: true });
};

const submitSearch = () => {
    const q = searchInput.value.trim();
    if (!q) {
        goTo({});
        return;
    }
    goTo({ search: q });
};

const clearSearch = () => {
    searchInput.value = '';
    goTo({});
};

const selectYear = (yearId) => goTo({ year_id: yearId });

const selectSemester = (semesterId) =>
    goTo({ year_id: props.selectedYear.id, semester_id: semesterId });

const selectStage = (stageId) =>
    goTo({
        year_id: props.selectedYear.id,
        semester_id: props.selectedSemester.id,
        stage_id: stageId,
    });

const selectGrade = (gradeId) => {
    const params = {
        year_id: props.selectedYear.id,
        semester_id: props.selectedSemester.id,
        stage_id: props.selectedStage.id,
        grade_id: gradeId,
    };
    if (props.selectedTrack) params.track_id = props.selectedTrack.id;
    goTo(params);
};

const selectTrack = (trackId) => {
    const params = {
        year_id: props.selectedYear.id,
        semester_id: props.selectedSemester.id,
        stage_id: props.selectedStage.id,
    };
    if (props.selectedGrade) params.grade_id = props.selectedGrade.id;
    if (trackId) params.track_id = trackId;
    goTo(params);
};

const selectCurriculum = (curriculumId) => {
    activeTab.value = 'content';
    selectedUnitId.value = '';
    selectedLessonId.value = '';
    selectedContentTypeId.value = '';
    goTo({ curriculum_id: curriculumId });
};

const isBookmarked = (id) => (props.bookmarkedIds || []).includes(id);

const toggleBookmark = (id) => {
    router.post(`/library/content/${id}/bookmark`, {}, { preserveScroll: true });
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'المكتبة التعليمية' : 'Educational Library'" />

    <AppLayout :title="locale === 'ar' ? 'المكتبة التعليمية' : 'Educational Library'">
        <template #actions>
            <Link href="/library/bookmarks">
                <AppButton variant="secondary" size="sm">
                    {{ locale === 'ar' ? 'محفوظاتي' : 'Bookmarks' }}
                </AppButton>
            </Link>
        </template>

        <!-- Search + Breadcrumb Bar -->
        <AppCard>
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                <!-- Breadcrumb -->
                <nav class="flex flex-wrap items-center gap-1.5 text-sm">
                    <button
                        type="button"
                        @click="goTo({})"
                        :class="[
                            'px-2.5 py-1 rounded-[5px] transition cursor-pointer',
                            !selectedYear && !search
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

                <!-- Quick Search -->
                <form @submit.prevent="submitSearch" class="flex flex-col min-[380px]:flex-row items-stretch min-[380px]:items-center gap-2 w-full md:w-96 min-w-0">
                    <input
                        v-model="searchInput"
                        type="text"
                        :placeholder="locale === 'ar' ? 'ابحث في المكتبة...' : 'Search library...'"
                        class="flex-1 min-w-0 min-h-[42px] sm:h-10 rounded-[5px] border border-border bg-surface px-3.5 text-[16px] text-ink focus:outline-none focus:border-primary"
                    />
                    <div class="flex items-center gap-2 shrink-0">
                        <AppButton type="submit" variant="primary" class="flex-1 min-[380px]:flex-initial min-h-[42px] sm:h-10 px-4">
                            {{ locale === 'ar' ? 'بحث' : 'Search' }}
                        </AppButton>
                        <AppButton v-if="search" type="button" variant="secondary" class="min-h-[42px] sm:h-10 px-3" @click="clearSearch">
                            ×
                        </AppButton>
                    </div>
                </form>
            </div>
        </AppCard>

        <!-- Subscription / Quota Status Banner -->
        <div
            v-if="!hasActiveSubscription"
            class="rounded-[5px] border border-accent/30 bg-accent-soft px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
        >
            <p class="text-sm text-ink">
                {{ locale === 'ar'
                    ? 'يمكنك تصفح كافة المناهج والاطلاع على تفاصيل المحتوى بحرية، ويتطلب تحميل المرفقات اشتراكاً نشطاً.'
                    : 'You can browse all curricula and view content details freely. Downloading attachments requires an active subscription.' }}
            </p>
            <Link href="/subscriptions" class="shrink-0">
                <AppButton variant="accent" size="sm">
                    {{ locale === 'ar' ? 'عرض الباقات والاشتراك' : 'View Plans' }}
                </AppButton>
            </Link>
        </div>
        <div
            v-else-if="accessSummary && !accessSummary.is_staff && (accessSummary.daily_limit || accessSummary.monthly_limit)"
            class="rounded-[5px] border border-border bg-surface px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs text-ink-secondary"
        >
            <div class="flex flex-wrap items-center gap-2">
                <AppBadge variant="success">{{ locale === 'ar' ? accessSummary.plan_name_ar : accessSummary.plan_name_en }}</AppBadge>
                <span v-if="accessSummary.daily_limit">
                    {{ locale === 'ar'
                        ? `التحميل اليومي المتبقي: ${accessSummary.daily_remaining} / ${accessSummary.daily_limit}`
                        : `Daily downloads left: ${accessSummary.daily_remaining} / ${accessSummary.daily_limit}` }}
                </span>
                <span v-if="accessSummary.monthly_limit">
                    {{ locale === 'ar'
                        ? `التحميل الشهري المتبقي: ${accessSummary.monthly_remaining} / ${accessSummary.monthly_limit}`
                        : `Monthly downloads left: ${accessSummary.monthly_remaining} / ${accessSummary.monthly_limit}` }}
                </span>
            </div>
            <Link href="/subscriptions" class="text-primary hover:underline">
                {{ locale === 'ar' ? 'ترقية الباقة' : 'Upgrade Plan' }}
            </Link>
        </div>

        <!-- SEARCH RESULTS VIEW -->
        <template v-if="search">
            <AppCard :title="locale === 'ar' ? `نتائج البحث عن: «${search}»` : `Search results for: ${search}`">
                <div v-if="contentItems.length" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div
                        v-for="item in contentItems"
                        :key="item.id"
                        class="rounded-[5px] border border-border bg-surface-subtle p-4 flex flex-col justify-between gap-3"
                    >
                        <div class="space-y-1.5">
                            <div class="flex items-start justify-between gap-2">
                                <Link :href="`/library/content/${item.id}`" class="font-semibold text-ink hover:text-primary transition">
                                    {{ item.title }}
                                </Link>
                                <AppBadge variant="primary" class="shrink-0">{{ nameOf(item.content_type) }}</AppBadge>
                            </div>
                            <p class="text-xs text-ink-muted">
                                {{ nameOf(item.stage) }} · {{ nameOf(item.grade) }} · {{ nameOf(item.subject) }}
                            </p>
                            <p v-if="item.description" class="text-sm text-ink-secondary line-clamp-2">
                                {{ item.description }}
                            </p>
                        </div>

                        <div class="flex items-center justify-between gap-2 pt-2 border-t border-border-subtle">
                            <div class="flex flex-wrap gap-1">
                                <AppBadge v-for="att in item.attachments" :key="att.id" variant="accent">
                                    {{ att.extension?.toUpperCase() }}
                                </AppBadge>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <AppButton size="sm" :variant="isBookmarked(item.id) ? 'accent' : 'secondary'" @click="toggleBookmark(item.id)">
                                    {{ isBookmarked(item.id) ? (locale === 'ar' ? 'محفوظ' : 'Saved') : (locale === 'ar' ? 'حفظ' : 'Save') }}
                                </AppButton>
                                <Link :href="`/library/content/${item.id}`">
                                    <AppButton size="sm" variant="primary">
                                        {{ locale === 'ar' ? 'عرض وتحميل' : 'View' }}
                                    </AppButton>
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
                <p v-else class="text-sm text-ink-muted py-6 text-center">
                    {{ locale === 'ar' ? 'لا توجد نتائج مطابقة لبحثك.' : 'No matching content found.' }}
                </p>
            </AppCard>
        </template>

        <!-- STEP 1: ACADEMIC YEAR CARDS -->
        <template v-else-if="!selectedYear">
            <h2 class="text-base font-bold text-primary-dark">
                {{ locale === 'ar' ? 'اختر العام الدراسي' : 'Select Academic Year' }}
            </h2>
            <div v-if="years.length" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                <button
                    v-for="year in years"
                    :key="year.id"
                    type="button"
                    @click="selectYear(year.id)"
                    class="group text-start rounded-[5px] border border-border bg-surface p-6 hover:border-primary hover:bg-surface-subtle transition cursor-pointer flex flex-col justify-between gap-4"
                >
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-lg font-bold text-primary-dark group-hover:text-primary transition">
                                {{ nameOf(year) }}
                            </span>
                            <span class="text-ink-muted group-hover:text-primary transition">
                                {{ locale === 'ar' ? '←' : '→' }}
                            </span>
                        </div>
                        <p class="text-xs text-ink-muted">
                            {{ year.semesters_count || 0 }} {{ locale === 'ar' ? 'فصول دراسية' : 'semesters' }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <AppBadge v-if="year.is_current" variant="success">
                            {{ locale === 'ar' ? 'العام الحالي' : 'Current Year' }}
                        </AppBadge>
                        <AppBadge variant="primary">
                            {{ year.published_items_count || 0 }} {{ locale === 'ar' ? 'محتوى منشور' : 'items' }}
                        </AppBadge>
                    </div>
                </button>
            </div>
            <AppCard v-else>
                <p class="text-sm text-ink-muted py-6 text-center">
                    {{ locale === 'ar' ? 'لا توجد أعوام دراسية مضافة بعد.' : 'No academic years available yet.' }}
                </p>
            </AppCard>
        </template>

        <!-- STEP 2: SEMESTER CARDS -->
        <template v-else-if="!selectedSemester">
            <h2 class="text-base font-bold text-primary-dark">
                {{ locale === 'ar' ? 'اختر الفصل الدراسي' : 'Select Semester' }}
            </h2>
            <div v-if="semesters.length" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                <button
                    v-for="sem in semesters"
                    :key="sem.id"
                    type="button"
                    @click="selectSemester(sem.id)"
                    class="group text-start rounded-[5px] border border-border bg-surface p-6 hover:border-primary hover:bg-surface-subtle transition cursor-pointer flex flex-col justify-between gap-4"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-lg font-bold text-primary-dark group-hover:text-primary transition">
                            {{ nameOf(sem) }}
                        </span>
                        <span class="text-ink-muted group-hover:text-primary transition">
                            {{ locale === 'ar' ? '←' : '→' }}
                        </span>
                    </div>

                    <div class="flex items-center gap-2">
                        <AppBadge variant="primary">
                            {{ sem.published_items_count || 0 }} {{ locale === 'ar' ? 'محتوى منشور' : 'items' }}
                        </AppBadge>
                    </div>
                </button>
            </div>
            <AppCard v-else>
                <p class="text-sm text-ink-muted py-6 text-center">
                    {{ locale === 'ar' ? 'لا توجد فصول دراسية لهذا العام بعد.' : 'No semesters added for this year yet.' }}
                </p>
            </AppCard>
        </template>

        <!-- STEP 3: STAGE CARDS -->
        <template v-else-if="!selectedStage">
            <h2 class="text-base font-bold text-primary-dark">
                {{ locale === 'ar' ? 'اختر المرحلة التعليمية' : 'Select Educational Stage' }}
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <button
                    v-for="stage in stages"
                    :key="stage.id"
                    type="button"
                    @click="selectStage(stage.id)"
                    class="group text-start rounded-[5px] border border-border bg-surface p-6 hover:border-primary hover:bg-surface-subtle transition cursor-pointer flex flex-col justify-between gap-4"
                >
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-lg font-bold text-primary-dark group-hover:text-primary transition">
                                {{ nameOf(stage) }}
                            </span>
                            <span class="text-ink-muted group-hover:text-primary transition">
                                {{ locale === 'ar' ? '←' : '→' }}
                            </span>
                        </div>
                        <p class="text-xs text-ink-muted">
                            {{ stage.grades_count || 0 }} {{ locale === 'ar' ? 'صفوف دراسية' : 'grades' }}
                        </p>
                    </div>

                    <div class="flex items-center gap-2">
                        <AppBadge variant="primary">
                            {{ stage.published_items_count || 0 }} {{ locale === 'ar' ? 'محتوى منشور' : 'items' }}
                        </AppBadge>
                        <AppBadge v-if="stage.has_tracks" variant="accent">
                            {{ locale === 'ar' ? 'يدعم المسارات' : 'Tracks' }}
                        </AppBadge>
                    </div>
                </button>
            </div>
        </template>

        <!-- STEP 4: GRADE CARDS (+ TRACKS IF SECONDARY) -->
        <template v-else-if="!selectedGrade">
            <!-- Secondary Tracks Pills (if applicable) -->
            <AppCard v-if="tracks.length" :title="locale === 'ar' ? 'اختر المسار (اختياري)' : 'Select Track (Optional)'">
                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        @click="selectTrack(null)"
                        :class="[
                            'px-3.5 py-1.5 rounded-[5px] border text-sm transition cursor-pointer',
                            !selectedTrack
                                ? 'bg-primary text-white border-primary font-medium'
                                : 'bg-surface border-border text-ink-secondary hover:bg-surface-subtle',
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
                            selectedTrack && selectedTrack.id === track.id
                                ? 'bg-primary text-white border-primary font-medium'
                                : 'bg-surface border-border text-ink-secondary hover:bg-surface-subtle',
                        ]"
                    >
                        {{ nameOf(track) }}
                    </button>
                </div>
            </AppCard>

            <!-- Grade Cards -->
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
                    <div class="space-y-1">
                        <div class="font-bold text-ink group-hover:text-primary transition">
                            {{ nameOf(grade) }}
                        </div>
                        <div class="text-xs text-ink-muted">
                            {{ grade.published_items_count || 0 }} {{ locale === 'ar' ? 'محتوى متاح' : 'available items' }}
                        </div>
                    </div>
                    <span class="text-ink-muted group-hover:text-primary transition">
                        {{ locale === 'ar' ? '←' : '→' }}
                    </span>
                </button>
            </div>
        </template>

        <!-- STEP 5: SUBJECT CARDS -->
        <template v-else-if="!selectedCurriculum">
            <h2 class="text-base font-bold text-primary-dark">
                {{ locale === 'ar' ? 'اختر المادة الدراسية' : 'Select Subject' }}
            </h2>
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
                            <div class="font-bold text-base text-primary-dark group-hover:text-primary transition">
                                {{ nameOf(cur.subject) }}
                            </div>
                            <div v-if="cur.track" class="text-xs text-ink-muted mt-0.5">
                                {{ nameOf(cur.track) }}
                            </div>
                        </div>
                        <AppBadge v-if="cur.subject?.code" variant="neutral">{{ cur.subject.code }}</AppBadge>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <AppBadge variant="primary">
                            {{ cur.published_items_count || 0 }} {{ locale === 'ar' ? 'محتوى' : 'items' }}
                        </AppBadge>
                        <AppBadge variant="neutral">
                            {{ cur.units_count || 0 }} {{ locale === 'ar' ? 'وحدات' : 'units' }}
                        </AppBadge>
                        <AppBadge v-if="cur.weekly_distributions_count" variant="accent">
                            {{ locale === 'ar' ? 'توزيع أسبوعي' : 'Weekly plan' }}
                        </AppBadge>
                    </div>
                </button>
            </div>
            <AppCard v-else>
                <p class="text-sm text-ink-muted py-6 text-center">
                    {{ locale === 'ar' ? 'لا توجد مواد مضافة لهذا الصف والفصل الدراسي بعد.' : 'No subjects assigned for this grade and semester yet.' }}
                </p>
            </AppCard>
        </template>

        <!-- STEP 6: SUBJECT WORKSPACE (CONTENT + WEEKLY DISTRIBUTION) -->
        <template v-else>
            <!-- Workspace Tabs -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="activeTab = 'content'"
                        :class="[
                            'px-4 py-2 rounded-[5px] border text-sm font-medium transition cursor-pointer',
                            activeTab === 'content'
                                ? 'bg-primary text-white border-primary'
                                : 'bg-surface border-border text-ink-secondary hover:bg-surface-subtle',
                        ]"
                    >
                        {{ locale === 'ar' ? 'المحتوى والدروس' : 'Content & Lessons' }}
                        ({{ contentItems.length }})
                    </button>
                    <button
                        type="button"
                        @click="activeTab = 'distribution'"
                        :class="[
                            'px-4 py-2 rounded-[5px] border text-sm font-medium transition cursor-pointer',
                            activeTab === 'distribution'
                                ? 'bg-primary text-white border-primary'
                                : 'bg-surface border-border text-ink-secondary hover:bg-surface-subtle',
                        ]"
                    >
                        {{ locale === 'ar' ? 'التوزيع الأسبوعي' : 'Weekly Plan' }}
                        ({{ selectedCurriculum.weekly_distributions?.length || 0 }})
                    </button>
                </div>

                <AppBadge variant="accent">
                    {{ nameOf(selectedCurriculum.semester) }}
                </AppBadge>
            </div>

            <!-- TAB 1: CONTENT & LESSONS (CARD DRILL-DOWN) -->
            <template v-if="activeTab === 'content'">
                <!-- LEVEL A: UNIT CARDS -->
                <template v-if="selectedCurriculum.units?.length && !selectedUnitId">
                    <h2 class="text-base font-bold text-primary-dark">
                        {{ locale === 'ar' ? 'اختر الوحدة الدراسية' : 'Select Unit' }}
                    </h2>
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
                                    <span class="font-bold text-base text-primary-dark group-hover:text-primary transition">
                                        {{ nameOf(unit, 'title_ar', 'title_en') }}
                                    </span>
                                    <span class="text-ink-muted group-hover:text-primary transition">
                                        {{ locale === 'ar' ? '←' : '→' }}
                                    </span>
                                </div>
                                <p class="text-xs text-ink-muted">
                                    {{ unit.lessons?.length || 0 }} {{ locale === 'ar' ? 'دروس' : 'lessons' }}
                                </p>
                            </div>
                            <div>
                                <AppBadge variant="primary">
                                    {{ countForUnit(unit.id) }} {{ locale === 'ar' ? 'محتوى منشور' : 'items' }}
                                </AppBadge>
                            </div>
                        </button>

                        <!-- All Subject Content Shortcut Card -->
                        <button
                            type="button"
                            @click="pickUnit('all'); pickLesson('all')"
                            class="group text-start rounded-[5px] border border-dashed border-border bg-surface-subtle p-5 hover:border-primary transition cursor-pointer flex flex-col justify-between gap-4"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-base text-ink group-hover:text-primary transition">
                                    {{ locale === 'ar' ? 'جميع محتويات المادة' : 'All Subject Content' }}
                                </span>
                                <span class="text-ink-muted group-hover:text-primary transition">
                                    {{ locale === 'ar' ? '←' : '→' }}
                                </span>
                            </div>
                            <div>
                                <AppBadge variant="accent">
                                    {{ contentItems.length }} {{ locale === 'ar' ? 'محتوى' : 'items' }}
                                </AppBadge>
                            </div>
                        </button>
                    </div>
                </template>

                <!-- LEVEL B: LESSON CARDS -->
                <template v-else-if="selectedUnit?.lessons?.length && !selectedLessonId">
                    <h2 class="text-base font-bold text-primary-dark">
                        {{ locale === 'ar' ? 'اختر الدرس' : 'Select Lesson' }}
                    </h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <button
                            v-for="lesson in selectedUnit.lessons"
                            :key="lesson.id"
                            type="button"
                            @click="pickLesson(lesson.id)"
                            class="group text-start rounded-[5px] border border-border bg-surface p-5 hover:border-primary hover:bg-surface-subtle transition cursor-pointer flex flex-col justify-between gap-4"
                        >
                            <div class="space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-base text-primary-dark group-hover:text-primary transition">
                                        {{ nameOf(lesson, 'title_ar', 'title_en') }}
                                    </span>
                                    <span class="text-ink-muted group-hover:text-primary transition">
                                        {{ locale === 'ar' ? '←' : '→' }}
                                    </span>
                                </div>
                                <p v-if="lesson.objectives?.length" class="text-xs text-ink-muted">
                                    {{ lesson.objectives.length }} {{ locale === 'ar' ? 'أهداف تعليمية' : 'objectives' }}
                                </p>
                            </div>
                            <div>
                                <AppBadge variant="primary">
                                    {{ countForLesson(lesson.id) }} {{ locale === 'ar' ? 'محتوى منشور' : 'items' }}
                                </AppBadge>
                            </div>
                        </button>

                        <!-- All Unit Content Shortcut Card -->
                        <button
                            type="button"
                            @click="pickLesson('all')"
                            class="group text-start rounded-[5px] border border-dashed border-border bg-surface-subtle p-5 hover:border-primary transition cursor-pointer flex flex-col justify-between gap-4"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-base text-ink group-hover:text-primary transition">
                                    {{ locale === 'ar' ? 'جميع محتويات الوحدة' : 'All Unit Content' }}
                                </span>
                                <span class="text-ink-muted group-hover:text-primary transition">
                                    {{ locale === 'ar' ? '←' : '→' }}
                                </span>
                            </div>
                            <div>
                                <AppBadge variant="accent">
                                    {{ countForUnit(selectedUnit.id) }} {{ locale === 'ar' ? 'محتوى' : 'items' }}
                                </AppBadge>
                            </div>
                        </button>
                    </div>
                </template>

                <!-- LEVEL C: CONTENT TYPE CARDS -->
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
                                <div class="font-bold text-base text-primary-dark group-hover:text-primary transition">
                                    {{ nameOf(ct) }}
                                </div>
                                <div class="text-xs text-ink-muted">
                                    {{ countForType(ct.id) }} {{ locale === 'ar' ? 'محتوى متاح' : 'available' }}
                                </div>
                            </div>
                            <span class="text-ink-muted group-hover:text-primary transition">
                                {{ locale === 'ar' ? '←' : '→' }}
                            </span>
                        </button>

                        <button
                            type="button"
                            @click="pickContentType('all')"
                            class="group text-start rounded-[5px] border border-dashed border-border bg-surface-subtle p-5 hover:border-primary transition cursor-pointer flex items-center justify-between gap-3"
                        >
                            <div class="space-y-1">
                                <div class="font-bold text-base text-ink group-hover:text-primary transition">
                                    {{ locale === 'ar' ? 'عرض جميع الأنواع' : 'View All Types' }}
                                </div>
                                <div class="text-xs text-ink-muted">
                                    {{ lessonItems.length }} {{ locale === 'ar' ? 'محتوى' : 'items' }}
                                </div>
                            </div>
                            <span class="text-ink-muted group-hover:text-primary transition">
                                {{ locale === 'ar' ? '←' : '→' }}
                            </span>
                        </button>
                    </div>
                </template>

                <!-- LEVEL D: FINAL CONTENT CARDS -->
                <template v-else>
                    <h2 class="text-base font-bold text-primary-dark">
                        {{ locale === 'ar' ? 'المحتوى التعليمي المتاح' : 'Available Content' }}
                    </h2>
                    <div v-if="filteredContentItems.length" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div
                            v-for="item in filteredContentItems"
                            :key="item.id"
                            class="rounded-[5px] border border-border bg-surface p-4 flex flex-col justify-between gap-3"
                        >
                            <div class="space-y-1.5">
                                <div class="flex items-start justify-between gap-2">
                                    <Link :href="`/library/content/${item.id}`" class="font-semibold text-ink hover:text-primary transition">
                                        {{ item.title }}
                                    </Link>
                                    <AppBadge variant="primary" class="shrink-0">{{ nameOf(item.content_type) }}</AppBadge>
                                </div>
                                <p v-if="item.unit || item.lesson" class="text-xs text-ink-muted">
                                    <span v-if="item.unit">{{ nameOf(item.unit, 'title_ar', 'title_en') }}</span>
                                    <span v-if="item.unit && item.lesson"> · </span>
                                    <span v-if="item.lesson">{{ nameOf(item.lesson, 'title_ar', 'title_en') }}</span>
                                </p>
                                <p v-if="item.description" class="text-sm text-ink-secondary line-clamp-2">
                                    {{ item.description }}
                                </p>
                            </div>

                            <div class="flex items-center justify-between gap-2 pt-2.5 border-t border-border-subtle">
                                <div class="flex flex-wrap gap-1">
                                    <AppBadge v-for="att in item.attachments" :key="att.id" variant="accent">
                                        {{ att.extension?.toUpperCase() }}
                                    </AppBadge>
                                    <span v-if="!item.attachments?.length" class="text-xs text-ink-muted">
                                        {{ locale === 'ar' ? 'بدون مرفقات' : 'No files' }}
                                    </span>
                                </div>

                                <div class="flex items-center gap-1.5">
                                    <AppButton size="sm" :variant="isBookmarked(item.id) ? 'accent' : 'secondary'" @click="toggleBookmark(item.id)">
                                        {{ isBookmarked(item.id) ? (locale === 'ar' ? 'محفوظ' : 'Saved') : (locale === 'ar' ? 'حفظ' : 'Save') }}
                                    </AppButton>
                                    <Link :href="`/library/content/${item.id}`">
                                        <AppButton size="sm" variant="primary">
                                            {{ locale === 'ar' ? 'عرض وتحميل' : 'View & Download' }}
                                        </AppButton>
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </div>
                    <AppCard v-else>
                        <div class="py-6 text-center space-y-3">
                            <p class="text-sm text-ink-muted">
                                {{ locale === 'ar' ? 'لا يوجد محتوى منشور لهذا النوع حالياً.' : 'No published content for this type yet.' }}
                            </p>
                            <AppButton size="sm" variant="secondary" @click="selectedContentTypeId = ''">
                                {{ locale === 'ar' ? 'العودة لأنواع المحتوى' : 'Back to Content Types' }}
                            </AppButton>
                        </div>
                    </AppCard>
                </template>
            </template>

            <!-- TAB 2: WEEKLY DISTRIBUTION -->
            <template v-else>
                <AppCard :title="locale === 'ar' ? 'خطة التوزيع الأسبوعي للمنهج' : 'Weekly Curriculum Plan'">
                    <div v-if="selectedCurriculum.weekly_distributions?.length" class="space-y-2.5">
                        <div
                            v-for="week in selectedCurriculum.weekly_distributions"
                            :key="week.id"
                            class="rounded-[5px] border border-border bg-surface-subtle p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2"
                        >
                            <div class="flex items-center gap-3">
                                <AppBadge variant="primary">
                                    {{ locale === 'ar' ? `أسبوع ${week.week_number}` : `Week ${week.week_number}` }}
                                </AppBadge>
                                <div>
                                    <div class="font-semibold text-sm text-ink">{{ week.title_ar }}</div>
                                    <div v-if="week.lesson" class="text-xs text-ink-secondary">
                                        {{ locale === 'ar' ? 'الدرس:' : 'Lesson:' }} {{ nameOf(week.lesson, 'title_ar', 'title_en') }}
                                    </div>
                                </div>
                            </div>
                            <p v-if="week.notes" class="text-xs text-ink-muted">{{ week.notes }}</p>
                        </div>
                    </div>
                    <p v-else class="text-sm text-ink-muted py-6 text-center">
                        {{ locale === 'ar' ? 'لم يتم إضافة توزيع أسبوعي لهذه المادة بعد.' : 'No weekly plan added for this subject yet.' }}
                    </p>
                </AppCard>
            </template>
        </template>
    </AppLayout>
</template>
