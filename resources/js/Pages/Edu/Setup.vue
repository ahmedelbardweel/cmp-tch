<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';

const props = defineProps({
    stages: Array,
    tracks: Array,
    subjects: Array,
    contentTypes: Array,
    questionTypes: Array,
    difficultyLevels: Array,
});

const { locale } = useLocale();
const nameOf = (obj) => (obj ? (locale.value === 'ar' ? obj.name_ar : (obj.name_en || obj.name_ar)) : '—');

// Card drill-down state
const activeSection = ref(''); // '' | 'stages' | 'tracks' | 'subjects' | 'taxonomies'
const selectedStageId = ref(null);
const selectedTaxonomy = ref(''); // '' | 'content_type' | 'question_type' | 'difficulty_level'

// Inline add form toggles
const showAddForm = ref(false);

const selectedStage = computed(() =>
    (props.stages || []).find((s) => String(s.id) === String(selectedStageId.value)) || null,
);

const totalGradesCount = computed(() =>
    (props.stages || []).reduce((sum, s) => sum + (s.grades?.length || 0), 0),
);

const totalTaxonomiesCount = computed(
    () => (props.contentTypes?.length || 0) + (props.questionTypes?.length || 0) + (props.difficultyLevels?.length || 0),
);

const goHome = () => {
    activeSection.value = '';
    selectedStageId.value = null;
    selectedTaxonomy.value = '';
    showAddForm.value = false;
};

const openSection = (sec) => {
    activeSection.value = sec;
    selectedStageId.value = null;
    selectedTaxonomy.value = '';
    showAddForm.value = false;
};

const openStage = (stageId) => {
    selectedStageId.value = stageId;
    showAddForm.value = false;
};

const openTaxonomy = (kind) => {
    selectedTaxonomy.value = kind;
    showAddForm.value = false;
};

const sectionTitle = computed(() => {
    const isAr = locale.value === 'ar';
    const map = {
        stages: isAr ? 'المراحل والصفوف' : 'Stages & Grades',
        tracks: isAr ? 'المسارات والتخصصات' : 'Tracks & Specialties',
        subjects: isAr ? 'المواد الدراسية' : 'Subjects',
        taxonomies: isAr ? 'أنواع المحتوى والأسئلة' : 'Content & Question Types',
    };
    return map[activeSection.value] || '';
});

const taxonomyMeta = computed(() => {
    const isAr = locale.value === 'ar';
    const map = {
        content_type: {
            label: isAr ? 'أنواع المحتوى' : 'Content Types',
            items: props.contentTypes || [],
            placeholder: isAr ? 'مثال: ورقة عمل، تحضير، عرض تقديمي...' : 'e.g. Worksheet, Presentation...',
        },
        question_type: {
            label: isAr ? 'أنواع الأسئلة' : 'Question Types',
            items: props.questionTypes || [],
            placeholder: isAr ? 'مثال: اختيار متعدد، صح وخطأ...' : 'e.g. Multiple Choice...',
        },
        difficulty_level: {
            label: isAr ? 'مستويات الصعوبة' : 'Difficulty Levels',
            items: props.difficultyLevels || [],
            placeholder: isAr ? 'مثال: سهل، متوسط، صعب...' : 'e.g. Easy, Medium, Hard...',
        },
    };
    return map[selectedTaxonomy.value] || null;
});

// Forms
const stageForm = useForm({ name_ar: '', name_en: '', has_tracks: false, sort_order: 0 });
const gradeForm = useForm({ educational_stage_id: '', name_ar: '', name_en: '', sort_order: 0 });
const trackForm = useForm({ educational_stage_id: '', name_ar: '', name_en: '', sort_order: 0 });
const subjectForm = useForm({ code: '', name_ar: '', name_en: '' });
const taxonomyForm = useForm({ kind: '', name_ar: '', name_en: '' });

const submitStage = () => {
    stageForm.post('/edu/stages', {
        preserveScroll: true,
        onSuccess: () => {
            stageForm.reset();
            showAddForm.value = false;
        },
    });
};

const submitGrade = () => {
    gradeForm.educational_stage_id = selectedStage.value?.id || '';
    gradeForm.post('/edu/grades', {
        preserveScroll: true,
        onSuccess: () => {
            gradeForm.reset('name_ar', 'name_en', 'sort_order');
            showAddForm.value = false;
        },
    });
};

const submitTrack = () => {
    trackForm.post('/edu/tracks', {
        preserveScroll: true,
        onSuccess: () => {
            trackForm.reset('name_ar', 'name_en', 'sort_order');
            showAddForm.value = false;
        },
    });
};

const submitSubject = () => {
    subjectForm.post('/edu/subjects', {
        preserveScroll: true,
        onSuccess: () => {
            subjectForm.reset();
            showAddForm.value = false;
        },
    });
};

const submitTaxonomy = () => {
    taxonomyForm.kind = selectedTaxonomy.value;
    taxonomyForm.post('/edu/taxonomy', {
        preserveScroll: true,
        onSuccess: () => {
            taxonomyForm.reset('name_ar', 'name_en');
            showAddForm.value = false;
        },
    });
};

const confirmDelete = (url) => {
    if (confirm(locale.value === 'ar' ? 'هل أنت متأكد من الحذف؟' : 'Confirm deletion?')) {
        router.delete(url, { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'الإعدادات التعليمية' : 'Educational Settings'" />

    <AppLayout :title="locale === 'ar' ? 'الإعدادات التعليمية' : 'Educational Settings'">
        <!-- Breadcrumb Bar -->
        <AppCard>
            <nav class="flex flex-wrap items-center gap-1.5 text-sm">
                <button
                    type="button"
                    @click="goHome"
                    :class="[
                        'px-2.5 py-1 rounded-[5px] transition cursor-pointer',
                        !activeSection
                            ? 'bg-primary-soft text-primary-dark font-semibold'
                            : 'text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                    ]"
                >
                    {{ locale === 'ar' ? 'الإعدادات التعليمية' : 'Educational Settings' }}
                </button>

                <template v-if="activeSection">
                    <span class="text-ink-muted">/</span>
                    <button
                        type="button"
                        @click="openSection(activeSection)"
                        :class="[
                            'px-2.5 py-1 rounded-[5px] transition cursor-pointer',
                            !selectedStage && !selectedTaxonomy
                                ? 'bg-primary-soft text-primary-dark font-semibold'
                                : 'text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                        ]"
                    >
                        {{ sectionTitle }}
                    </button>
                </template>

                <template v-if="selectedStage">
                    <span class="text-ink-muted">/</span>
                    <span class="px-2.5 py-1 rounded-[5px] bg-primary-soft text-primary-dark font-semibold">
                        {{ nameOf(selectedStage) }}
                    </span>
                </template>

                <template v-if="taxonomyMeta">
                    <span class="text-ink-muted">/</span>
                    <span class="px-2.5 py-1 rounded-[5px] bg-primary-soft text-primary-dark font-semibold">
                        {{ taxonomyMeta.label }}
                    </span>
                </template>
            </nav>
        </AppCard>

        <!-- ==================== ROOT: 4 MASTER DATA CARDS ==================== -->
        <template v-if="!activeSection">
            <h2 class="text-base font-bold text-primary-dark">
                {{ locale === 'ar' ? 'اختر القسم للإعداد' : 'Select Section to Configure' }}
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <button
                    type="button"
                    @click="openSection('stages')"
                    class="group text-start rounded-[5px] border border-border bg-surface p-6 hover:border-primary hover:bg-surface-subtle transition cursor-pointer flex flex-col justify-between gap-4"
                >
                    <div class="space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-lg font-bold text-primary-dark group-hover:text-primary transition">
                                {{ locale === 'ar' ? 'المراحل والصفوف الدراسية' : 'Stages & Grades' }}
                            </span>
                            <span class="text-ink-muted group-hover:text-primary transition">{{ locale === 'ar' ? '←' : '→' }}</span>
                        </div>
                        <p class="text-xs text-ink-muted">
                            {{ locale === 'ar' ? 'الابتدائية، المتوسطة، الثانوية والصفوف التابعة لها' : 'Primary, middle, high stages and their grades' }}
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <AppBadge variant="primary">{{ stages.length }} {{ locale === 'ar' ? 'مراحل' : 'stages' }}</AppBadge>
                        <AppBadge variant="accent">{{ totalGradesCount }} {{ locale === 'ar' ? 'صفوف' : 'grades' }}</AppBadge>
                    </div>
                </button>

                <button
                    type="button"
                    @click="openSection('tracks')"
                    class="group text-start rounded-[5px] border border-border bg-surface p-6 hover:border-primary hover:bg-surface-subtle transition cursor-pointer flex flex-col justify-between gap-4"
                >
                    <div class="space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-lg font-bold text-primary-dark group-hover:text-primary transition">
                                {{ locale === 'ar' ? 'المسارات والتخصصات' : 'Tracks & Specialties' }}
                            </span>
                            <span class="text-ink-muted group-hover:text-primary transition">{{ locale === 'ar' ? '←' : '→' }}</span>
                        </div>
                        <p class="text-xs text-ink-muted">
                            {{ locale === 'ar' ? 'العام، الشرعي، إدارة الأعمال وغيرها من مسارات الثانوية' : 'General, Sharia, Business and other tracks' }}
                        </p>
                    </div>
                    <div>
                        <AppBadge variant="primary">{{ tracks.length }} {{ locale === 'ar' ? 'مسارات' : 'tracks' }}</AppBadge>
                    </div>
                </button>

                <button
                    type="button"
                    @click="openSection('subjects')"
                    class="group text-start rounded-[5px] border border-border bg-surface p-6 hover:border-primary hover:bg-surface-subtle transition cursor-pointer flex flex-col justify-between gap-4"
                >
                    <div class="space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-lg font-bold text-primary-dark group-hover:text-primary transition">
                                {{ locale === 'ar' ? 'المواد الدراسية' : 'Subjects' }}
                            </span>
                            <span class="text-ink-muted group-hover:text-primary transition">{{ locale === 'ar' ? '←' : '→' }}</span>
                        </div>
                        <p class="text-xs text-ink-muted">
                            {{ locale === 'ar' ? 'قائمة المواد الرئيسية المستخدمة في توزيع المناهج' : 'Master list of subjects assigned to curricula' }}
                        </p>
                    </div>
                    <div>
                        <AppBadge variant="primary">{{ subjects.length }} {{ locale === 'ar' ? 'مواد' : 'subjects' }}</AppBadge>
                    </div>
                </button>

                <button
                    type="button"
                    @click="openSection('taxonomies')"
                    class="group text-start rounded-[5px] border border-border bg-surface p-6 hover:border-primary hover:bg-surface-subtle transition cursor-pointer flex flex-col justify-between gap-4"
                >
                    <div class="space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-lg font-bold text-primary-dark group-hover:text-primary transition">
                                {{ locale === 'ar' ? 'أنواع المحتوى والأسئلة ومستويات الصعوبة' : 'Content Types, Questions & Difficulty' }}
                            </span>
                            <span class="text-ink-muted group-hover:text-primary transition">{{ locale === 'ar' ? '←' : '→' }}</span>
                        </div>
                        <p class="text-xs text-ink-muted">
                            {{ locale === 'ar' ? 'تحضير، ورقة عمل، اختبار، اختيار متعدد، سهل / متوسط / صعب' : 'Workshops, exams, question types, difficulty levels' }}
                        </p>
                    </div>
                    <div>
                        <AppBadge variant="primary">{{ totalTaxonomiesCount }} {{ locale === 'ar' ? 'تصنيفات' : 'items' }}</AppBadge>
                    </div>
                </button>
            </div>
        </template>

        <!-- ==================== SECTION 1: STAGES -> GRADES ==================== -->
        <template v-else-if="activeSection === 'stages'">
            <!-- LEVEL 1A: STAGES CARDS -->
            <template v-if="!selectedStage">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-base font-bold text-primary-dark">
                        {{ locale === 'ar' ? 'اختر المرحلة التعليمية' : 'Select Educational Stage' }}
                    </h2>
                    <AppButton size="sm" variant="primary" @click="showAddForm = !showAddForm">
                        {{ showAddForm ? (locale === 'ar' ? 'إغلاق' : 'Close') : (locale === 'ar' ? '+ إضافة مرحلة' : '+ Add Stage') }}
                    </AppButton>
                </div>

                <AppCard v-if="showAddForm" :title="locale === 'ar' ? 'إضافة مرحلة تعليمية جديدة' : 'Add Educational Stage'">
                    <form @submit.prevent="submitStage" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                        <AppInput v-model="stageForm.name_ar" :label="locale === 'ar' ? 'اسم المرحلة (عربي)' : 'Stage (AR)'" placeholder="الابتدائية" required />
                        <AppInput v-model="stageForm.name_en" :label="locale === 'ar' ? 'الاسم (إنجليزي)' : 'Stage (EN)'" placeholder="Primary" />
                        <label class="flex items-center gap-2 text-sm text-ink pb-2.5 cursor-pointer">
                            <input type="checkbox" v-model="stageForm.has_tracks" class="rounded-[5px] border-border" />
                            <span>{{ locale === 'ar' ? 'تدعم المسارات' : 'Has tracks' }}</span>
                        </label>
                        <AppButton type="submit" variant="primary" :loading="stageForm.processing">{{ locale === 'ar' ? 'حفظ المرحلة' : 'Save Stage' }}</AppButton>
                    </form>
                </AppCard>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                    <div
                        v-for="stage in stages"
                        :key="stage.id"
                        class="rounded-[5px] border border-border bg-surface p-5 hover:border-primary transition flex flex-col justify-between gap-4"
                    >
                        <button type="button" @click="openStage(stage.id)" class="text-start space-y-1 cursor-pointer group">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-lg font-bold text-primary-dark group-hover:text-primary transition">{{ nameOf(stage) }}</span>
                                <span class="text-ink-muted group-hover:text-primary transition">{{ locale === 'ar' ? '←' : '→' }}</span>
                            </div>
                            <p class="text-xs text-ink-muted">{{ locale === 'ar' ? 'انقر لعرض وإدارة الصفوف' : 'Click to manage grades' }}</p>
                        </button>
                        <div class="flex items-center justify-between gap-2 pt-2 border-t border-border-subtle">
                            <div class="flex flex-wrap gap-1.5">
                                <AppBadge variant="primary">{{ stage.grades?.length || 0 }} {{ locale === 'ar' ? 'صفوف' : 'grades' }}</AppBadge>
                                <AppBadge v-if="stage.has_tracks" variant="accent">{{ locale === 'ar' ? 'مسارات' : 'Tracks' }}</AppBadge>
                            </div>
                            <button type="button" @click="confirmDelete(`/edu/stages/${stage.id}`)" class="text-xs text-danger hover:underline cursor-pointer">
                                {{ locale === 'ar' ? 'حذف' : 'Delete' }}
                            </button>
                        </div>
                    </div>
                </div>
            </template>

            <!-- LEVEL 1B: GRADES CARDS FOR SELECTED STAGE -->
            <template v-else>
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-base font-bold text-primary-dark">
                        {{ locale === 'ar' ? `صفوف مرحلة ${nameOf(selectedStage)}` : `${nameOf(selectedStage)} Grades` }}
                    </h2>
                    <AppButton size="sm" variant="primary" @click="showAddForm = !showAddForm">
                        {{ showAddForm ? (locale === 'ar' ? 'إغلاق' : 'Close') : (locale === 'ar' ? '+ إضافة صف' : '+ Add Grade') }}
                    </AppButton>
                </div>

                <AppCard v-if="showAddForm" :title="locale === 'ar' ? 'إضافة صف دراسي جديد' : 'Add Grade'">
                    <form @submit.prevent="submitGrade" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                        <AppInput v-model="gradeForm.name_ar" :label="locale === 'ar' ? 'اسم الصف (عربي)' : 'Grade (AR)'" placeholder="السادس الابتدائي" required />
                        <AppInput v-model="gradeForm.name_en" :label="locale === 'ar' ? 'الاسم (إنجليزي)' : 'Grade (EN)'" placeholder="Grade 6" />
                        <AppInput v-model="gradeForm.sort_order" type="number" :label="locale === 'ar' ? 'الترتيب' : 'Order'" />
                        <AppButton type="submit" variant="primary" :loading="gradeForm.processing">{{ locale === 'ar' ? 'حفظ الصف' : 'Save Grade' }}</AppButton>
                    </form>
                </AppCard>

                <div v-if="selectedStage.grades?.length" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                    <div
                        v-for="grade in selectedStage.grades"
                        :key="grade.id"
                        class="rounded-[5px] border border-border bg-surface p-5 flex items-center justify-between gap-3"
                    >
                        <div>
                            <div class="font-bold text-ink">{{ nameOf(grade) }}</div>
                            <div v-if="grade.name_en && locale === 'ar'" class="text-xs text-ink-muted mt-0.5">{{ grade.name_en }}</div>
                        </div>
                        <button type="button" @click="confirmDelete(`/edu/grades/${grade.id}`)" class="text-xs text-danger hover:underline cursor-pointer">
                            {{ locale === 'ar' ? 'حذف' : 'Delete' }}
                        </button>
                    </div>
                </div>
                <AppCard v-else>
                    <p class="text-sm text-ink-muted py-6 text-center">{{ locale === 'ar' ? 'لا توجد صفوف لهذه المرحلة بعد.' : 'No grades added yet.' }}</p>
                </AppCard>
            </template>
        </template>

        <!-- ==================== SECTION 2: TRACKS CARDS ==================== -->
        <template v-else-if="activeSection === 'tracks'">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-base font-bold text-primary-dark">
                    {{ locale === 'ar' ? 'المسارات والتخصصات' : 'Tracks & Specialties' }}
                </h2>
                <AppButton size="sm" variant="primary" @click="showAddForm = !showAddForm">
                    {{ showAddForm ? (locale === 'ar' ? 'إغلاق' : 'Close') : (locale === 'ar' ? '+ إضافة مسار' : '+ Add Track') }}
                </AppButton>
            </div>

            <AppCard v-if="showAddForm" :title="locale === 'ar' ? 'إضافة مسار جديد' : 'Add Track'">
                <form @submit.prevent="submitTrack" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-ink">{{ locale === 'ar' ? 'المرحلة المرتبطة' : 'Stage' }}</label>
                        <select
                            v-model="trackForm.educational_stage_id"
                            class="w-full rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                        >
                            <option value="">{{ locale === 'ar' ? 'عام' : 'General' }}</option>
                            <option v-for="s in stages" :key="s.id" :value="s.id">{{ nameOf(s) }}</option>
                        </select>
                    </div>
                    <AppInput v-model="trackForm.name_ar" :label="locale === 'ar' ? 'اسم المسار (عربي)' : 'Track (AR)'" placeholder="المسار العام" required />
                    <AppInput v-model="trackForm.name_en" :label="locale === 'ar' ? 'الاسم (إنجليزي)' : 'Track (EN)'" placeholder="General Track" />
                    <AppButton type="submit" variant="primary" :loading="trackForm.processing">{{ locale === 'ar' ? 'حفظ المسار' : 'Save Track' }}</AppButton>
                </form>
            </AppCard>

            <div v-if="tracks.length" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                <div
                    v-for="track in tracks"
                    :key="track.id"
                    class="rounded-[5px] border border-border bg-surface p-5 flex flex-col justify-between gap-3"
                >
                    <div>
                        <div class="font-bold text-ink">{{ nameOf(track) }}</div>
                        <div v-if="track.name_en && locale === 'ar'" class="text-xs text-ink-muted mt-0.5">{{ track.name_en }}</div>
                    </div>
                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-border-subtle">
                        <AppBadge v-if="track.stage" variant="primary">{{ nameOf(track.stage) }}</AppBadge>
                        <span v-else class="text-xs text-ink-muted">{{ locale === 'ar' ? 'عام' : 'General' }}</span>
                        <button type="button" @click="confirmDelete(`/edu/tracks/${track.id}`)" class="text-xs text-danger hover:underline cursor-pointer">
                            {{ locale === 'ar' ? 'حذف' : 'Delete' }}
                        </button>
                    </div>
                </div>
            </div>
            <AppCard v-else>
                <p class="text-sm text-ink-muted py-6 text-center">{{ locale === 'ar' ? 'لا توجد مسارات مضافة بعد.' : 'No tracks added yet.' }}</p>
            </AppCard>
        </template>

        <!-- ==================== SECTION 3: SUBJECTS CARDS ==================== -->
        <template v-else-if="activeSection === 'subjects'">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-base font-bold text-primary-dark">
                    {{ locale === 'ar' ? 'المواد الدراسية' : 'Subjects' }}
                </h2>
                <AppButton size="sm" variant="primary" @click="showAddForm = !showAddForm">
                    {{ showAddForm ? (locale === 'ar' ? 'إغلاق' : 'Close') : (locale === 'ar' ? '+ إضافة مادة' : '+ Add Subject') }}
                </AppButton>
            </div>

            <AppCard v-if="showAddForm" :title="locale === 'ar' ? 'إضافة مادة دراسية جديدة' : 'Add Subject'">
                <form @submit.prevent="submitSubject" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                    <AppInput v-model="subjectForm.code" :label="locale === 'ar' ? 'الرمز (اختياري)' : 'Code'" placeholder="CS101" />
                    <AppInput v-model="subjectForm.name_ar" :label="locale === 'ar' ? 'اسم المادة (عربي)' : 'Subject (AR)'" placeholder="المهارات الرقمية" required />
                    <AppInput v-model="subjectForm.name_en" :label="locale === 'ar' ? 'الاسم (إنجليزي)' : 'Subject (EN)'" placeholder="Digital Skills" />
                    <AppButton type="submit" variant="primary" :loading="subjectForm.processing">{{ locale === 'ar' ? 'حفظ المادة' : 'Save Subject' }}</AppButton>
                </form>
            </AppCard>

            <div v-if="subjects.length" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                <div
                    v-for="sub in subjects"
                    :key="sub.id"
                    class="rounded-[5px] border border-border bg-surface p-5 flex flex-col justify-between gap-3"
                >
                    <div>
                        <div class="font-bold text-ink">{{ nameOf(sub) }}</div>
                        <div v-if="sub.name_en && locale === 'ar'" class="text-xs text-ink-muted mt-0.5">{{ sub.name_en }}</div>
                    </div>
                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-border-subtle">
                        <AppBadge v-if="sub.code" variant="primary">{{ sub.code }}</AppBadge>
                        <span v-else class="text-xs text-ink-muted">—</span>
                        <button type="button" @click="confirmDelete(`/edu/subjects/${sub.id}`)" class="text-xs text-danger hover:underline cursor-pointer">
                            {{ locale === 'ar' ? 'حذف' : 'Delete' }}
                        </button>
                    </div>
                </div>
            </div>
            <AppCard v-else>
                <p class="text-sm text-ink-muted py-6 text-center">{{ locale === 'ar' ? 'لا توجد مواد دراسية بعد.' : 'No subjects added yet.' }}</p>
            </AppCard>
        </template>

        <!-- ==================== SECTION 4: TAXONOMIES (3 CARDS -> ITEMS) ==================== -->
        <template v-else-if="activeSection === 'taxonomies'">
            <template v-if="!selectedTaxonomy">
                <h2 class="text-base font-bold text-primary-dark">
                    {{ locale === 'ar' ? 'اختر نوع التصنيف' : 'Select Taxonomy Type' }}
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <button
                        type="button"
                        @click="openTaxonomy('content_type')"
                        class="group text-start rounded-[5px] border border-border bg-surface p-6 hover:border-primary hover:bg-surface-subtle transition cursor-pointer flex flex-col justify-between gap-4"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-lg font-bold text-primary-dark group-hover:text-primary transition">{{ locale === 'ar' ? 'أنواع المحتوى' : 'Content Types' }}</span>
                            <span class="text-ink-muted group-hover:text-primary transition">{{ locale === 'ar' ? '←' : '→' }}</span>
                        </div>
                        <div><AppBadge variant="primary">{{ contentTypes.length }} {{ locale === 'ar' ? 'أنواع' : 'items' }}</AppBadge></div>
                    </button>

                    <button
                        type="button"
                        @click="openTaxonomy('question_type')"
                        class="group text-start rounded-[5px] border border-border bg-surface p-6 hover:border-primary hover:bg-surface-subtle transition cursor-pointer flex flex-col justify-between gap-4"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-lg font-bold text-primary-dark group-hover:text-primary transition">{{ locale === 'ar' ? 'أنواع الأسئلة' : 'Question Types' }}</span>
                            <span class="text-ink-muted group-hover:text-primary transition">{{ locale === 'ar' ? '←' : '→' }}</span>
                        </div>
                        <div><AppBadge variant="primary">{{ questionTypes.length }} {{ locale === 'ar' ? 'أنواع' : 'items' }}</AppBadge></div>
                    </button>

                    <button
                        type="button"
                        @click="openTaxonomy('difficulty_level')"
                        class="group text-start rounded-[5px] border border-border bg-surface p-6 hover:border-primary hover:bg-surface-subtle transition cursor-pointer flex flex-col justify-between gap-4"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-lg font-bold text-primary-dark group-hover:text-primary transition">{{ locale === 'ar' ? 'مستويات الصعوبة' : 'Difficulty Levels' }}</span>
                            <span class="text-ink-muted group-hover:text-primary transition">{{ locale === 'ar' ? '←' : '→' }}</span>
                        </div>
                        <div><AppBadge variant="primary">{{ difficultyLevels.length }} {{ locale === 'ar' ? 'مستويات' : 'items' }}</AppBadge></div>
                    </button>
                </div>
            </template>

            <template v-else-if="taxonomyMeta">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-base font-bold text-primary-dark">{{ taxonomyMeta.label }}</h2>
                    <AppButton size="sm" variant="primary" @click="showAddForm = !showAddForm">
                        {{ showAddForm ? (locale === 'ar' ? 'إغلاق' : 'Close') : (locale === 'ar' ? '+ إضافة جديد' : '+ Add Item') }}
                    </AppButton>
                </div>

                <AppCard v-if="showAddForm" :title="locale === 'ar' ? `إضافة إلى ${taxonomyMeta.label}` : `Add to ${taxonomyMeta.label}`">
                    <form @submit.prevent="submitTaxonomy" class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
                        <AppInput v-model="taxonomyForm.name_ar" :label="locale === 'ar' ? 'الاسم (عربي)' : 'Name (AR)'" :placeholder="taxonomyMeta.placeholder" required />
                        <AppInput v-model="taxonomyForm.name_en" :label="locale === 'ar' ? 'الاسم (إنجليزي)' : 'Name (EN)'" />
                        <AppButton type="submit" variant="primary" :loading="taxonomyForm.processing">{{ locale === 'ar' ? 'حفظ' : 'Save' }}</AppButton>
                    </form>
                </AppCard>

                <div v-if="taxonomyMeta.items.length" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                    <div
                        v-for="item in taxonomyMeta.items"
                        :key="item.id"
                        class="rounded-[5px] border border-border bg-surface p-5 flex items-center justify-between gap-3"
                    >
                        <div>
                            <div class="font-bold text-ink">{{ nameOf(item) }}</div>
                            <div v-if="item.name_en && locale === 'ar'" class="text-xs text-ink-muted mt-0.5">{{ item.name_en }}</div>
                        </div>
                        <button type="button" @click="confirmDelete(`/edu/taxonomy/${selectedTaxonomy}/${item.id}`)" class="text-xs text-danger hover:underline cursor-pointer">
                            {{ locale === 'ar' ? 'حذف' : 'Delete' }}
                        </button>
                    </div>
                </div>
                <AppCard v-else>
                    <p class="text-sm text-ink-muted py-6 text-center">{{ locale === 'ar' ? 'لا توجد عناصر مضافة بعد.' : 'No items added yet.' }}</p>
                </AppCard>
            </template>
        </template>
    </AppLayout>
</template>
