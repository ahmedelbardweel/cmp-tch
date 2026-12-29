<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import { wantsAdd } from '../../utils/quickAdd';
import { placeFiles } from '../../utils/placeFiles';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AddOption from '../../Components/UI/AddOption.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import FilesBadge from '../../Components/Content/FilesBadge.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import AppIcon from '../../Components/UI/AppIcon.vue';
import CardArrow from '../../Components/UI/CardArrow.vue';
import FileTypeCards from '../../Components/Content/FileTypeCards.vue';
import StaffFile from '../../Components/Content/StaffFile.vue';
import InlineTitle from '../../Components/Content/InlineTitle.vue';

const props = defineProps({
    years: Array,
    semesters: Array,
    stages: Array,
    place: Object,
    subjects: Array,
    curriculum: Object,
    files: Array,
    search: String,
    results: Array,
    lessonId: Number,
    justAdded: Boolean,
    allSubjects: Array,
    subjectCards: Array,
    contentTypes: Array,
});

const page = usePage();
const { t, locale, nameOf, titleOf, subjectName, filesCount } = useNames();
const can = (p) => (page.props.auth?.user?.permissions || []).includes(p);
const canPlan = computed(() => can('curriculum.manage'));
const selectClass =
    'w-full min-h-[42px] rounded-[5px] border border-border bg-surface px-3 py-2 text-[16px] text-ink focus:outline-none focus:border-primary';

// Search
const words = ref(props.search || '');
const runSearch = () => router.get('/content', words.value.trim() ? { search: words.value.trim() } : {});

// Units, lessons and their files
// The open type is in the address, so the back button returns to the cards
const usedTypes = computed(() => props.contentTypes.filter((ct) => props.files.some((f) => f.content_type_id === ct.id)));
const openType = computed(() => {
    const slug = new URLSearchParams(page.url.split('?')[1]).get('type');
    return usedTypes.value.find((ct) => ct.slug === slug);
});
const typeUrl = (type) => `/content?curriculum_id=${props.curriculum.id}${type ? `&type=${type.slug}` : ''}`;
const typeFiles = computed(() => props.files.filter((f) => f.content_type_id === openType.value?.id));
const placed = computed(() => placeFiles(props.curriculum, props.files));
const units = computed(() => props.curriculum?.units || []);
const allLessons = computed(() => units.value.flatMap((u) => u.lessons || []));
const savedLesson = computed(() => allLessons.value.find((l) => l.id === props.lessonId) || null);
const filesInUnit = (unit) =>
    (placed.value.byUnit[unit.id]?.length || 0) + (unit.lessons || []).reduce((n, l) => n + (placed.value.byLesson[l.id]?.length || 0), 0);

const openUnits = ref(new Set());
const editing = ref(''); // 'unit-new' | 'unit-5' | 'lesson-new-5' | 'lesson-9'
const tab = ref('types');
// After saving a file the page opens on its lesson, not on the cards
const firstTab = () => (props.files.length && !props.lessonId && !props.justAdded ? 'types' : 'lessons');

const openFirst = () => {
    const withLesson = units.value.find((u) => u.lessons?.some((l) => l.id === props.lessonId));
    openUnits.value = new Set(units.value.length <= 3 ? units.value.map((u) => u.id) : [withLesson?.id || units.value[0]?.id]);
};
const toggleUnit = (id) => {
    const next = new Set(openUnits.value);
    next.has(id) ? next.delete(id) : next.add(id);
    openUnits.value = next;
};
const showLesson = () => {
    if (props.lessonId) nextTick(() => document.getElementById(`lesson-${props.lessonId}`)?.scrollIntoView({ block: 'center' }));
};

watch(() => props.curriculum?.id, () => { editing.value = ''; tab.value = firstTab(); openFirst(); }, { immediate: true });
// A unit that was just added opens by itself
watch(() => units.value.length, (now, before) => {
    if (now > before) openUnits.value = new Set([...openUnits.value, units.value[now - 1].id]);
});
onMounted(showLesson);

const addUrl = (unit = null, lesson = null) => {
    const q = new URLSearchParams({ curriculum_id: props.curriculum.id });
    if (unit) q.set('curriculum_unit_id', unit.id);
    if (lesson) q.set('curriculum_lesson_id', lesson.id);
    return `/content/create?${q}`;
};
// One next step at a time: units and lessons come first, and the weekly plan has its own button
const showAddFile = computed(() => can('content.create') && tab.value !== 'plan' && (!canPlan.value || allLessons.value.length > 0 || props.files.length > 0));
const addButton =
    'inline-flex items-center justify-center min-h-[36px] px-3 py-1.5 text-xs font-medium rounded-[5px] border border-accent bg-accent text-white hover:bg-accent-hover transition-colors shrink-0';

const removeUnit = (unit) => {
    if (confirm(t(`حذف وحدة «${titleOf(unit)}» ودروسها؟`, `Delete unit "${titleOf(unit)}" and its lessons?`))) {
        router.delete(`/curriculum/units/${unit.id}`, { preserveScroll: true });
    }
};
const removeLesson = (lesson) => {
    if (confirm(t(`حذف درس «${titleOf(lesson)}»؟`, `Delete lesson "${titleOf(lesson)}"?`))) {
        router.delete(`/curriculum/lessons/${lesson.id}`, { preserveScroll: true });
    }
};

// Add a subject to a grade
const addingSubject = ref(wantsAdd(page.url));
const subjectForm = useForm({ grade_id: '', subject_id: '', academic_track_id: '' });
const stage = computed(() => props.stages.find((s) => s.grades?.some((g) => g.id === subjectForm.grade_id)));
const addSubject = () => {
    subjectForm
        .transform((data) => ({
            ...data,
            academic_year_id: props.place.year_id,
            semester_id: props.place.semester_id,
            educational_stage_id: stage.value?.id,
        }))
        .post('/curriculum/assign', {
            preserveScroll: true,
            onSuccess: () => { subjectForm.reset(); addingSubject.value = false; },
        });
};

// Subjects under their stage
const cardGroups = computed(() =>
    props.stages
        .map((s) => ({ ...s, rows: props.subjectCards.filter((row) => row.educational_stage_id === s.id) }))
        .filter((s) => s.rows.length),
);
const go = (params) => router.get('/content', params);

// What the page is, in one line, for each thing it shows
const comma = computed(() => t('، ', ', '));
const listUrl = computed(() => `/content?year_id=${props.place.year_id}&semester_id=${props.place.semester_id}`);
const view = computed(() => {
    if (props.search) return { title: t('نتائج البحث', 'Search results'), intro: `«${props.search}»: ${filesCount(props.results.length)}`, back: { href: '/content', label: t('كل المواد', 'All subjects') } };
    if (props.curriculum) {
        const name = `${subjectName(props.curriculum)}${comma.value}${nameOf(props.curriculum.grade)}`;
        if (openType.value) return { title: nameOf(openType.value), intro: `${name} · ${filesCount(typeFiles.value.length)}`, back: { href: typeUrl(), label: t('كل أنواع الملفات', 'All file types') } };
        return { title: name, intro: `${nameOf(props.curriculum.semester)} · ${filesCount(props.files.length)}`, back: { href: listUrl.value, label: t('كل المواد', 'All subjects') } };
    }
    return { title: t('المواد والملفات', 'Subjects & Files'), intro: t('افتح مادة لتضيف دروسها وملفاتها.', 'Open a subject to add its lessons and files.'), back: null };
});
const tabs = computed(() => [
    ...(props.files.length ? [['types', t('أنواع الملفات', 'File types')]] : []),
    ['lessons', t('الدروس', 'Lessons')],
    ['plan', t('توزيع المنهج', 'Weekly plan')],
]);

// Weekly plan
const weeks = computed(() => props.curriculum?.weekly_distributions || []);
const addingWeek = ref(false);
const weekForm = useForm({ week_number: 1, title_ar: '', curriculum_lesson_id: '', notes: '' });
const openWeekForm = () => {
    weekForm.week_number = Math.min(30, Math.max(0, ...weeks.value.map((w) => w.week_number)) + 1);
    addingWeek.value = true;
};
// The lesson name is the usual title of the week
const fillWeekTitle = () => {
    const lesson = allLessons.value.find((l) => String(l.id) === String(weekForm.curriculum_lesson_id));
    if (lesson && !weekForm.title_ar) weekForm.title_ar = lesson.title_ar;
};
const saveWeek = () => {
    weekForm.transform((data) => ({ ...data, curriculum_id: props.curriculum.id })).post('/curriculum/distribution', {
        preserveScroll: true,
        onSuccess: () => { weekForm.reset('title_ar', 'curriculum_lesson_id', 'notes'); openWeekForm(); },
    });
};
const removeWeek = (week) => {
    if (confirm(t(`حذف الأسبوع ${week.week_number} من توزيع المنهج؟`, `Delete week ${week.week_number}?`))) {
        router.delete(`/curriculum/distribution/${week.id}`, { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="view.title" />

    <AppLayout :title="view.title" :intro="view.intro" :back="view.back">
        <template v-if="!curriculum || search" #toolbar>
            <form class="flex gap-2 flex-1 min-w-0 sm:min-w-64" role="search" @submit.prevent="runSearch">
                <input
                    v-model="words"
                    type="search"
                    :aria-label="t('ابحث باسم الملف', 'Search files')"
                    :placeholder="t('ابحث عن ملف، مثال: بايثون', 'Search files, e.g. Python')"
                    class="flex-1 min-w-0 min-h-[42px] rounded-[5px] border border-border bg-surface px-3 text-[16px] text-ink placeholder:text-ink-muted focus:outline-none focus:border-primary"
                />
                <AppButton type="submit">{{ t('بحث', 'Search') }}</AppButton>
            </form>
            <template v-if="!search && semesters.length">
                <select
                    v-if="years.length > 1"
                    :value="place.year_id"
                    :aria-label="t('العام الدراسي', 'Academic year')"
                    class="min-h-[42px] rounded-[5px] border border-border bg-surface px-3 text-[16px] text-ink focus:outline-none focus:border-primary"
                    @change="go({ year_id: $event.target.value })"
                >
                    <AddOption kind="year" @added="go({ year_id: $event })" />
                    <option v-for="y in years" :key="y.id" :value="y.id">{{ nameOf(y) }}</option>
                </select>
                <select
                    data-tour="semester"
                    :value="place.semester_id"
                    :aria-label="t('الفصل الدراسي', 'Semester')"
                    class="min-h-[42px] rounded-[5px] border border-border bg-surface px-3 text-[16px] text-ink focus:outline-none focus:border-primary"
                    @change="go({ year_id: place.year_id, semester_id: $event.target.value })"
                >
                    <AddOption kind="semester" :extra="{ academic_year_id: place.year_id }" @added="go({ year_id: place.year_id, semester_id: $event })" />
                    <option v-for="s in semesters" :key="s.id" :value="s.id">{{ nameOf(s) }}</option>
                </select>
                <AppButton data-tour="add" v-if="canPlan" variant="secondary" :aria-expanded="addingSubject" @click="addingSubject = !addingSubject">+ {{ t('إضافة مادة', 'Add subject') }}</AppButton>
            </template>
        </template>
        <template v-else-if="!openType" #toolbar>
            <div class="flex rounded-[5px] border border-border overflow-hidden max-sm:w-full" role="tablist">
                <button
                    v-for="[key, label] in tabs"
                    :data-tab="key"
                    :key="key"
                    type="button"
                    role="tab"
                    :aria-selected="tab === key"
                    :class="['min-h-[42px] px-4 max-sm:px-2 max-sm:flex-1 text-sm font-medium transition-colors cursor-pointer', tab === key ? 'bg-primary text-white' : 'bg-surface text-ink-secondary hover:text-ink']"
                    @click="tab = key"
                >{{ label }}</button>
            </div>
            <Link v-if="showAddFile" :href="addUrl()" data-tour="add-file" class="sm:ms-auto">
                <AppButton v-if="tab === 'lessons' && allLessons.length" variant="secondary" class="w-full">+ {{ t('ملف عام للمادة', 'File for the whole subject') }}</AppButton>
                <AppButton v-else variant="accent" class="w-full">+ {{ t('إضافة ملف', 'Add file') }}</AppButton>
            </Link>
        </template>

        <!-- Search results -->
        <template v-if="search">
            <div v-if="results.length" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
                <StaffFile v-for="file in results" :key="file.id" :file="file" show-place />
            </div>
            <AppCard v-else>
                <p class="text-sm text-ink-secondary text-center py-6">{{ t('لا توجد ملفات بهذا الاسم. جرّب كلمة أقصر.', 'No files match. Try a shorter word.') }}</p>
            </AppCard>
        </template>

        <!-- All subjects -->
        <template v-else-if="!curriculum">
            <AppCard v-if="!years.length || !semesters.length">
                <div class="text-center py-6 space-y-3">
                    <p class="text-sm text-ink">{{ t('ابدأ بإضافة العام الدراسي وفصوله.', 'Start by adding the academic year and its semesters.') }}</p>
                    <Link v-if="canPlan" href="/curriculum/years" class="inline-block"><AppButton>{{ t('الأعوام والفصول', 'Years & semesters') }}</AppButton></Link>
                </div>
            </AppCard>
            <template v-else>
                <AppCard data-tour="form" v-if="addingSubject" :title="t('إضافة مادة إلى صف', 'Add a subject to a grade')">
                    <form class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end" @submit.prevent="addSubject">
                        <label class="space-y-1.5 block">
                            <span class="block text-sm font-medium text-ink">{{ t('الصف', 'Grade') }}</span>
                            <select v-model="subjectForm.grade_id" required :class="selectClass" @change="subjectForm.academic_track_id = ''">
                                <AddOption
                                    kind="grade"
                                    :choices="{ field: 'educational_stage_id', label: t('المرحلة', 'Stage'), options: stages.map((s) => ({ id: s.id, label: nameOf(s) })) }"
                                    @added="subjectForm.grade_id = $event; subjectForm.academic_track_id = ''"
                                />
                                <option value="" disabled>{{ t('اختر الصف', 'Choose a grade') }}</option>
                                <optgroup v-for="s in stages" :key="s.id" :label="nameOf(s)">
                                    <option v-for="g in s.grades" :key="g.id" :value="g.id">{{ nameOf(g) }}</option>
                                </optgroup>
                            </select>
                        </label>
                        <label class="space-y-1.5 block">
                            <span class="block text-sm font-medium text-ink">{{ t('المادة', 'Subject') }}</span>
                            <select v-model="subjectForm.subject_id" required :class="selectClass">
                                <AddOption kind="subject" @added="subjectForm.subject_id = $event" />
                                <option value="" disabled>{{ t('اختر المادة', 'Choose a subject') }}</option>
                                <option v-for="s in allSubjects" :key="s.id" :value="s.id">{{ nameOf(s) }}</option>
                            </select>
                        </label>
                        <label v-if="stage?.tracks?.length" class="space-y-1.5 block">
                            <span class="block text-sm font-medium text-ink">{{ t('المسار', 'Track') }}</span>
                            <select v-model="subjectForm.academic_track_id" :class="selectClass">
                                <AddOption kind="track" :extra="{ educational_stage_id: stage.id }" @added="subjectForm.academic_track_id = $event" />
                                <option value="">{{ t('جميع المسارات', 'All tracks') }}</option>
                                <option v-for="tr in stage.tracks" :key="tr.id" :value="tr.id">{{ nameOf(tr) }}</option>
                            </select>
                        </label>
                        <p v-if="Object.keys(subjectForm.errors).length" class="sm:col-span-3 text-sm text-danger">{{ Object.values(subjectForm.errors)[0] }}</p>
                        <div class="flex gap-2 sm:col-span-3">
                            <AppButton type="submit" :disabled="subjectForm.processing || !subjectForm.subject_id || !subjectForm.grade_id">{{ t('إضافة المادة', 'Add subject') }}</AppButton>
                            <AppButton variant="secondary" @click="addingSubject = false">{{ t('إلغاء', 'Cancel') }}</AppButton>
                        </div>
                    </form>
                </AppCard>

                <section v-for="group in cardGroups" data-tour="stage" :key="group.id" class="space-y-3">
                    <h2 class="text-base font-bold text-ink">{{ nameOf(group) }}</h2>
                    <div class="grid grid-cols-2 lg:grid-cols-3 gap-3">
                        <Link
                            v-for="row in group.rows"
                            :key="row.id"
                            :href="`/content?curriculum_id=${row.id}`"
                            :class="[
                                'group card-link h-full p-4 flex flex-col gap-3 rounded-[5px] border focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30',
                                row.files_count ? 'border-border bg-surface' : 'border-dashed border-border-strong',
                            ]"
                        >
                            <span class="flex items-start justify-between gap-2">
                                <span :class="['shrink-0 w-10 h-10 rounded-[5px] inline-flex items-center justify-center', row.files_count ? 'bg-primary-soft text-primary-dark' : 'bg-surface-subtle text-ink-muted']"><AppIcon name="library" size="w-5 h-5" /></span>
                                <FilesBadge v-if="row.files_count" :count="row.files_count" />
                                <AppBadge v-else class="whitespace-nowrap">{{ row.units_count ? t('بلا ملفات بعد', 'No files yet') : t('بلا دروس بعد', 'No lessons yet') }}</AppBadge>
                            </span>
                            <span class="flex-1">
                                <span class="block text-sm sm:text-base font-bold text-ink">{{ nameOf(row.grade) }}</span>
                                <span class="block text-xs sm:text-sm text-ink-secondary leading-relaxed mt-0.5">{{ subjectName(row) }}</span>
                                <AppBadge v-if="row.pending_count" variant="accent" class="mt-2 whitespace-nowrap">{{ t('للاعتماد', 'To approve') }} {{ row.pending_count }}</AppBadge>
                            </span>
                            <CardArrow :text="t('فتح المادة', 'Open')" />
                        </Link>
                    </div>
                </section>
                <AppCard v-if="!cardGroups.length">
                    <p class="text-sm text-ink-secondary text-center py-6">{{ t('لا توجد مواد في هذا الفصل بعد. ابدأ بإضافة مادة.', 'No subjects in this semester yet. Start by adding one.') }}</p>
                </AppCard>
            </template>
        </template>

        <!-- Subject page -->
        <template v-else>
            <template v-if="openType">
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
                    <StaffFile v-for="file in typeFiles" :key="file.id" :file="file" hide-type />
                </div>
            </template>

            <template v-else>
                <div v-if="justAdded" class="rounded-[5px] border border-border bg-surface px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <p class="text-sm text-ink">
                        {{ savedLesson ? t(`حُفظ الملف في درس «${titleOf(savedLesson)}».`, `Saved in "${titleOf(savedLesson)}".`) : t('حُفظ الملف في هذه المادة.', 'Saved in this subject.') }}
                    </p>
                    <Link :href="addUrl(null, savedLesson)" :class="addButton">+ {{ t('إضافة ملف آخر', 'Add another file') }}</Link>
                </div>

                <FileTypeCards v-if="tab === 'types'" :types="usedTypes" :files="files" :url="typeUrl" />

                <template v-else-if="tab === 'lessons'">
                    <AppCard v-if="!units.length && editing !== 'unit-new'">
                        <div class="text-center py-6 space-y-3">
                            <p class="text-sm text-ink">{{ t('أضف أول وحدة في المادة، ثم دروسها، ثم ملفات كل درس.', 'Add the first unit, then its lessons, then the files of each lesson.') }}</p>
                            <AppButton v-if="canPlan" @click="editing = 'unit-new'">+ {{ t('إضافة وحدة', 'Add unit') }}</AppButton>
                        </div>
                    </AppCard>

                    <section v-for="unit in units" data-tour="unit" :key="unit.id" class="rounded-[5px] border border-border bg-surface">
                        <div class="flex flex-wrap items-center gap-2 p-3 sm:px-4">
                            <InlineTitle
                                v-if="editing === `unit-${unit.id}`"
                                :url="`/curriculum/units/${unit.id}`"
                                method="patch"
                                :value="unit.title_ar"
                                :label="t('اسم الوحدة', 'Unit name')"
                                @close="editing = ''"
                            />
                            <template v-else>
                                <button type="button" :aria-expanded="openUnits.has(unit.id)" class="flex-1 min-w-[180px] min-h-[44px] flex items-center gap-2.5 text-start cursor-pointer" @click="toggleUnit(unit.id)">
                                    <AppIcon name="chevronDown" size="w-4 h-4" :class="['shrink-0 text-ink-muted transition-transform', openUnits.has(unit.id) ? 'rotate-180' : '']" />
                                    <span>
                                        <span class="block font-bold text-ink">{{ titleOf(unit) }}</span>
                                        <span class="block text-xs text-ink-muted">{{ filesCount(filesInUnit(unit)) }}</span>
                                    </span>
                                </button>
                                <div v-if="canPlan" class="flex">
                                    <AppButton size="sm" variant="ghost" @click="editing = `unit-${unit.id}`">{{ t('تعديل الاسم', 'Rename') }}</AppButton>
                                    <AppButton size="sm" variant="ghost" @click="removeUnit(unit)"><span class="text-danger">{{ t('حذف', 'Delete') }}</span></AppButton>
                                </div>
                            </template>
                        </div>

                        <div v-if="openUnits.has(unit.id)" class="border-t border-border-subtle divide-y divide-border-subtle">
                            <div v-for="lesson in unit.lessons" :id="`lesson-${lesson.id}`" :key="lesson.id" :class="['p-3 sm:p-4 space-y-3', lesson.id === lessonId ? 'bg-primary-soft/40' : '']">
                                <InlineTitle
                                    v-if="editing === `lesson-${lesson.id}`"
                                    :url="`/curriculum/lessons/${lesson.id}`"
                                    method="patch"
                                    :value="lesson.title_ar"
                                    :label="t('اسم الدرس', 'Lesson name')"
                                    @close="editing = ''"
                                />
                                <div v-else class="flex flex-wrap items-center justify-between gap-2">
                                    <h3 class="font-semibold text-ink">{{ titleOf(lesson) }}</h3>
                                    <div class="flex flex-wrap items-center gap-1">
                                        <template v-if="canPlan">
                                            <AppButton size="sm" variant="ghost" @click="editing = `lesson-${lesson.id}`">{{ t('تعديل الاسم', 'Rename') }}</AppButton>
                                            <AppButton size="sm" variant="ghost" @click="removeLesson(lesson)"><span class="text-danger">{{ t('حذف', 'Delete') }}</span></AppButton>
                                        </template>
                                        <Link v-if="can('content.create')" :href="addUrl(unit, lesson)" :class="addButton">+ {{ t('إضافة ملف', 'Add file') }}</Link>
                                    </div>
                                </div>
                                <div v-if="placed.byLesson[lesson.id]" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
                                    <StaffFile v-for="file in placed.byLesson[lesson.id]" :key="file.id" :file="file" />
                                </div>
                                <p v-if="!placed.byLesson[lesson.id]" class="text-xs text-ink-muted">{{ t('لا توجد ملفات بعد.', 'No files yet.') }}</p>
                            </div>

                            <div v-if="placed.byUnit[unit.id]" class="p-3 sm:p-4 space-y-3">
                                <h3 class="font-semibold text-ink">{{ t('ملفات عامة للوحدة', 'Files for the whole unit') }}</h3>
                                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
                                    <StaffFile v-for="file in placed.byUnit[unit.id]" :key="file.id" :file="file" />
                                </div>
                            </div>

                            <div v-if="canPlan" class="p-3 sm:px-4">
                                <InlineTitle
                                    v-if="editing === `lesson-new-${unit.id}`"
                                    url="/curriculum/lessons"
                                    :extra="{ curriculum_unit_id: unit.id }"
                                    :label="t('اسم الدرس', 'Lesson name')"
                                    :placeholder="t('مثال: المتغيرات والإدخال', 'e.g. Variables and input')"
                                    keep-open
                                    @close="editing = ''"
                                />
                                <AppButton v-else size="sm" :variant="unit.lessons?.length ? 'secondary' : 'primary'" @click="editing = `lesson-new-${unit.id}`">+ {{ t('إضافة درس', 'Add lesson') }}</AppButton>
                            </div>
                        </div>
                    </section>

                    <AppCard v-if="placed.general.length" :title="t('ملفات عامة للمادة', 'Files for the whole subject')">
                        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
                            <StaffFile v-for="file in placed.general" :key="file.id" :file="file" />
                        </div>
                    </AppCard>

                    <div v-if="canPlan && (units.length || editing === 'unit-new')">
                        <InlineTitle
                            v-if="editing === 'unit-new'"
                            url="/curriculum/units"
                            :extra="{ curriculum_id: curriculum.id }"
                            :label="t('اسم الوحدة', 'Unit name')"
                            :placeholder="t('مثال: البرمجة مع بايثون', 'e.g. Programming with Python')"
                            @close="editing = ''"
                        />
                        <AppButton v-else data-tour="add-unit" variant="secondary" @click="editing = 'unit-new'">+ {{ t('إضافة وحدة', 'Add unit') }}</AppButton>
                    </div>
                </template>

                <!-- Weekly plan -->
                <AppCard v-else data-tour="weeks" :title="t('توزيع المنهج على الأسابيع', 'Weekly plan')">
                    <template v-if="canPlan && !addingWeek" #header>
                        <AppButton size="sm" @click="openWeekForm">+ {{ t('إضافة أسبوع', 'Add week') }}</AppButton>
                    </template>
                    <form v-if="addingWeek" class="grid grid-cols-1 sm:grid-cols-2 gap-3 pb-4 mb-4 border-b border-border-subtle" @submit.prevent="saveWeek">
                        <AppInput v-model="weekForm.week_number" type="number" :placeholder="t('مثال: 3', 'e.g. 3')" :label="t('رقم الأسبوع', 'Week number')" :error="weekForm.errors.week_number" required />
                        <label class="space-y-1.5 block">
                            <span class="block text-sm font-medium text-ink">{{ t('الدرس (اختياري)', 'Lesson (optional)') }}</span>
                            <select v-model="weekForm.curriculum_lesson_id" :class="selectClass" @change="fillWeekTitle">
                                <AddOption
                                    v-if="units.length"
                                    kind="lesson"
                                    :choices="{ field: 'curriculum_unit_id', label: t('الوحدة', 'Unit'), options: units.map((u) => ({ id: u.id, label: titleOf(u) })) }"
                                    @added="weekForm.curriculum_lesson_id = $event; fillWeekTitle()"
                                />
                                <option value="">{{ t('بدون درس', 'No lesson') }}</option>
                                <optgroup v-for="u in units" :key="u.id" :label="titleOf(u)">
                                    <option v-for="l in u.lessons" :key="l.id" :value="l.id">{{ titleOf(l) }}</option>
                                </optgroup>
                            </select>
                        </label>
                        <AppInput v-model="weekForm.title_ar" :placeholder="t('مثال: الأسبوع الثالث: الجمل الشرطية', 'e.g. Week 3: Conditions')" :label="t('عنوان الأسبوع', 'Title')" :error="weekForm.errors.title_ar" required />
                        <AppInput v-model="weekForm.notes" :label="t('ملاحظات (اختياري)', 'Notes (optional)')" :placeholder="t('مثال: اختبار قصير', 'e.g. Short quiz')" />
                        <div class="flex gap-2 sm:col-span-2">
                            <AppButton type="submit" :disabled="weekForm.processing">{{ t('حفظ الأسبوع', 'Save week') }}</AppButton>
                            <AppButton variant="secondary" @click="addingWeek = false">{{ t('إغلاق', 'Close') }}</AppButton>
                        </div>
                    </form>
                    <ul v-if="weeks.length" class="divide-y divide-border-subtle">
                        <li v-for="week in weeks" :key="week.id" class="py-3 flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-3 min-w-0">
                                <AppBadge variant="primary" class="shrink-0">{{ t('الأسبوع', 'Week') }} {{ week.week_number }}</AppBadge>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-ink">{{ week.title_ar }}</p>
                                    <p v-if="week.lesson || week.notes" class="text-xs text-ink-secondary">{{ [titleOf(week.lesson), week.notes].filter(Boolean).join(' · ') }}</p>
                                </div>
                            </div>
                            <AppButton v-if="canPlan" size="sm" variant="ghost" @click="removeWeek(week)"><span class="text-danger">{{ t('حذف', 'Delete') }}</span></AppButton>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-ink-muted text-center py-6">{{ t('لم يُضف توزيع لهذه المادة بعد.', 'No weekly plan yet.') }}</p>
                </AppCard>
            </template>
        </template>
    </AppLayout>
</template>
