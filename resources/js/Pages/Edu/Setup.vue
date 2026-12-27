<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, Trash2 } from 'lucide-vue-next';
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

const page = usePage();
const { locale } = useLocale();
const nameOf = (obj) => (obj ? (locale.value === 'ar' ? obj.name_ar : (obj.name_en || obj.name_ar)) : '—');

const allowedSections = ['stages', 'tracks', 'subjects', 'taxonomies'];
const parseSectionFromUrl = (url) => {
    const qs = (url || '').split('?')[1] || '';
    const sec = new URLSearchParams(qs).get('section') || '';
    return allowedSections.includes(sec) ? sec : '';
};

// Card drill-down state synced with ?section=...
const activeSection = ref(parseSectionFromUrl(page.url));
const selectedStageId = ref(null);
const selectedTaxonomy = ref(''); // '' | 'content_type' | 'question_type' | 'difficulty_level'

// Inline add form toggles
const showAddForm = ref(false);

watch(
    () => page.url,
    (url) => {
        activeSection.value = parseSectionFromUrl(url);
        selectedStageId.value = null;
        selectedTaxonomy.value = '';
        showAddForm.value = false;
    },
);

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

const goBack = () => {
    showAddForm.value = false;
    if (selectedStageId.value) {
        selectedStageId.value = null;
        return;
    }
    if (selectedTaxonomy.value) {
        selectedTaxonomy.value = '';
        return;
    }
    activeSection.value = '';
};

const sectionTitle = computed(() => {
    const isAr = locale.value === 'ar';
    const map = {
        stages: isAr ? 'المراحل والصفوف' : 'Stages & Grades',
        tracks: isAr ? 'المسارات والتخصصات' : 'Tracks & Specialties',
        subjects: isAr ? 'المواد الدراسية' : 'Subjects',
        taxonomies: isAr ? 'أنواع الملفات والأسئلة' : 'Content & Question Types',
    };
    return map[activeSection.value] || '';
});

const taxonomyMeta = computed(() => {
    const isAr = locale.value === 'ar';
    const map = {
        content_type: {
            label: isAr ? 'أنواع الملفات' : 'Content Types',
            items: props.contentTypes || [],
            placeholder: isAr ? 'مثال: ورقة عمل، تحضير، عرض تقديمي...' : 'e.g. Worksheet, Presentation...',
        },
        question_type: {
            label: isAr ? 'أنواع الأسئلة' : 'Question Types',
            items: props.questionTypes || [],
            placeholder: isAr ? 'مثال: اختيار متعدد، صواب وخطأ...' : 'e.g. Multiple Choice...',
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

const confirmDelete = (url, itemName = '', impactNote = '') => {
    const label = itemName ? ` «${itemName}»` : '';
    const extra = impactNote ? `\n${impactNote}` : '';
    const msg =
        locale.value === 'ar'
            ? `تحذير: هل أنت متأكد من حذف${label}؟${extra}`
            : `Warning: Are you sure you want to delete${itemName ? ` "${itemName}"` : ' this item'}?${extra}`;
    if (confirm(msg)) {
        router.delete(url, { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'إعدادات الصفوف والمواد' : 'Grades & Subjects Setup'" />

    <AppLayout :title="locale === 'ar' ? 'إعدادات الصفوف والمواد' : 'Grades & Subjects Setup'">
        <!-- Breadcrumb + Back Bar -->
        <AppCard>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                <nav :aria-label="locale === 'ar' ? 'مسار التنقل' : 'Breadcrumb'" class="flex flex-wrap items-center gap-1.5 text-sm">
                    <button
                        type="button"
                        @click="goHome"
                        :class="[
                            'min-h-[38px] px-3 py-1.5 rounded-[5px] transition cursor-pointer',
                            !activeSection
                                ? 'bg-primary-soft text-primary-dark font-semibold'
                                : 'text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                        ]"
                    >
                        {{ locale === 'ar' ? 'إعدادات الصفوف والمواد' : 'Grades & Subjects Setup' }}
                    </button>

                    <template v-if="activeSection">
                        <span class="text-ink-muted">/</span>
                        <button
                            type="button"
                            @click="openSection(activeSection)"
                            :class="[
                                'min-h-[38px] px-3 py-1.5 rounded-[5px] transition cursor-pointer',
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
                        <span class="min-h-[38px] px-3 py-1.5 rounded-[5px] bg-primary-soft text-primary-dark font-semibold inline-flex items-center">
                            {{ nameOf(selectedStage) }}
                        </span>
                    </template>

                    <template v-if="taxonomyMeta">
                        <span class="text-ink-muted">/</span>
                        <span class="min-h-[38px] px-3 py-1.5 rounded-[5px] bg-primary-soft text-primary-dark font-semibold inline-flex items-center">
                            {{ taxonomyMeta.label }}
                        </span>
                    </template>
                </nav>

                <AppButton v-if="activeSection" type="button" variant="secondary" size="sm" class="w-full sm:w-auto min-h-[40px] sm:min-h-0 shrink-0" @click="goBack">
                    <ArrowRight v-if="locale === 'ar'" class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                    <ArrowLeft v-else class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                    <span>{{ locale === 'ar' ? 'رجوع' : 'Back' }}</span>
                </AppButton>
            </div>
        </AppCard>

        <!-- ==================== ROOT: 4 MASTER DATA CARDS ==================== -->
        <template v-if="!activeSection">
            <h2 class="text-base font-bold text-primary-dark">
                {{ locale === 'ar' ? 'اختر القسم للإعداد' : 'Select Section to Configure' }}
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                <button
                    type="button"
                    @click="openSection('stages')"
                    class="group text-start rounded-[5px] border border-border bg-surface p-4 sm:p-5 hover:border-primary hover:bg-surface-subtle transition cursor-pointer flex flex-col justify-between gap-3.5 min-h-[120px]"
                >
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-base sm:text-lg font-bold text-primary-dark group-hover:text-primary transition">
                                {{ locale === 'ar' ? 'المراحل والصفوف الدراسية' : 'Stages & Grades' }}
                            </span>
                            <span class="text-ink-secondary group-hover:text-primary transition shrink-0">{{ locale === 'ar' ? '←' : '→' }}</span>
                        </div>
                        <p class="text-xs sm:text-sm text-ink-secondary leading-relaxed">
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
                    class="group text-start rounded-[5px] border border-border bg-surface p-4 sm:p-5 hover:border-primary hover:bg-surface-subtle transition cursor-pointer flex flex-col justify-between gap-3.5 min-h-[120px]"
                >
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-base sm:text-lg font-bold text-primary-dark group-hover:text-primary transition">
                                {{ locale === 'ar' ? 'المسارات والتخصصات' : 'Tracks & Specialties' }}
                            </span>
                            <span class="text-ink-secondary group-hover:text-primary transition shrink-0">{{ locale === 'ar' ? '←' : '→' }}</span>
                        </div>
                        <p class="text-xs sm:text-sm text-ink-secondary leading-relaxed">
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
                    class="group text-start rounded-[5px] border border-border bg-surface p-4 sm:p-5 hover:border-primary hover:bg-surface-subtle transition cursor-pointer flex flex-col justify-between gap-3.5 min-h-[120px]"
                >
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-base sm:text-lg font-bold text-primary-dark group-hover:text-primary transition">
                                {{ locale === 'ar' ? 'المواد الدراسية' : 'Subjects' }}
                            </span>
                            <span class="text-ink-secondary group-hover:text-primary transition shrink-0">{{ locale === 'ar' ? '←' : '→' }}</span>
                        </div>
                        <p class="text-xs sm:text-sm text-ink-secondary leading-relaxed">
                            {{ locale === 'ar' ? 'قائمة المواد الرئيسية التي تُضاف إلى الصفوف' : 'Master list of subjects assigned to curricula' }}
                        </p>
                    </div>
                    <div>
                        <AppBadge variant="primary">{{ subjects.length }} {{ locale === 'ar' ? 'مواد' : 'subjects' }}</AppBadge>
                    </div>
                </button>

                <button
                    type="button"
                    @click="openSection('taxonomies')"
                    class="group text-start rounded-[5px] border border-border bg-surface p-4 sm:p-5 hover:border-primary hover:bg-surface-subtle transition cursor-pointer flex flex-col justify-between gap-3.5 min-h-[120px]"
                >
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-base sm:text-lg font-bold text-primary-dark group-hover:text-primary transition">
                                {{ locale === 'ar' ? 'أنواع الملفات والأسئلة ومستويات الصعوبة' : 'Content Types, Questions & Difficulty' }}
                            </span>
                            <span class="text-ink-secondary group-hover:text-primary transition shrink-0">{{ locale === 'ar' ? '←' : '→' }}</span>
                        </div>
                        <p class="text-xs sm:text-sm text-ink-secondary leading-relaxed">
                            {{ locale === 'ar' ? 'تحضير، ورقة عمل، اختبار، اختيار متعدد، سهل / متوسط / صعب' : 'Worksheets, exams, question types, difficulty levels' }}
                        </p>
                    </div>
                    <div>
                        <AppBadge variant="primary">{{ totalTaxonomiesCount }} {{ locale === 'ar' ? 'عناصر' : 'items' }}</AppBadge>
                    </div>
                </button>
            </div>
        </template>

        <!-- ==================== SECTION 1: STAGES -> GRADES ==================== -->
        <template v-else-if="activeSection === 'stages'">
            <!-- LEVEL 1A: STAGES CARDS -->
            <template v-if="!selectedStage">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                    <h2 class="text-base font-bold text-primary-dark">
                        {{ locale === 'ar' ? 'اختر المرحلة التعليمية' : 'Select Educational Stage' }}
                    </h2>
                    <AppButton size="sm" variant="primary" class="w-full sm:w-auto min-h-[42px] sm:min-h-0" @click="showAddForm = !showAddForm">
                        {{ showAddForm ? (locale === 'ar' ? 'إغلاق النموذج' : 'Close Form') : (locale === 'ar' ? '+ إضافة مرحلة' : '+ Add Stage') }}
                    </AppButton>
                </div>

                <AppCard v-if="showAddForm" :title="locale === 'ar' ? 'إضافة مرحلة تعليمية جديدة' : 'Add Educational Stage'">
                    <form @submit.prevent="submitStage" class="space-y-3.5">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                            <AppInput v-model="stageForm.name_ar" dir="rtl" :label="locale === 'ar' ? 'اسم المرحلة (عربي)' : 'Stage Name (AR)'" placeholder="الابتدائية" :error="stageForm.errors.name_ar" required />
                            <AppInput v-model="stageForm.name_en" dir="ltr" :label="locale === 'ar' ? 'الاسم (إنجليزي — اختياري)' : 'Stage Name (EN — optional)'" placeholder="Primary" :error="stageForm.errors.name_en" />
                            <AppInput v-model="stageForm.sort_order" type="number" dir="ltr" :label="locale === 'ar' ? 'ترتيب العرض' : 'Sort Order'" :error="stageForm.errors.sort_order" />
                        </div>
                        <label class="flex items-center gap-3 min-h-[44px] px-3.5 py-2.5 rounded-[5px] border border-border bg-canvas text-sm text-ink cursor-pointer">
                            <input type="checkbox" v-model="stageForm.has_tracks" class="w-4 h-4 rounded-[5px] border-border shrink-0" />
                            <span>{{ locale === 'ar' ? 'هذه المرحلة تدعم المسارات والتخصصات (مثل المرحلة الثانوية)' : 'This stage supports tracks & specialties' }}</span>
                        </label>
                        <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                            <AppButton type="submit" variant="primary" :disabled="stageForm.processing" class="w-full sm:w-auto min-h-[42px]">{{ locale === 'ar' ? 'حفظ المرحلة' : 'Save Stage' }}</AppButton>
                            <AppButton type="button" variant="secondary" class="w-full sm:w-auto min-h-[42px]" @click="showAddForm = false">{{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}</AppButton>
                        </div>
                    </form>
                </AppCard>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5 sm:gap-4">
                    <div
                        v-for="stage in stages"
                        :key="stage.id"
                        class="rounded-[5px] border border-border bg-surface p-4 sm:p-5 hover:border-primary transition flex flex-col justify-between gap-3.5"
                    >
                        <button type="button" @click="openStage(stage.id)" class="w-full text-start space-y-1.5 cursor-pointer group min-h-[44px]">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-base sm:text-lg font-bold text-primary-dark group-hover:text-primary transition">{{ nameOf(stage) }}</span>
                                <span class="text-ink-secondary group-hover:text-primary transition shrink-0">{{ locale === 'ar' ? '←' : '→' }}</span>
                            </div>
                            <p class="text-xs sm:text-sm text-ink-secondary">{{ locale === 'ar' ? 'افتح لعرض وإدارة الصفوف التابعة' : 'Open to manage grades' }}</p>
                        </button>
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-border-subtle">
                            <div class="flex flex-wrap gap-1.5">
                                <AppBadge variant="primary">{{ stage.grades?.length || 0 }} {{ locale === 'ar' ? 'صفوف' : 'grades' }}</AppBadge>
                                <AppBadge v-if="stage.has_tracks" variant="accent">{{ locale === 'ar' ? 'مسارات' : 'Tracks' }}</AppBadge>
                            </div>
                            <button
                                type="button"
                                @click="confirmDelete(`/edu/stages/${stage.id}`, nameOf(stage), locale === 'ar' ? 'قد يؤثر حذف المرحلة على الصفوف والمواد المرتبطة بها.' : 'Deleting this stage may affect linked grades and curricula.')"
                                class="min-h-[38px] px-3 rounded-[5px] border border-danger/30 bg-danger-soft/40 text-xs font-medium text-danger hover:bg-danger-soft transition inline-flex items-center gap-1.5 cursor-pointer"
                            >
                                <Trash2 class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                                <span>{{ locale === 'ar' ? 'حذف' : 'Delete' }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </template>

            <!-- LEVEL 1B: GRADES CARDS FOR SELECTED STAGE -->
            <template v-else>
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                    <h2 class="text-base font-bold text-primary-dark">
                        {{ locale === 'ar' ? `صفوف مرحلة ${nameOf(selectedStage)}` : `${nameOf(selectedStage)} Grades` }}
                    </h2>
                    <AppButton size="sm" variant="primary" class="w-full sm:w-auto min-h-[42px] sm:min-h-0" @click="showAddForm = !showAddForm">
                        {{ showAddForm ? (locale === 'ar' ? 'إغلاق النموذج' : 'Close Form') : (locale === 'ar' ? '+ إضافة صف' : '+ Add Grade') }}
                    </AppButton>
                </div>

                <AppCard v-if="showAddForm" :title="locale === 'ar' ? `إضافة صف دراسي جديد لمرحلة ${nameOf(selectedStage)}` : `Add Grade to ${nameOf(selectedStage)}`">
                    <form @submit.prevent="submitGrade" class="space-y-3.5">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                            <AppInput v-model="gradeForm.name_ar" dir="rtl" :label="locale === 'ar' ? 'اسم الصف (عربي)' : 'Grade Name (AR)'" placeholder="السادس الابتدائي" :error="gradeForm.errors.name_ar" required />
                            <AppInput v-model="gradeForm.name_en" dir="ltr" :label="locale === 'ar' ? 'الاسم (إنجليزي — اختياري)' : 'Grade Name (EN — optional)'" placeholder="Grade 6" :error="gradeForm.errors.name_en" />
                            <AppInput v-model="gradeForm.sort_order" type="number" dir="ltr" :label="locale === 'ar' ? 'ترتيب العرض (رقم)' : 'Sort Order'" :error="gradeForm.errors.sort_order" />
                        </div>
                        <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                            <AppButton type="submit" variant="primary" :disabled="gradeForm.processing" class="w-full sm:w-auto min-h-[42px]">{{ locale === 'ar' ? 'حفظ الصف' : 'Save Grade' }}</AppButton>
                            <AppButton type="button" variant="secondary" class="w-full sm:w-auto min-h-[42px]" @click="showAddForm = false">{{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}</AppButton>
                        </div>
                    </form>
                </AppCard>

                <div v-if="selectedStage.grades?.length" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5 sm:gap-4">
                    <div
                        v-for="grade in selectedStage.grades"
                        :key="grade.id"
                        class="rounded-[5px] border border-border bg-surface p-4 sm:p-5 flex flex-col justify-between gap-3"
                    >
                        <div>
                            <div class="font-bold text-base text-ink">{{ nameOf(grade) }}</div>
                            <div v-if="grade.name_en && locale === 'ar'" class="text-xs text-ink-secondary mt-0.5" dir="ltr">{{ grade.name_en }}</div>
                        </div>
                        <div class="flex items-center justify-between gap-2 pt-2.5 border-t border-border-subtle">
                            <span class="text-xs text-ink-muted">{{ locale === 'ar' ? `الترتيب: ${grade.sort_order ?? 0}` : `Order: ${grade.sort_order ?? 0}` }}</span>
                            <button
                                type="button"
                                @click="confirmDelete(`/edu/grades/${grade.id}`, nameOf(grade), locale === 'ar' ? 'قد يؤثر حذف الصف على المواد والملفات المرتبطة به.' : 'Deleting this grade may affect linked curricula and content.')"
                                class="min-h-[38px] px-3 rounded-[5px] border border-danger/30 bg-danger-soft/40 text-xs font-medium text-danger hover:bg-danger-soft transition inline-flex items-center gap-1.5 cursor-pointer"
                            >
                                <Trash2 class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                                <span>{{ locale === 'ar' ? 'حذف' : 'Delete' }}</span>
                            </button>
                        </div>
                    </div>
                </div>
                <AppCard v-else>
                    <p class="text-sm text-ink-secondary py-6 text-center">{{ locale === 'ar' ? 'لا توجد صفوف لهذه المرحلة بعد.' : 'No grades added yet.' }}</p>
                </AppCard>
            </template>
        </template>

        <!-- ==================== SECTION 2: TRACKS CARDS ==================== -->
        <template v-else-if="activeSection === 'tracks'">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                <h2 class="text-base font-bold text-primary-dark">
                    {{ locale === 'ar' ? 'المسارات والتخصصات' : 'Tracks & Specialties' }}
                </h2>
                <AppButton size="sm" variant="primary" class="w-full sm:w-auto min-h-[42px] sm:min-h-0" @click="showAddForm = !showAddForm">
                    {{ showAddForm ? (locale === 'ar' ? 'إغلاق النموذج' : 'Close Form') : (locale === 'ar' ? '+ إضافة مسار' : '+ Add Track') }}
                </AppButton>
            </div>

            <AppCard v-if="showAddForm" :title="locale === 'ar' ? 'إضافة مسار جديد' : 'Add Track'">
                <form @submit.prevent="submitTrack" class="space-y-3.5">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                        <div class="space-y-1.5">
                            <label for="track-stage-select" class="block text-sm font-medium text-ink">{{ locale === 'ar' ? 'المرحلة المرتبطة' : 'Linked Stage' }}</label>
                            <select
                                id="track-stage-select"
                                v-model="trackForm.educational_stage_id"
                                class="w-full min-h-[42px] rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                            >
                                <option value="">{{ locale === 'ar' ? 'عام' : 'General' }}</option>
                                <option v-for="s in stages" :key="s.id" :value="s.id">{{ nameOf(s) }}</option>
                            </select>
                        </div>
                        <AppInput v-model="trackForm.name_ar" dir="rtl" :label="locale === 'ar' ? 'اسم المسار (عربي)' : 'Track Name (AR)'" placeholder="المسار العام" :error="trackForm.errors.name_ar" required />
                        <AppInput v-model="trackForm.name_en" dir="ltr" :label="locale === 'ar' ? 'الاسم (إنجليزي — اختياري)' : 'Track Name (EN — optional)'" placeholder="General Track" :error="trackForm.errors.name_en" />
                    </div>
                    <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                        <AppButton type="submit" variant="primary" :disabled="trackForm.processing" class="w-full sm:w-auto min-h-[42px]">{{ locale === 'ar' ? 'حفظ المسار' : 'Save Track' }}</AppButton>
                        <AppButton type="button" variant="secondary" class="w-full sm:w-auto min-h-[42px]" @click="showAddForm = false">{{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}</AppButton>
                    </div>
                </form>
            </AppCard>

            <div v-if="tracks.length" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5 sm:gap-4">
                <div
                    v-for="track in tracks"
                    :key="track.id"
                    class="rounded-[5px] border border-border bg-surface p-4 sm:p-5 flex flex-col justify-between gap-3"
                >
                    <div>
                        <div class="font-bold text-base text-ink">{{ nameOf(track) }}</div>
                        <div v-if="track.name_en && locale === 'ar'" class="text-xs text-ink-secondary mt-0.5" dir="ltr">{{ track.name_en }}</div>
                    </div>
                    <div class="flex items-center justify-between gap-2 pt-2.5 border-t border-border-subtle">
                        <AppBadge v-if="track.stage" variant="primary">{{ nameOf(track.stage) }}</AppBadge>
                        <span v-else class="text-xs text-ink-secondary">{{ locale === 'ar' ? 'عام' : 'General' }}</span>
                        <button
                            type="button"
                            @click="confirmDelete(`/edu/tracks/${track.id}`, nameOf(track), locale === 'ar' ? 'قد يؤثر حذف المسار على المواد المرتبطة به.' : 'Deleting this track may affect linked curricula.')"
                            class="min-h-[38px] px-3 rounded-[5px] border border-danger/30 bg-danger-soft/40 text-xs font-medium text-danger hover:bg-danger-soft transition inline-flex items-center gap-1.5 cursor-pointer"
                        >
                            <Trash2 class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                            <span>{{ locale === 'ar' ? 'حذف' : 'Delete' }}</span>
                        </button>
                    </div>
                </div>
            </div>
            <AppCard v-else>
                <p class="text-sm text-ink-secondary py-6 text-center">{{ locale === 'ar' ? 'لا توجد مسارات مضافة بعد.' : 'No tracks added yet.' }}</p>
            </AppCard>
        </template>

        <!-- ==================== SECTION 3: SUBJECTS CARDS ==================== -->
        <template v-else-if="activeSection === 'subjects'">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                <h2 class="text-base font-bold text-primary-dark">
                    {{ locale === 'ar' ? 'المواد الدراسية' : 'Subjects' }}
                </h2>
                <AppButton size="sm" variant="primary" class="w-full sm:w-auto min-h-[42px] sm:min-h-0" @click="showAddForm = !showAddForm">
                    {{ showAddForm ? (locale === 'ar' ? 'إغلاق النموذج' : 'Close Form') : (locale === 'ar' ? '+ إضافة مادة' : '+ Add Subject') }}
                </AppButton>
            </div>

            <AppCard v-if="showAddForm" :title="locale === 'ar' ? 'إضافة مادة دراسية جديدة' : 'Add Subject'">
                <form @submit.prevent="submitSubject" class="space-y-3.5">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                        <AppInput v-model="subjectForm.code" dir="ltr" :label="locale === 'ar' ? 'الرمز (اختياري)' : 'Code (optional)'" placeholder="CS101" :error="subjectForm.errors.code" />
                        <AppInput v-model="subjectForm.name_ar" dir="rtl" :label="locale === 'ar' ? 'اسم المادة (عربي)' : 'Subject Name (AR)'" placeholder="المهارات الرقمية" :error="subjectForm.errors.name_ar" required />
                        <AppInput v-model="subjectForm.name_en" dir="ltr" :label="locale === 'ar' ? 'الاسم (إنجليزي — اختياري)' : 'Subject Name (EN — optional)'" placeholder="Digital Skills" :error="subjectForm.errors.name_en" />
                    </div>
                    <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                        <AppButton type="submit" variant="primary" :disabled="subjectForm.processing" class="w-full sm:w-auto min-h-[42px]">{{ locale === 'ar' ? 'حفظ المادة' : 'Save Subject' }}</AppButton>
                        <AppButton type="button" variant="secondary" class="w-full sm:w-auto min-h-[42px]" @click="showAddForm = false">{{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}</AppButton>
                    </div>
                </form>
            </AppCard>

            <div v-if="subjects.length" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5 sm:gap-4">
                <div
                    v-for="sub in subjects"
                    :key="sub.id"
                    class="rounded-[5px] border border-border bg-surface p-4 sm:p-5 flex flex-col justify-between gap-3"
                >
                    <div>
                        <div class="font-bold text-base text-ink">{{ nameOf(sub) }}</div>
                        <div v-if="sub.name_en && locale === 'ar'" class="text-xs text-ink-secondary mt-0.5" dir="ltr">{{ sub.name_en }}</div>
                    </div>
                    <div class="flex items-center justify-between gap-2 pt-2.5 border-t border-border-subtle">
                        <AppBadge v-if="sub.code" variant="primary">{{ sub.code }}</AppBadge>
                        <span v-else class="text-xs text-ink-muted">—</span>
                        <button
                            type="button"
                            @click="confirmDelete(`/edu/subjects/${sub.id}`, nameOf(sub), locale === 'ar' ? 'قد يؤثر حذف المادة على الوحدات والدروس المرتبطة بها.' : 'Deleting this subject may affect linked curricula.')"
                            class="min-h-[38px] px-3 rounded-[5px] border border-danger/30 bg-danger-soft/40 text-xs font-medium text-danger hover:bg-danger-soft transition inline-flex items-center gap-1.5 cursor-pointer"
                        >
                            <Trash2 class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                            <span>{{ locale === 'ar' ? 'حذف' : 'Delete' }}</span>
                        </button>
                    </div>
                </div>
            </div>
            <AppCard v-else>
                <p class="text-sm text-ink-secondary py-6 text-center">{{ locale === 'ar' ? 'لا توجد مواد دراسية بعد.' : 'No subjects added yet.' }}</p>
            </AppCard>
        </template>

        <!-- ==================== SECTION 4: TAXONOMIES (3 CARDS -> ITEMS) ==================== -->
        <template v-else-if="activeSection === 'taxonomies'">
            <template v-if="!selectedTaxonomy">
                <h2 class="text-base font-bold text-primary-dark">
                    {{ locale === 'ar' ? 'اختر القائمة' : 'Select Taxonomy Type' }}
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5 sm:gap-4">
                    <button
                        type="button"
                        @click="openTaxonomy('content_type')"
                        class="group text-start rounded-[5px] border border-border bg-surface p-4 sm:p-5 hover:border-primary hover:bg-surface-subtle transition cursor-pointer flex flex-col justify-between gap-3.5"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-base sm:text-lg font-bold text-primary-dark group-hover:text-primary transition">{{ locale === 'ar' ? 'أنواع الملفات' : 'Content Types' }}</span>
                            <span class="text-ink-secondary group-hover:text-primary transition shrink-0">{{ locale === 'ar' ? '←' : '→' }}</span>
                        </div>
                        <div><AppBadge variant="primary">{{ contentTypes.length }} {{ locale === 'ar' ? 'أنواع' : 'items' }}</AppBadge></div>
                    </button>

                    <button
                        type="button"
                        @click="openTaxonomy('question_type')"
                        class="group text-start rounded-[5px] border border-border bg-surface p-4 sm:p-5 hover:border-primary hover:bg-surface-subtle transition cursor-pointer flex flex-col justify-between gap-3.5"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-base sm:text-lg font-bold text-primary-dark group-hover:text-primary transition">{{ locale === 'ar' ? 'أنواع الأسئلة' : 'Question Types' }}</span>
                            <span class="text-ink-secondary group-hover:text-primary transition shrink-0">{{ locale === 'ar' ? '←' : '→' }}</span>
                        </div>
                        <div><AppBadge variant="primary">{{ questionTypes.length }} {{ locale === 'ar' ? 'أنواع' : 'items' }}</AppBadge></div>
                    </button>

                    <button
                        type="button"
                        @click="openTaxonomy('difficulty_level')"
                        class="group text-start rounded-[5px] border border-border bg-surface p-4 sm:p-5 hover:border-primary hover:bg-surface-subtle transition cursor-pointer flex flex-col justify-between gap-3.5"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-base sm:text-lg font-bold text-primary-dark group-hover:text-primary transition">{{ locale === 'ar' ? 'مستويات الصعوبة' : 'Difficulty Levels' }}</span>
                            <span class="text-ink-secondary group-hover:text-primary transition shrink-0">{{ locale === 'ar' ? '←' : '→' }}</span>
                        </div>
                        <div><AppBadge variant="primary">{{ difficultyLevels.length }} {{ locale === 'ar' ? 'مستويات' : 'items' }}</AppBadge></div>
                    </button>
                </div>
            </template>

            <template v-else-if="taxonomyMeta">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                    <h2 class="text-base font-bold text-primary-dark">{{ taxonomyMeta.label }}</h2>
                    <AppButton size="sm" variant="primary" class="w-full sm:w-auto min-h-[42px] sm:min-h-0" @click="showAddForm = !showAddForm">
                        {{ showAddForm ? (locale === 'ar' ? 'إغلاق النموذج' : 'Close Form') : (locale === 'ar' ? '+ إضافة جديد' : '+ Add Item') }}
                    </AppButton>
                </div>

                <AppCard v-if="showAddForm" :title="locale === 'ar' ? `إضافة إلى ${taxonomyMeta.label}` : `Add to ${taxonomyMeta.label}`">
                    <form @submit.prevent="submitTaxonomy" class="space-y-3.5">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                            <AppInput v-model="taxonomyForm.name_ar" dir="rtl" :label="locale === 'ar' ? 'الاسم (عربي)' : 'Name (AR)'" :placeholder="taxonomyMeta.placeholder" :error="taxonomyForm.errors.name_ar" required />
                            <AppInput v-model="taxonomyForm.name_en" dir="ltr" :label="locale === 'ar' ? 'الاسم (إنجليزي — اختياري)' : 'Name (EN — optional)'" :error="taxonomyForm.errors.name_en" />
                        </div>
                        <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                            <AppButton type="submit" variant="primary" :disabled="taxonomyForm.processing" class="w-full sm:w-auto min-h-[42px]">{{ locale === 'ar' ? 'حفظ' : 'Save' }}</AppButton>
                            <AppButton type="button" variant="secondary" class="w-full sm:w-auto min-h-[42px]" @click="showAddForm = false">{{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}</AppButton>
                        </div>
                    </form>
                </AppCard>

                <div v-if="taxonomyMeta.items.length" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5 sm:gap-4">
                    <div
                        v-for="item in taxonomyMeta.items"
                        :key="item.id"
                        class="rounded-[5px] border border-border bg-surface p-4 sm:p-5 flex flex-col justify-between gap-3"
                    >
                        <div>
                            <div class="font-bold text-base text-ink">{{ nameOf(item) }}</div>
                            <div v-if="item.name_en && locale === 'ar'" class="text-xs text-ink-secondary mt-0.5" dir="ltr">{{ item.name_en }}</div>
                        </div>
                        <div class="flex justify-end pt-2.5 border-t border-border-subtle">
                            <button
                                type="button"
                                @click="confirmDelete(`/edu/taxonomy/${selectedTaxonomy}/${item.id}`, nameOf(item), locale === 'ar' ? 'سيتم إزالة هذا التصنيف من القائمة.' : 'This item will be removed from the taxonomy list.')"
                                class="min-h-[38px] px-3 rounded-[5px] border border-danger/30 bg-danger-soft/40 text-xs font-medium text-danger hover:bg-danger-soft transition inline-flex items-center gap-1.5 cursor-pointer"
                            >
                                <Trash2 class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                                <span>{{ locale === 'ar' ? 'حذف' : 'Delete' }}</span>
                            </button>
                        </div>
                    </div>
                </div>
                <AppCard v-else>
                    <p class="text-sm text-ink-secondary py-6 text-center">{{ locale === 'ar' ? 'لا توجد عناصر مضافة بعد.' : 'No items added yet.' }}</p>
                </AppCard>
            </template>
        </template>
    </AppLayout>
</template>
