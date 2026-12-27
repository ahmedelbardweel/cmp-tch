<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppTextarea from '../../Components/UI/AppTextarea.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import UploadProgressBar from '../../Components/UI/UploadProgressBar.vue';
import { r2ErrorMessage, uploadDirectToR2 } from '../../utils/r2DirectUpload';

const props = defineProps({
    item: Object,
    prefill: { type: Object, default: () => ({}) },
    years: Array,
    stages: Array,
    contentTypes: Array,
    questionTypes: Array,
    difficultyLevels: Array,
});

const page = usePage();
const { locale } = useLocale();
const canReview = computed(() => (page.props.auth?.user?.permissions || []).includes('content.review'));

const defaultYearId =
    props.item?.academic_year_id ||
    props.prefill?.academic_year_id ||
    props.years?.find((y) => y.is_current)?.id ||
    props.years?.[0]?.id ||
    '';

const form = useForm({
    _method: props.item ? 'PUT' : 'POST',
    academic_year_id: defaultYearId,
    educational_stage_id: props.item?.educational_stage_id || props.prefill?.educational_stage_id || '',
    grade_id: props.item?.grade_id || props.prefill?.grade_id || '',
    academic_track_id: props.item?.academic_track_id || props.prefill?.academic_track_id || '',
    semester_id: props.item?.semester_id || props.prefill?.semester_id || '',
    subject_id: props.item?.subject_id || props.prefill?.subject_id || '',
    curriculum_unit_id: props.item?.curriculum_unit_id || props.prefill?.curriculum_unit_id || '',
    curriculum_lesson_id: props.item?.curriculum_lesson_id || props.prefill?.curriculum_lesson_id || '',
    content_type_id: props.item?.content_type_id || props.prefill?.content_type_id || '',
    question_type_id: props.item?.question_type_id || '',
    difficulty_level_id: props.item?.difficulty_level_id || '',
    title: props.item?.title || '',
    description: props.item?.description || '',
    status: props.item?.status || 'draft',
    attachments: [],
});

const cascade = reactive({
    semesters: [],
    grades: [],
    tracks: [],
    subjects: [],
    units: [],
    lessons: [],
});

const loadingCascade = ref(false);

const fetchCascade = async () => {
    loadingCascade.value = true;
    try {
        const params = new URLSearchParams();
        if (form.academic_year_id) params.set('academic_year_id', form.academic_year_id);
        if (form.educational_stage_id) params.set('educational_stage_id', form.educational_stage_id);
        if (form.grade_id) params.set('grade_id', form.grade_id);
        if (form.academic_track_id) params.set('academic_track_id', form.academic_track_id);
        if (form.semester_id) params.set('semester_id', form.semester_id);
        if (form.subject_id) params.set('subject_id', form.subject_id);
        if (form.curriculum_unit_id) params.set('curriculum_unit_id', form.curriculum_unit_id);

        const res = await fetch(`/edu/cascade/options?${params.toString()}`, {
            headers: { Accept: 'application/json' },
        });
        if (res.ok) {
            const data = await res.json();
            cascade.semesters = data.semesters || [];
            cascade.grades = data.grades || [];
            cascade.tracks = data.tracks || [];
            cascade.subjects = data.subjects || [];
            cascade.units = data.units || [];
            cascade.lessons = data.lessons || [];
        }
    } finally {
        loadingCascade.value = false;
    }
};

const onYearChange = () => {
    form.semester_id = '';
    form.subject_id = '';
    form.curriculum_unit_id = '';
    form.curriculum_lesson_id = '';
    fetchCascade();
};

const onStageChange = () => {
    form.grade_id = '';
    form.academic_track_id = '';
    form.subject_id = '';
    form.curriculum_unit_id = '';
    form.curriculum_lesson_id = '';
    fetchCascade();
};

const onGradeOrTrackOrSemesterChange = () => {
    form.subject_id = '';
    form.curriculum_unit_id = '';
    form.curriculum_lesson_id = '';
    fetchCascade();
};

const onSubjectChange = () => {
    form.curriculum_unit_id = '';
    form.curriculum_lesson_id = '';
    fetchCascade();
};

const onUnitChange = () => {
    form.curriculum_lesson_id = '';
    fetchCascade();
};

const onFilesSelected = (event) => {
    form.attachments = Array.from(event.target.files || []);
};

const uploading = ref(false);
const uploadProgress = ref(null);
const uploadError = ref('');

const submit = async (targetStatus = null) => {
    if (uploading.value || form.processing) return;
    if (targetStatus) {
        form.status = targetStatus;
    }

    // Send files straight to R2 when it is connected; otherwise they go through the server
    const viaServer = [];
    const viaR2 = [];
    uploadError.value = '';
    uploading.value = form.attachments.length > 0;
    try {
        for (const file of form.attachments) {
            const res = await uploadDirectToR2(file, 'content-attachments', (p) => {
                uploadProgress.value = p;
            });
            if (res.usedR2) {
                viaR2.push({ key: res.key, name: res.filename, size: file.size });
            } else {
                viaServer.push(file);
            }
        }
    } catch {
        uploadError.value = r2ErrorMessage(locale.value);
        return;
    } finally {
        uploading.value = false;
        uploadProgress.value = null;
    }

    const url = props.item ? `/content/${props.item.id}` : '/content';
    form.transform((data) => ({ ...data, attachments: viaServer, r2_attachments: viaR2 })).post(url, {
        forceFormData: true,
    });
};

const nameOf = (obj, arKey = 'name_ar', enKey = 'name_en') => {
    if (!obj) return '';
    return locale.value === 'ar' ? obj[arKey] : (obj[enKey] || obj[arKey]);
};

const hasFilledClassification = computed(() =>
    Boolean(
        form.academic_year_id &&
            form.semester_id &&
            form.educational_stage_id &&
            form.grade_id &&
            form.subject_id &&
            form.content_type_id,
    ),
);

const showClassificationFields = ref(!hasFilledClassification.value);

const selectedSummary = computed(() => {
    const parts = [];
    const y = (props.years || []).find((i) => String(i.id) === String(form.academic_year_id));
    if (y) parts.push(nameOf(y));
    const sem = (cascade.semesters || []).find((i) => String(i.id) === String(form.semester_id));
    if (sem) parts.push(nameOf(sem));
    const st = (props.stages || []).find((i) => String(i.id) === String(form.educational_stage_id));
    if (st) parts.push(nameOf(st));
    const g = (cascade.grades || []).find((i) => String(i.id) === String(form.grade_id));
    if (g) parts.push(nameOf(g));
    const sub = (cascade.subjects || []).find((i) => String(i.id) === String(form.subject_id));
    if (sub) parts.push(nameOf(sub));
    const u = (cascade.units || []).find((i) => String(i.id) === String(form.curriculum_unit_id));
    if (u) parts.push(nameOf(u, 'title_ar', 'title_en'));
    const l = (cascade.lessons || []).find((i) => String(i.id) === String(form.curriculum_lesson_id));
    if (l) parts.push(nameOf(l, 'title_ar', 'title_en'));
    const ct = (props.contentTypes || []).find((i) => String(i.id) === String(form.content_type_id));
    if (ct) parts.push(nameOf(ct));
    return parts;
});

onMounted(() => {
    fetchCascade();
});
</script>

<template>
    <Head :title="item ? (locale === 'ar' ? 'تعديل المحتوى' : 'Edit Content') : (locale === 'ar' ? 'إضافة محتوى جديد' : 'Add New Content')" />

    <AppLayout :title="item ? (locale === 'ar' ? 'تعديل المحتوى' : 'Edit Content') : (locale === 'ar' ? 'إضافة محتوى جديد' : 'Add New Content')">
        <template #actions>
            <Link href="/content">
                <AppButton variant="secondary" size="sm">
                    {{ locale === 'ar' ? 'العودة لقائمة المحتوى' : 'Back to Content List' }}
                </AppButton>
            </Link>
        </template>

        <form @submit.prevent="submit()" class="space-y-5">
            <!-- Collapsible Smart Cascading Classification -->
            <section class="bg-surface border border-border rounded-[5px]">
                <button
                    type="button"
                    @click="showClassificationFields = !showClassificationFields"
                    :aria-expanded="showClassificationFields"
                    class="w-full px-5 py-4 flex items-center justify-between gap-4 text-start cursor-pointer hover:bg-surface-subtle/60 transition rounded-[5px]"
                >
                    <div class="space-y-1.5 min-w-0">
                        <div class="flex items-center gap-2">
                            <h2 class="text-base font-semibold text-ink">
                                {{ locale === 'ar' ? 'التصنيف الذكي للمنهج' : 'Smart Curriculum Classification' }}
                            </h2>
                            <AppBadge v-if="loadingCascade" variant="accent">
                                {{ locale === 'ar' ? 'جاري التحديث...' : 'Updating...' }}
                            </AppBadge>
                        </div>
                        <div v-if="!showClassificationFields && selectedSummary.length" class="flex flex-wrap items-center gap-1.5">
                            <AppBadge
                                v-for="(label, idx) in selectedSummary"
                                :key="idx"
                                :variant="idx === selectedSummary.length - 1 ? 'accent' : 'primary'"
                            >
                                {{ label }}
                            </AppBadge>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0 text-xs font-medium text-ink-secondary">
                        <span>
                            {{ showClassificationFields
                                ? (locale === 'ar' ? 'إغلاق' : 'Collapse')
                                : (locale === 'ar' ? 'تغيير التصنيف' : 'Edit') }}
                        </span>
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 20 20"
                            fill="currentColor"
                            :class="['w-4 h-4 transition-transform duration-200', showClassificationFields ? 'rotate-180' : '']"
                        >
                            <path
                                fill-rule="evenodd"
                                d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z"
                                clip-rule="evenodd"
                            />
                        </svg>
                    </div>
                </button>

                <div v-show="showClassificationFields" class="px-5 pb-5 pt-4 border-t border-border-subtle">

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <!-- Academic Year -->
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-ink">
                            {{ locale === 'ar' ? 'العام الدراسي' : 'Academic Year' }} <span class="text-danger">*</span>
                        </label>
                        <select
                            v-model="form.academic_year_id"
                            @change="onYearChange"
                            required
                            class="w-full rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                        >
                            <option value="">{{ locale === 'ar' ? 'اختر العام الدراسي...' : 'Select year...' }}</option>
                            <option v-for="y in years" :key="y.id" :value="y.id">{{ nameOf(y) }}</option>
                        </select>
                        <p v-if="form.errors.academic_year_id" class="text-xs text-danger">{{ form.errors.academic_year_id }}</p>
                    </div>

                    <!-- Stage -->
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-ink">
                            {{ locale === 'ar' ? 'المرحلة التعليمية' : 'Educational Stage' }} <span class="text-danger">*</span>
                        </label>
                        <select
                            v-model="form.educational_stage_id"
                            @change="onStageChange"
                            required
                            class="w-full rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                        >
                            <option value="">{{ locale === 'ar' ? 'اختر المرحلة...' : 'Select stage...' }}</option>
                            <option v-for="s in stages" :key="s.id" :value="s.id">{{ nameOf(s) }}</option>
                        </select>
                        <p v-if="form.errors.educational_stage_id" class="text-xs text-danger">{{ form.errors.educational_stage_id }}</p>
                    </div>

                    <!-- Grade (filtered by Stage) -->
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-ink">
                            {{ locale === 'ar' ? 'الصف الدراسي' : 'Grade' }} <span class="text-danger">*</span>
                        </label>
                        <select
                            v-model="form.grade_id"
                            @change="onGradeOrTrackOrSemesterChange"
                            :disabled="!cascade.grades.length"
                            required
                            class="w-full rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary disabled:opacity-60"
                        >
                            <option value="">{{ locale === 'ar' ? 'اختر الصف...' : 'Select grade...' }}</option>
                            <option v-for="g in cascade.grades" :key="g.id" :value="g.id">{{ nameOf(g) }}</option>
                        </select>
                        <p v-if="form.errors.grade_id" class="text-xs text-danger">{{ form.errors.grade_id }}</p>
                    </div>

                    <!-- Track (only when stage has tracks) -->
                    <div v-if="cascade.tracks.length" class="space-y-1.5">
                        <label class="block text-sm font-medium text-ink">
                            {{ locale === 'ar' ? 'المسار الثانوي' : 'Secondary Track' }}
                        </label>
                        <select
                            v-model="form.academic_track_id"
                            @change="onGradeOrTrackOrSemesterChange"
                            class="w-full rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                        >
                            <option value="">{{ locale === 'ar' ? 'الكل / عام' : 'All / General' }}</option>
                            <option v-for="t in cascade.tracks" :key="t.id" :value="t.id">{{ nameOf(t) }}</option>
                        </select>
                    </div>

                    <!-- Semester (filtered by Year) -->
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-ink">
                            {{ locale === 'ar' ? 'الفصل الدراسي' : 'Semester' }} <span class="text-danger">*</span>
                        </label>
                        <select
                            v-model="form.semester_id"
                            @change="onGradeOrTrackOrSemesterChange"
                            :disabled="!cascade.semesters.length"
                            required
                            class="w-full rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary disabled:opacity-60"
                        >
                            <option value="">{{ locale === 'ar' ? 'اختر الفصل الدراسي...' : 'Select semester...' }}</option>
                            <option v-for="sem in cascade.semesters" :key="sem.id" :value="sem.id">{{ nameOf(sem) }}</option>
                        </select>
                        <p v-if="form.errors.semester_id" class="text-xs text-danger">{{ form.errors.semester_id }}</p>
                    </div>

                    <!-- Subject (filtered by Curriculum assignment) -->
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-ink">
                            {{ locale === 'ar' ? 'المادة الدراسية' : 'Subject' }} <span class="text-danger">*</span>
                        </label>
                        <select
                            v-model="form.subject_id"
                            @change="onSubjectChange"
                            :disabled="!cascade.subjects.length"
                            required
                            class="w-full rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary disabled:opacity-60"
                        >
                            <option value="">
                                {{ cascade.subjects.length
                                    ? (locale === 'ar' ? 'اختر المادة...' : 'Select subject...')
                                    : (locale === 'ar' ? 'لا توجد مواد مربوطة بهذا الصف' : 'No subjects linked to this selection') }}
                            </option>
                            <option v-for="sub in cascade.subjects" :key="sub.id" :value="sub.id">{{ nameOf(sub) }}</option>
                        </select>
                        <p v-if="form.errors.subject_id" class="text-xs text-danger">{{ form.errors.subject_id }}</p>
                    </div>

                    <!-- Unit (filtered by Curriculum) -->
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-ink">
                            {{ locale === 'ar' ? 'الوحدة الدراسية' : 'Unit' }}
                        </label>
                        <select
                            v-model="form.curriculum_unit_id"
                            @change="onUnitChange"
                            :disabled="!cascade.units.length"
                            class="w-full rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary disabled:opacity-60"
                        >
                            <option value="">{{ locale === 'ar' ? '— اختياري —' : '— Optional —' }}</option>
                            <option v-for="u in cascade.units" :key="u.id" :value="u.id">{{ nameOf(u, 'title_ar', 'title_en') }}</option>
                        </select>
                    </div>

                    <!-- Lesson (filtered by Unit) -->
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-ink">
                            {{ locale === 'ar' ? 'الدرس' : 'Lesson' }}
                        </label>
                        <select
                            v-model="form.curriculum_lesson_id"
                            :disabled="!cascade.lessons.length"
                            class="w-full rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary disabled:opacity-60"
                        >
                            <option value="">{{ locale === 'ar' ? '— اختياري —' : '— Optional —' }}</option>
                            <option v-for="l in cascade.lessons" :key="l.id" :value="l.id">{{ nameOf(l, 'title_ar', 'title_en') }}</option>
                        </select>
                    </div>

                    <!-- Content Type -->
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-ink">
                            {{ locale === 'ar' ? 'نوع المحتوى' : 'Content Type' }} <span class="text-danger">*</span>
                        </label>
                        <select
                            v-model="form.content_type_id"
                            required
                            class="w-full rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                        >
                            <option value="">{{ locale === 'ar' ? 'اختر نوع المحتوى...' : 'Select content type...' }}</option>
                            <option v-for="ct in contentTypes" :key="ct.id" :value="ct.id">{{ nameOf(ct) }}</option>
                        </select>
                        <p v-if="form.errors.content_type_id" class="text-xs text-danger">{{ form.errors.content_type_id }}</p>
                    </div>

                    <!-- Question Type (Optional) -->
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-ink">
                            {{ locale === 'ar' ? 'نوع الأسئلة (اختياري)' : 'Question Type (Optional)' }}
                        </label>
                        <select
                            v-model="form.question_type_id"
                            class="w-full rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                        >
                            <option value="">{{ locale === 'ar' ? '— اختياري —' : '— Optional —' }}</option>
                            <option v-for="qt in questionTypes" :key="qt.id" :value="qt.id">{{ nameOf(qt) }}</option>
                        </select>
                    </div>

                    <!-- Difficulty Level (Optional) -->
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-ink">
                            {{ locale === 'ar' ? 'مستوى الصعوبة (اختياري)' : 'Difficulty Level (Optional)' }}
                        </label>
                        <select
                            v-model="form.difficulty_level_id"
                            class="w-full rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                        >
                            <option value="">{{ locale === 'ar' ? '— اختياري —' : '— Optional —' }}</option>
                            <option v-for="dl in difficultyLevels" :key="dl.id" :value="dl.id">{{ nameOf(dl) }}</option>
                        </select>
                    </div>
                </div>
                </div>
            </section>

            <!-- Content Details & Attachments -->
            <AppCard :title="locale === 'ar' ? 'تفاصيل المحتوى والمرفقات' : 'Content Details & Attachments'">
                <div class="space-y-4">
                    <AppInput
                        v-model="form.title"
                        :label="locale === 'ar' ? 'عنوان المحتوى' : 'Content Title'"
                        :placeholder="locale === 'ar' ? 'مثال: ورقة عمل جمع الكسور المتشابهة' : 'e.g. Adding Fractions Worksheet'"
                        :error="form.errors.title"
                        required
                    />

                    <AppTextarea
                        v-model="form.description"
                        :label="locale === 'ar' ? 'وصف المحتوى' : 'Description'"
                        :placeholder="locale === 'ar' ? 'نبذة مختصرة عن المحتوى أو تعليمات المعلم...' : 'Brief description or teacher notes...'"
                        :rows="3"
                        :error="form.errors.description"
                    />

                    <!-- Optional Question Type & Difficulty when in lightweight mode -->
                    <div v-if="!showClassificationFields" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <label class="block text-sm font-medium text-ink">
                                {{ locale === 'ar' ? 'نوع الأسئلة (اختياري)' : 'Question Type (Optional)' }}
                            </label>
                            <select
                                v-model="form.question_type_id"
                                class="w-full rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                            >
                                <option value="">{{ locale === 'ar' ? '— اختياري —' : '— Optional —' }}</option>
                                <option v-for="qt in questionTypes" :key="qt.id" :value="qt.id">{{ nameOf(qt) }}</option>
                            </select>
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-sm font-medium text-ink">
                                {{ locale === 'ar' ? 'مستوى الصعوبة (اختياري)' : 'Difficulty Level (Optional)' }}
                            </label>
                            <select
                                v-model="form.difficulty_level_id"
                                class="w-full rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                            >
                                <option value="">{{ locale === 'ar' ? '— اختياري —' : '— Optional —' }}</option>
                                <option v-for="dl in difficultyLevels" :key="dl.id" :value="dl.id">{{ nameOf(dl) }}</option>
                            </select>
                        </div>
                    </div>

                    <!-- File Upload -->
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-ink">
                            {{ locale === 'ar' ? 'المرفقات المطلوبة (PDF / Word / PowerPoint)' : 'Attachments (PDF / Word / PowerPoint)' }}
                        </label>
                        <input
                            type="file"
                            multiple
                            accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.png,.jpg,.jpeg"
                            @change="onFilesSelected"
                            class="w-full rounded-[5px] border border-border bg-surface-subtle px-3.5 py-2.5 text-[16px] text-ink file:me-3 file:rounded-[5px] file:border-0 file:bg-primary file:px-3 file:py-1 file:text-xs file:font-medium file:text-white cursor-pointer"
                        />
                        <p v-if="form.attachments.length" class="text-xs text-ink-secondary">
                            {{ form.attachments.length }} {{ locale === 'ar' ? 'ملف جاهز للرفع' : 'file(s) selected' }}
                        </p>
                        <p v-if="uploadError || form.errors.attachments" class="text-xs text-danger">{{ uploadError || form.errors.attachments }}</p>
                        <UploadProgressBar :processing="uploading || (form.processing && form.attachments.length > 0)" :progress="uploadProgress || form.progress" />
                    </div>

                    <!-- Existing Attachments on Edit -->
                    <div v-if="item?.attachments?.length" class="space-y-1.5">
                        <p class="text-xs font-semibold text-ink-muted">
                            {{ locale === 'ar' ? 'المرفقات الحالية:' : 'Existing Attachments:' }}
                        </p>
                        <div class="flex flex-wrap gap-2">
                            <a
                                v-for="att in item.attachments"
                                :key="att.id"
                                :href="`/content/attachments/${att.id}/file`"
                                target="_blank"
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-[5px] border border-border bg-surface-subtle text-xs text-primary hover:underline"
                            >
                                <span class="uppercase font-semibold">{{ att.extension }}</span>
                                <span>{{ att.original_name }}</span>
                            </a>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-border-subtle">
                        <template v-if="!item">
                            <AppButton type="button" variant="secondary" :loading="uploading || form.processing" @click="submit('draft')">
                                {{ locale === 'ar' ? 'حفظ كمسودة' : 'Save as Draft' }}
                            </AppButton>
                            <AppButton type="button" variant="accent" :loading="uploading || form.processing" @click="submit('in_review')">
                                {{ locale === 'ar' ? 'إرسال للمراجعة' : 'Submit for Review' }}
                            </AppButton>
                            <AppButton v-if="canReview" type="button" variant="primary" :loading="uploading || form.processing" @click="submit('published')">
                                {{ locale === 'ar' ? 'حفظ ونشر مباشرة' : 'Save & Publish' }}
                            </AppButton>
                        </template>
                        <AppButton v-else type="submit" variant="primary" :loading="uploading || form.processing">
                            {{ locale === 'ar' ? 'حفظ التعديلات' : 'Update Content' }}
                        </AppButton>
                    </div>
                </div>
            </AppCard>
        </form>
    </AppLayout>
</template>
