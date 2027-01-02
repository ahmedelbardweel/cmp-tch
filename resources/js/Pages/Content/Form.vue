<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { ChevronDown } from 'lucide-vue-next';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppSelect from '../../Components/UI/AppSelect.vue';
import AppTextarea from '../../Components/UI/AppTextarea.vue';
import AddOption from '../../Components/UI/AddOption.vue';
import FileFacts from '../../Components/Content/FileFacts.vue';
import FileDrop from '../../Components/Content/FileDrop.vue';
import ActionBar from '../../Components/UI/ActionBar.vue';
import FormCard from '../../Components/Form/FormCard.vue';
import FormSection from '../../Components/Form/FormSection.vue';
import FormField from '../../Components/Form/FormField.vue';
import FormChoice from '../../Components/Form/FormChoice.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import UploadProgressBar from '../../Components/UI/UploadProgressBar.vue';
import { r2ErrorMessage, uploadDirectToR2 } from '../../utils/r2DirectUpload';
import { askConfirm } from '../../utils/confirm';

const props = defineProps({
    item: Object,
    prefill: { type: Object, default: () => ({}) },
    backUrl: { type: String, default: '/content' },
    from: String,
    years: Array,
    stages: Array,
    contentTypes: Array,
    questionTypes: Array,
    difficultyLevels: Array,
    allSubjects: Array,
    canWrite: Boolean,
    canSplit: Boolean,
    canSection: Boolean,
});

const page = usePage();
const { locale, t, nameOf } = useNames();
const can = (p) => (page.props.auth?.user?.permissions || []).includes(p);
const canReview = computed(() => can('content.review'));
const start = (key) => props.item?.[key] || props.prefill?.[key] || '';

const yesNo = (value) => (value === null || value === undefined ? '' : value ? '1' : '0');

const form = useForm({
    _method: props.item ? 'PUT' : 'POST',
    from: props.from || '',
    academic_year_id: start('academic_year_id') || props.years?.find((y) => y.is_current)?.id || props.years?.[0]?.id || '',
    educational_stage_id: start('educational_stage_id'),
    grade_id: start('grade_id'),
    academic_track_id: start('academic_track_id'),
    semester_id: start('semester_id'),
    subject_id: start('subject_id'),
    content_type_id: start('content_type_id'),
    question_type_id: start('question_type_id'),
    difficulty_level_id: start('difficulty_level_id'),
    title: props.item?.title || '',
    section: start('section'),
    description: props.item?.description || '',
    body: props.item?.body || '',
    // One wording for men and another for women
    two_versions: Boolean(props.item?.two_versions),
    body_female: props.item?.body_female || '',
    audiences: Object.fromEntries((props.item?.attachments || []).map((att) => [att.id, att.audience || ''])),
    // Empty follows the rule of the service
    free_access: yesNo(props.item?.free_access),
    for_students: yesNo(props.item?.for_students),
    status: '',
    attachments: [],
    attachments_female: [],
});

// With no choice made yet, the rule of the service is the answer shown
const service = computed(() => props.contentTypes.find((type) => type.id === Number(form.content_type_id)));
const freeAccess = computed({
    get: () => form.free_access || (service.value?.free_scope === 'all' ? '1' : '0'),
    set: (value) => { form.free_access = value; },
});
const forStudents = computed({
    get: () => form.for_students || (service.value?.for_students ? '1' : '0'),
    set: (value) => { form.for_students = value; },
});

// ---- Where the file goes
const cascade = reactive({ curriculum_id: null, semesters: [], grades: [], tracks: [], subjects: [] });
const cascadeKeys = ['academic_year_id', 'educational_stage_id', 'grade_id', 'academic_track_id', 'semester_id', 'subject_id'];
const loadedPlace = ref(false);
let request = 0;

const fetchCascade = async () => {
    const mine = ++request;
    const params = new URLSearchParams(cascadeKeys.filter((k) => form[k]).map((k) => [k, form[k]]));
    const res = await fetch(`/edu/cascade/options?${params}`, { headers: { Accept: 'application/json' } }).catch(() => null);
    // A slower answer to an earlier choice must not replace the latest one
    if (!res?.ok || mine !== request) return;
    Object.assign(cascade, await res.json());
    loadedPlace.value = true;
};

// Everything that depends on a choice is cleared when it changes
const dependents = {
    academic_year_id: ['semester_id', 'subject_id'],
    educational_stage_id: ['grade_id', 'academic_track_id', 'subject_id'],
    grade_id: ['subject_id'],
    academic_track_id: ['subject_id'],
    semester_id: ['subject_id'],
    subject_id: [],
};
const changed = (key) => {
    dependents[key].forEach((k) => { form[k] = ''; });
    fetchCascade();
};

// Added from inside a list: it is chosen, and what depends on it is asked again
const choose = (key, id) => {
    form[key] = id;
    changed(key);
};
const otherSubjects = computed(() => (props.allSubjects || []).filter((s) => !byId(cascade.subjects, s.id)).map((s) => s.name_ar));

const placeKnown = computed(() => Boolean(form.semester_id && form.grade_id && form.subject_id));
const editingPlace = ref(!placeKnown.value);
const byId = (list, id) => (list || []).find((x) => String(x.id) === String(id));
const placeText = computed(() =>
    [
        nameOf(byId(cascade.grades, form.grade_id)),
        nameOf(byId(cascade.subjects, form.subject_id)),
        nameOf(byId(cascade.tracks, form.academic_track_id)),
        nameOf(byId(cascade.semesters, form.semester_id)),
        nameOf(byId(props.years, form.academic_year_id)),
    ].filter(Boolean),
);
onMounted(fetchCascade);

// The sections this service already has here, offered while typing so the same name is not written twice
const sections = ref([]);
watch(() => [form.semester_id, form.grade_id, form.subject_id, form.content_type_id], async (place) => {
    sections.value = [];
    if (!props.canSection || !place.every(Boolean)) return;
    const [semester_id, grade_id, subject_id, content_type_id] = place;
    const res = await fetch(`/content/sections?${new URLSearchParams({ semester_id, grade_id, subject_id, content_type_id })}`, { headers: { Accept: 'application/json' } }).catch(() => null);
    // A slower answer to an earlier choice must not replace the latest one
    if (res?.ok && content_type_id === form.content_type_id && subject_id === form.subject_id) sections.value = await res.json();
}, { immediate: true });
const newSections = computed(() => sections.value.filter((name) => name !== form.section));

// ---- The file, or text written here
const kind = ref(props.item?.has_text && !props.item.attachments?.length ? 'text' : 'file');
const kinds = computed(() => [['file', t('رفع ملف', 'Upload a file')], ['text', t('كتابة نص أو أسئلة', 'Write text or questions')]]);
const versions = computed(() => [['attachments', t('نسخة المعلم', 'Version for men')], ['attachments_female', t('نسخة المعلمة', 'Version for women')]]);
const split = (on) => {
    form.two_versions = on;
    // What was here before is taken as the man's wording; the list beside each file changes it
    if (on && !Object.values(form.audiences).some(Boolean)) Object.keys(form.audiences).forEach((id) => { form.audiences[id] = 'male'; });
};
// Every new file with who it is for
const newFiles = computed(() => [
    ...form.attachments.map((file) => [file, form.two_versions ? 'male' : '']),
    ...(form.two_versions ? form.attachments_female.map((file) => [file, 'female']) : []),
]);
const hasContent = computed(() => newFiles.value.length || props.item?.attachments?.length || form.body.trim() || (form.two_versions && form.body_female.trim()));
const suggestedTitle = ref('');
const useFiles = (list, key = 'attachments') => {
    form[key] = Array.from(list || []);
    problem.value = '';
    const name = form[key][0]?.name.replace(/\.[^.]+$/, '').replace(/[_-]+/g, ' ').replace(/\s+/g, ' ').trim();
    // Never replace a title the person typed
    if (name && (!form.title || form.title === suggestedTitle.value)) {
        form.title = suggestedTitle.value = name.slice(0, 220);
    }
};

const removeAttachment = async (att) => {
    if (await askConfirm(t(`حذف «${att.original_name}» نهائيًا؟`, `Permanently delete "${att.original_name}"?`))) {
        router.delete(`/content/attachments/${att.id}`, { preserveScroll: true, preserveState: true });
    }
};

// ---- Saving
const uploading = ref(false);
const uploadProgress = ref(null);
const problem = ref('');
const busy = computed(() => uploading.value || form.processing);

const submit = async (status = '') => {
    if (busy.value) return;
    problem.value = '';
    if (!placeKnown.value) {
        editingPlace.value = true;
        problem.value = t('حدّد مكان المحتوى: الفصل والصف والمادة.', 'Choose where it goes: semester, grade and subject.');
    } else if (!form.content_type_id) {
        problem.value = t('اختر الخدمة.', 'Choose the service.');
    } else if (!form.title.trim()) {
        problem.value = t('اكتب العنوان.', 'Enter a title.');
    } else if (status !== 'draft' && !hasContent.value) {
        problem.value = props.canWrite ? t('ارفع ملفًا أو اكتب النص أولًا.', 'Upload a file or write the text first.') : t('اختر الملف أولًا.', 'Choose a file first.');
    }
    if (problem.value) return;

    // Straight to storage when it is connected; otherwise through the server
    const viaServer = [];
    const viaR2 = [];
    uploading.value = newFiles.value.length > 0;
    try {
        for (const [file, audience] of newFiles.value) {
            const res = await uploadDirectToR2(file, 'content-attachments', (p) => { uploadProgress.value = p; });
            if (res.usedR2) viaR2.push({ key: res.key, name: res.filename, size: file.size, audience });
            else viaServer.push([file, audience]);
        }
    } catch (error) {
        problem.value = r2ErrorMessage(locale.value, error);
        return;
    } finally {
        uploading.value = false;
        uploadProgress.value = null;
    }

    form.transform((data) => {
        const { status: _none, attachments_female: _files, ...rest } = data;
        return { ...rest, ...(status ? { status } : {}), attachments: viaServer.map(([file]) => file), attachment_audiences: viaServer.map(([, audience]) => audience), r2_attachments: viaR2 };
    }).post(props.item ? `/content/${props.item.id}` : '/content', {
        forceFormData: true,
        onError: (errors) => {
            if (cascadeKeys.some((k) => errors[k])) editingPlace.value = true;
        },
    });
};

const heading = computed(() => (props.item ? t('تعديل المحتوى', 'Edit content') : t('إضافة محتوى', 'Add content')));
const fileError = computed(() => Object.entries(form.errors).find(([k]) => k.startsWith('attachments') || k.startsWith('r2_attachments'))?.[1]);
const waiting = computed(() => props.item && ['draft', 'in_review'].includes(props.item.status));
</script>

<template>
    <Head :title="heading" />

    <AppLayout :title="heading" :back="{ href: backUrl, label: t('رجوع', 'Back') }">

        <div v-if="item?.review_note" class="rounded-ctl border border-accent/30 bg-accent-soft px-4 py-3 text-sm text-ink whitespace-pre-line">
            <strong>{{ t('المطلوب تعديله:', 'Requested change:') }}</strong> {{ item.review_note }}
        </div>

        <FormCard sticky :error="problem">
            <!-- Place -->
            <FormSection data-tour="place" :title="t('المكان', 'Place')">
                <div v-if="!editingPlace" class="wide flex flex-wrap items-center justify-between gap-3">
                    <p class="min-w-0 text-sm text-ink leading-relaxed">{{ loadedPlace ? placeText.join(t(' ← ', ' → ')) : t('جارٍ التحميل…', 'Loading…') }}</p>
                    <AppButton action="edit" size="sm" class="min-h-[40px]" @click="editingPlace = true">{{ t('تغيير', 'Change') }}</AppButton>
                </div>
                <template v-else>
                    <AppSelect v-model="form.academic_year_id" :label="t('العام الدراسي', 'Academic year')" :error="form.errors.academic_year_id" @update:model-value="changed('academic_year_id')">
                        <AddOption kind="year" @added="choose('academic_year_id', $event)" />
                        <option v-for="y in years" :key="y.id" :value="y.id">{{ nameOf(y) }}</option>
                    </AppSelect>
                    <AppSelect v-model="form.semester_id" :label="t('الفصل الدراسي', 'Semester')" :error="form.errors.semester_id" required @update:model-value="changed('semester_id')">
                        <AddOption kind="semester" :extra="{ academic_year_id: form.academic_year_id }" @added="choose('semester_id', $event)" />
                        <option value="" disabled>{{ t('اختر الفصل', 'Choose') }}</option>
                        <option v-for="s in cascade.semesters" :key="s.id" :value="s.id">{{ nameOf(s) }}</option>
                    </AppSelect>
                    <AppSelect v-model="form.educational_stage_id" :label="t('المرحلة', 'Stage')" :error="form.errors.educational_stage_id" required @update:model-value="changed('educational_stage_id')">
                        <AddOption kind="stage" @added="choose('educational_stage_id', $event)" />
                        <option value="" disabled>{{ t('اختر المرحلة', 'Choose') }}</option>
                        <option v-for="s in stages" :key="s.id" :value="s.id">{{ nameOf(s) }}</option>
                    </AppSelect>
                    <AppSelect v-model="form.grade_id" :label="t('الصف', 'Grade')" :disabled="!form.educational_stage_id" :error="form.errors.grade_id" required @update:model-value="changed('grade_id')">
                        <AddOption kind="grade" :extra="{ educational_stage_id: form.educational_stage_id }" @added="choose('grade_id', $event)" />
                        <option value="" disabled>{{ t('اختر الصف', 'Choose') }}</option>
                        <option v-for="g in cascade.grades" :key="g.id" :value="g.id">{{ nameOf(g) }}</option>
                    </AppSelect>
                    <AppSelect v-if="cascade.tracks.length" v-model="form.academic_track_id" :label="t('المسار', 'Track')" :error="form.errors.academic_track_id" @update:model-value="changed('academic_track_id')">
                        <AddOption kind="track" :extra="{ educational_stage_id: form.educational_stage_id }" @added="choose('academic_track_id', $event)" />
                        <option value="">{{ t('جميع المسارات', 'All tracks') }}</option>
                        <option v-for="tr in cascade.tracks" :key="tr.id" :value="tr.id">{{ nameOf(tr) }}</option>
                    </AppSelect>
                    <AppSelect v-model="form.subject_id" :label="t('المادة', 'Subject')" :disabled="!form.grade_id || !form.semester_id" :error="form.errors.subject_id" required @update:model-value="changed('subject_id')">
                        <AddOption
                            kind="gradeSubject"
                            :names="otherSubjects"
                            :extra="{ academic_year_id: form.academic_year_id, semester_id: form.semester_id, educational_stage_id: form.educational_stage_id, grade_id: form.grade_id, academic_track_id: form.academic_track_id }"
                            @added="choose('subject_id', $event)"
                        />
                        <option value="" disabled>
                            {{ form.grade_id && form.semester_id && !cascade.subjects.length ? t('لا توجد مواد لهذا الصف', 'No subjects for this grade') : t('اختر المادة', 'Choose') }}
                        </option>
                        <option v-for="s in cascade.subjects" :key="s.id" :value="s.id">{{ nameOf(s) }}</option>
                    </AppSelect>
                </template>
            </FormSection>

            <!-- Service and title -->
            <FormSection :title="t('التعريف', 'About')">
                <AppSelect v-model="form.content_type_id" class="wide" data-tour="type" :label="t('الخدمة', 'Service')" :error="form.errors.content_type_id" required>
                    <AddOption kind="contentType" @added="form.content_type_id = $event" />
                    <option value="" disabled>{{ t('اختر الخدمة', 'Choose a service') }}</option>
                    <option v-for="ct in contentTypes" :key="ct.id" :value="ct.id">{{ nameOf(ct) }}</option>
                </AppSelect>
                <AppInput id="file-title" v-model="form.title" class="wide" :label="t('العنوان', 'Title')" :placeholder="t('مثال: مقدمة في التقنية', 'e.g. Introduction to technology')" :error="form.errors.title" required />
                <div v-if="canSection" class="wide space-y-2" data-tour="section">
                    <AppInput v-model="form.section" maxlength="120" :label="t('القسم داخل الخدمة (اختياري)', 'Section inside the service (optional)')" :placeholder="t('مثال: النموذج الأول', 'e.g. Model 1')" :error="form.errors.section" />
                    <div v-if="newSections.length" class="flex flex-wrap items-center gap-2">
                        <span class="text-xs text-ink-secondary">{{ t('أقسام موجودة:', 'Existing:') }}</span>
                        <button v-for="name in newSections" :key="name" type="button" class="min-h-[40px] px-3 rounded-full border border-border bg-surface text-sm text-ink hover:border-primary cursor-pointer" @click="form.section = name">{{ name }}</button>
                    </div>
                </div>
                <FormField class="wide" data-tour="who" :label="t('من يفتحه؟', 'Who can open it?')">
                    <FormChoice v-model="freeAccess" :label="t('من يفتحه؟', 'Who can open it?')" :options="[['1', t('الجميع مجانًا', 'Everyone, free')], ['0', t('المشتركون', 'Subscribers')]]" />
                </FormField>
            </FormSection>

            <!-- The file, or text -->
            <FormSection data-tour="upload" :title="t('المحتوى', 'Content')">
                <FormChoice v-if="canWrite" v-model="kind" :class="canSplit ? '' : 'wide'" :label="t('المحتوى', 'Content')" :options="kinds" />
                <FormChoice v-if="canSplit" data-tour="versions" :class="canWrite ? '' : 'wide'" :model-value="form.two_versions" :label="t('لمن هذا المحتوى؟', 'Who is this content for?')" :options="[[false, t('للجميع', 'Everyone')], [true, t('معلم / معلمة', 'Men / women')]]" @update:model-value="split" />
                <p v-if="canSplit && form.two_versions" class="wide text-xs text-ink-secondary">{{ t('النسخة الواحدة يراها الاثنان.', 'Each account sees its own version. If there is only one, both see it.') }}</p>

                <template v-if="canWrite && kind === 'text'">
                    <AppTextarea
                        v-model="form.body"
                        :class="form.two_versions ? '' : 'wide'"
                        :label="form.two_versions ? t('نسخة المعلم', 'Version for men') : t('النص أو الأسئلة', 'Text or questions')"
                        :placeholder="t('مثال:\n1. ما وظيفة وحدة المعالجة المركزية؟\n2. اذكر جهازين للإدخال.', 'e.g.\n1. What does the CPU do?\n2. Name two input devices.')"
                        :rows="10"
                        :error="form.errors.body"
                    />
                    <AppTextarea
                        v-if="form.two_versions"
                        v-model="form.body_female"
                        :label="t('نسخة المعلمة', 'Version for women')"
                        :placeholder="t('مثال:\n1. ما وظيفة وحدة المعالجة المركزية؟\n2. اذكر جهازين للإدخال.', 'e.g.\n1. What does the CPU do?\n2. Name two input devices.')"
                        :rows="10"
                        :error="form.errors.body_female"
                    />
                </template>
                <template v-else>
                    <ul v-if="item?.attachments?.length" class="wide space-y-2">
                        <li v-for="att in item.attachments" :key="att.id" class="flex flex-wrap items-center justify-between gap-2 rounded-ctl border border-border bg-surface-subtle px-3 py-2">
                            <a :href="`/content/attachments/${att.id}/file`" target="_blank" rel="noopener" class="flex-1 min-w-32 truncate text-sm text-ink hover:text-primary">{{ att.original_name }}</a>
                            <FileFacts :size="att.file_size" :downloads="att.downloads" />
                            <AppSelect v-if="form.two_versions" v-model="form.audiences[att.id]" :aria-label="t('نسخة من؟', 'Whose version?')">
                                <option value="male">{{ t('نسخة المعلم', 'For men') }}</option>
                                <option value="female">{{ t('نسخة المعلمة', 'For women') }}</option>
                                <option value="">{{ t('للاثنين', 'Both') }}</option>
                            </AppSelect>
                            <ActionBar v-if="can('content.delete')" class="shrink-0"><AppButton action="delete" size="sm" @click="removeAttachment(att)">{{ t('حذف', 'Delete') }}</AppButton></ActionBar>
                        </li>
                    </ul>
                    <template v-if="form.two_versions">
                        <FormField v-for="[key, label] in versions" :key="key" :label="label">
                            <FileDrop :data-version="key" :files="form[key]" @choose="useFiles($event, key)" />
                        </FormField>
                    </template>
                    <FileDrop v-else class="wide" :files="form.attachments" :more="Boolean(item?.attachments?.length)" @choose="useFiles($event)" />
                </template>
                <p v-if="fileError" class="wide text-xs text-danger">{{ fileError }}</p>
            </FormSection>

            <details class="group/fold" :open="Boolean(item?.description || item?.question_type_id || item?.difficulty_level_id || form.for_students)">
                <summary class="min-h-[56px] flex items-center justify-between gap-3 text-sm font-bold text-ink cursor-pointer list-none [&::-webkit-details-marker]:hidden">
                    {{ t('خيارات إضافية', 'More options') }}
                    <ChevronDown class="w-4 h-4 text-ink-muted transition-transform group-open/fold:rotate-180" :stroke-width="1.75" aria-hidden="true" />
                </summary>
                <FormSection class="!pt-1">
                    <AppTextarea v-model="form.description" class="wide" :placeholder="t('مثال: ورقة من صفحتين عن أنواع المتغيرات في بايثون مع نموذج الإجابة', 'e.g. Two pages on Python variable types, with an answer key')" :label="t('وصف مختصر', 'Short description')" :rows="3" :error="form.errors.description" />
                    <AppSelect v-model="forStudents" :label="t('صفحة الطلاب', 'Student page')" :options="[{ value: '1', label: t('يظهر للطلاب', 'Show to students') }, { value: '0', label: t('لا يظهر للطلاب', 'Hide from students') }]" :error="form.errors.for_students" />
                    <AppSelect v-model="form.question_type_id" add="questionType" :label="t('نوع الأسئلة', 'Question type')" :options="[{ value: '', label: t('بدون تحديد', 'Not set') }, ...questionTypes.map((q) => ({ value: q.id, label: nameOf(q) }))]" :error="form.errors.question_type_id" />
                    <AppSelect v-model="form.difficulty_level_id" add="difficulty" :label="t('مستوى الصعوبة', 'Difficulty')" :options="[{ value: '', label: t('بدون تحديد', 'Not set') }, ...difficultyLevels.map((d) => ({ value: d.id, label: nameOf(d) }))]" :error="form.errors.difficulty_level_id" />
                </FormSection>
            </details>

            <template #status>
                <UploadProgressBar :processing="uploading || (form.processing && newFiles.length > 0)" :progress="uploadProgress || form.progress" />
            </template>
            <template #buttons>
                <template v-if="!item">
                    <AppButton action="save" :loading="busy" v-if="canReview" data-tour="publish" class="min-h-[44px] px-6 max-sm:flex-1" @click="submit('published')">{{ t('حفظ ونشر', 'Save & publish') }}</AppButton>
                    <AppButton action="send" :loading="busy" v-else data-tour="approval" class="min-h-[44px] px-6 max-sm:flex-1" @click="submit('in_review')">{{ t('إرسال للاعتماد', 'Send for approval') }}</AppButton>
                    <AppButton action="edit" :loading="busy" class="min-h-[44px] px-5" @click="submit('draft')">{{ t('مسودة', 'Draft') }}</AppButton>
                </template>
                <template v-else>
                    <AppButton action="save" :loading="busy" v-if="waiting && canReview" class="min-h-[44px] px-6 max-sm:flex-1" @click="submit('published')">{{ t('حفظ ونشر', 'Save & publish') }}</AppButton>
                    <AppButton action="save" :loading="busy" v-else-if="waiting" class="min-h-[44px] px-6 max-sm:flex-1" @click="submit('in_review')">{{ t('حفظ وإرسال للاعتماد', 'Save & send for approval') }}</AppButton>
                    <AppButton action="save" :variant="waiting ? 'secondary' : 'primary'" :loading="busy" class="min-h-[44px] px-5" @click="submit()">{{ t('حفظ التعديلات', 'Save changes') }}</AppButton>
                </template>
                <Link :href="backUrl" class="inline-flex items-center min-h-[44px] px-3 text-sm font-medium text-ink-secondary hover:text-ink">{{ t('إلغاء', 'Cancel') }}</Link>
            </template>
        </FormCard>
    </AppLayout>
</template>
