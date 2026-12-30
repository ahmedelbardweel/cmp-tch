<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppTextarea from '../../Components/UI/AppTextarea.vue';
import AddOption from '../../Components/UI/AddOption.vue';
import FileDrop from '../../Components/Content/FileDrop.vue';
import ActionBar from '../../Components/UI/ActionBar.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import UploadProgressBar from '../../Components/UI/UploadProgressBar.vue';
import { groupTypes } from '../../utils/fileTypeGroups';
import { r2ErrorMessage, uploadDirectToR2 } from '../../utils/r2DirectUpload';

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
});

const page = usePage();
const { locale, t, nameOf } = useNames();
const can = (p) => (page.props.auth?.user?.permissions || []).includes(p);
const canReview = computed(() => can('content.review'));
const typeGroups = computed(() => groupTypes(props.contentTypes, locale.value));
const selectClass =
    'w-full min-h-[42px] rounded-[5px] border border-border bg-surface px-3 py-2 text-[16px] text-ink focus:outline-none focus:border-primary disabled:bg-surface-subtle disabled:text-ink-muted';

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

// ---- The file, or text written here
const kind = ref(props.item?.has_text && !props.item.attachments?.length ? 'text' : 'file');
const kinds = computed(() => [['file', t('رفع ملف', 'Upload a file')], ['text', t('كتابة نص أو أسئلة', 'Write text or questions')]]);
const versions = computed(() => [['attachments', t('نسخة المعلم', 'Version for men')], ['attachments_female', t('نسخة المعلمة', 'Version for women')]]);
const choice = (on) => ['min-h-[42px] px-2 text-sm font-medium transition-colors cursor-pointer', on ? 'bg-primary text-white' : 'bg-surface text-ink-secondary hover:text-ink'];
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

const removeAttachment = (att) => {
    if (confirm(t(`حذف «${att.original_name}» نهائيًا؟`, `Permanently delete "${att.original_name}"?`))) {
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
    } catch {
        problem.value = r2ErrorMessage(locale.value);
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

    <AppLayout :title="heading" :intro="t('حدّد المكان والخدمة، ثم ارفع الملف أو اكتب النص.', 'Choose the place and the service, then upload the file or write the text.')" :back="{ href: backUrl, label: t('رجوع', 'Back') }">

        <div v-if="item?.review_note" class="rounded-[5px] border border-accent/30 bg-accent-soft px-4 py-3 text-sm text-ink whitespace-pre-line">
            <strong>{{ t('المطلوب تعديله:', 'Requested change:') }}</strong> {{ item.review_note }}
        </div>

        <form class="space-y-4 sm:space-y-5" novalidate @submit.prevent>
            <!-- Place -->
            <AppCard data-tour="place">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-sm font-semibold text-ink">{{ t('مكان المحتوى', 'Where it goes') }}</h2>
                        <p v-if="!editingPlace" class="text-sm text-ink-secondary mt-1">
                            {{ loadedPlace ? placeText.join(t(' ← ', ' → ')) : t('جارٍ التحميل…', 'Loading…') }}
                        </p>
                    </div>
                    <AppButton v-if="placeKnown" size="sm" variant="secondary" @click="editingPlace = !editingPlace">
                        {{ editingPlace ? t('تم', 'Done') : t('تغيير المكان', 'Change') }}
                    </AppButton>
                </div>

                <div v-if="editingPlace" class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-4">
                    <label class="space-y-1.5 block">
                        <span class="block text-sm font-medium text-ink">{{ t('العام الدراسي', 'Academic year') }}</span>
                        <select v-model="form.academic_year_id" :class="selectClass" @change="changed('academic_year_id')">
                            <AddOption kind="year" @added="choose('academic_year_id', $event)" />
                            <option v-for="y in years" :key="y.id" :value="y.id">{{ nameOf(y) }}</option>
                        </select>
                    </label>
                    <label class="space-y-1.5 block">
                        <span class="block text-sm font-medium text-ink">{{ t('الفصل الدراسي', 'Semester') }}</span>
                        <select v-model="form.semester_id" :class="selectClass" @change="changed('semester_id')">
                            <AddOption kind="semester" :extra="{ academic_year_id: form.academic_year_id }" @added="choose('semester_id', $event)" />
                            <option value="" disabled>{{ t('اختر الفصل', 'Choose') }}</option>
                            <option v-for="s in cascade.semesters" :key="s.id" :value="s.id">{{ nameOf(s) }}</option>
                        </select>
                    </label>
                    <label class="space-y-1.5 block">
                        <span class="block text-sm font-medium text-ink">{{ t('المرحلة', 'Stage') }}</span>
                        <select v-model="form.educational_stage_id" :class="selectClass" @change="changed('educational_stage_id')">
                            <AddOption kind="stage" @added="choose('educational_stage_id', $event)" />
                            <option value="" disabled>{{ t('اختر المرحلة', 'Choose') }}</option>
                            <option v-for="s in stages" :key="s.id" :value="s.id">{{ nameOf(s) }}</option>
                        </select>
                    </label>
                    <label class="space-y-1.5 block">
                        <span class="block text-sm font-medium text-ink">{{ t('الصف', 'Grade') }}</span>
                        <select v-model="form.grade_id" :class="selectClass" :disabled="!form.educational_stage_id" @change="changed('grade_id')">
                            <AddOption kind="grade" :extra="{ educational_stage_id: form.educational_stage_id }" @added="choose('grade_id', $event)" />
                            <option value="" disabled>{{ t('اختر الصف', 'Choose') }}</option>
                            <option v-for="g in cascade.grades" :key="g.id" :value="g.id">{{ nameOf(g) }}</option>
                        </select>
                    </label>
                    <label v-if="cascade.tracks.length" class="space-y-1.5 block">
                        <span class="block text-sm font-medium text-ink">{{ t('المسار', 'Track') }}</span>
                        <select v-model="form.academic_track_id" :class="selectClass" @change="changed('academic_track_id')">
                            <AddOption kind="track" :extra="{ educational_stage_id: form.educational_stage_id }" @added="choose('academic_track_id', $event)" />
                            <option value="">{{ t('جميع المسارات', 'All tracks') }}</option>
                            <option v-for="tr in cascade.tracks" :key="tr.id" :value="tr.id">{{ nameOf(tr) }}</option>
                        </select>
                    </label>
                    <label class="space-y-1.5 block">
                        <span class="block text-sm font-medium text-ink">{{ t('المادة', 'Subject') }}</span>
                        <select v-model="form.subject_id" :class="selectClass" :disabled="!form.grade_id || !form.semester_id" @change="changed('subject_id')">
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
                        </select>
                    </label>
                </div>
            </AppCard>

            <AppCard>
                <div class="space-y-5">
                    <!-- 1. Service -->
                    <fieldset class="space-y-2" data-tour="type">
                        <legend class="text-sm font-semibold text-ink">{{ t('الخدمة', 'Service') }}</legend>
                        <select v-model="form.content_type_id" :aria-label="t('الخدمة', 'Service')" :class="selectClass">
                            <AddOption kind="contentType" @added="form.content_type_id = $event" />
                            <option value="" disabled>{{ t('اختر الخدمة', 'Choose a service') }}</option>
                            <optgroup v-for="group in typeGroups" :key="group.key" :label="group.name">
                                <option v-for="ct in group.types" :key="ct.id" :value="ct.id">{{ nameOf(ct) }}</option>
                            </optgroup>
                        </select>
                        <p v-if="form.errors.content_type_id" class="text-xs text-danger">{{ form.errors.content_type_id }}</p>
                    </fieldset>

                    <!-- 2. Title -->
                    <AppInput id="file-title" v-model="form.title" :label="t('العنوان', 'Title')" :placeholder="t('مثال: مقدمة في التقنية', 'e.g. Introduction to technology')" :hint="t('هذا ما يراه المعلم.', 'This is what teachers see.')" :error="form.errors.title" />

                    <!-- 3. The file, or text -->
                    <div data-tour="upload" class="space-y-3">
                        <p class="text-sm font-semibold text-ink">{{ t('المحتوى', 'Content') }}</p>
                        <div v-if="canWrite" class="grid grid-cols-2 rounded-[5px] border border-border overflow-hidden sm:max-w-md" role="group" :aria-label="t('المحتوى', 'Content')">
                            <button v-for="[key, label] in kinds" :key="key" type="button" :aria-pressed="kind === key" :class="choice(kind === key)" @click="kind = key">{{ label }}</button>
                        </div>
                        <div v-if="canSplit" data-tour="versions" class="space-y-1.5">
                            <p class="text-sm font-medium text-ink">{{ kind === 'text' ? t('هذا النص لمن؟', 'Who is this text for?') : t('هذا الملف لمن؟', 'Who is this file for?') }}</p>
                            <div class="grid grid-cols-2 rounded-[5px] border border-border overflow-hidden sm:max-w-md" role="group" :aria-label="t('لمن هذا المحتوى؟', 'Who is this content for?')">
                                <button type="button" :aria-pressed="!form.two_versions" :class="choice(!form.two_versions)" @click="split(false)">{{ t('للمعلم والمعلمة', 'Both') }}</button>
                                <button type="button" :aria-pressed="form.two_versions" :class="choice(form.two_versions)" @click="split(true)">{{ t('نسخة لكل منهما', 'A version for each') }}</button>
                            </div>
                            <p v-if="form.two_versions" class="text-xs text-ink-secondary">{{ t('كل حساب يرى نسخته. وإن ملأت خانة واحدة رآها الاثنان، مع كتابة صيغتها.', 'Each account sees its own version. If you fill only one, both see it with its wording written on it.') }}</p>
                        </div>

                        <template v-if="canWrite && kind === 'text'">
                            <div :class="['grid grid-cols-1 gap-3', form.two_versions ? 'lg:grid-cols-2' : '']">
                                <AppTextarea
                                    v-model="form.body"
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
                            </div>
                            <p class="text-xs text-ink-secondary">{{ t('يقرؤه المعلم داخل الموقع. ويمكنك إرفاق ملف معه.', 'Teachers read it on the site. You can attach a file as well.') }}</p>
                        </template>
                        <template v-else>
                            <ul v-if="item?.attachments?.length" class="space-y-2">
                                <li v-for="att in item.attachments" :key="att.id" class="flex flex-wrap items-center justify-between gap-2 rounded-[5px] border border-border bg-surface-subtle px-3 py-2">
                                    <a :href="`/content/attachments/${att.id}/file`" target="_blank" rel="noopener" class="flex-1 min-w-32 truncate text-sm text-ink hover:text-primary">{{ att.original_name }}</a>
                                    <select v-if="form.two_versions" v-model="form.audiences[att.id]" :aria-label="t('نسخة من؟', 'Whose version?')" class="min-h-10 rounded-[5px] border border-border bg-surface px-2 text-[16px] text-ink focus:outline-none focus:border-primary">
                                        <option value="male">{{ t('نسخة المعلم', 'For men') }}</option>
                                        <option value="female">{{ t('نسخة المعلمة', 'For women') }}</option>
                                        <option value="">{{ t('للاثنين', 'Both') }}</option>
                                    </select>
                                    <ActionBar v-if="can('content.delete')" class="shrink-0"><AppButton size="sm" variant="danger" @click="removeAttachment(att)">{{ t('حذف', 'Delete') }}</AppButton></ActionBar>
                                </li>
                            </ul>
                            <div v-if="form.two_versions" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div v-for="[key, label] in versions" :key="key" class="flex flex-col gap-1.5">
                                    <p class="text-sm font-medium text-ink">{{ label }}</p>
                                    <FileDrop class="flex-1" :data-version="key" :files="form[key]" @choose="useFiles($event, key)" />
                                </div>
                            </div>
                            <FileDrop v-else :files="form.attachments" :more="Boolean(item?.attachments?.length)" @choose="useFiles($event)" />
                        </template>
                        <p v-if="fileError" class="text-xs text-danger">{{ fileError }}</p>
                        <UploadProgressBar :processing="uploading || (form.processing && newFiles.length > 0)" :progress="uploadProgress || form.progress" />
                    </div>

                    <details class="rounded-[5px] border border-border" :open="Boolean(item?.description || item?.question_type_id || item?.difficulty_level_id || form.free_access || form.for_students)">
                        <summary class="min-h-[44px] px-4 py-3 text-sm font-medium text-ink-secondary cursor-pointer">{{ t('خيارات إضافية', 'More options') }}</summary>
                        <div class="px-4 pb-4 space-y-3">
                            <AppTextarea v-model="form.description" :placeholder="t('مثال: ورقة من صفحتين عن أنواع المتغيرات في بايثون مع نموذج الإجابة', 'e.g. Two pages on Python variable types, with an answer key')" :label="t('وصف مختصر', 'Short description')" :rows="3" :error="form.errors.description" />
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <label class="space-y-1.5 block">
                                    <span class="block text-sm font-medium text-ink">{{ t('للمعلم بدون اشتراك', 'Without a subscription') }}</span>
                                    <select v-model="form.free_access" :class="selectClass">
                                        <option value="">{{ t('حسب الخدمة', 'Follow the service') }}</option>
                                        <option value="1">{{ t('مجاني', 'Free') }}</option>
                                        <option value="0">{{ t('للمشتركين فقط', 'Subscribers only') }}</option>
                                    </select>
                                </label>
                                <label class="space-y-1.5 block">
                                    <span class="block text-sm font-medium text-ink">{{ t('صفحة الطلاب', 'Student page') }}</span>
                                    <select v-model="form.for_students" :class="selectClass">
                                        <option value="">{{ t('حسب الخدمة', 'Follow the service') }}</option>
                                        <option value="1">{{ t('يظهر للطلاب', 'Show to students') }}</option>
                                        <option value="0">{{ t('لا يظهر للطلاب', 'Hide from students') }}</option>
                                    </select>
                                </label>
                                <label class="space-y-1.5 block">
                                    <span class="block text-sm font-medium text-ink">{{ t('نوع الأسئلة', 'Question type') }}</span>
                                    <select v-model="form.question_type_id" :class="selectClass">
                                        <AddOption kind="questionType" @added="form.question_type_id = $event" />
                                        <option value="">{{ t('بدون تحديد', 'Not set') }}</option>
                                        <option v-for="q in questionTypes" :key="q.id" :value="q.id">{{ nameOf(q) }}</option>
                                    </select>
                                </label>
                                <label class="space-y-1.5 block">
                                    <span class="block text-sm font-medium text-ink">{{ t('مستوى الصعوبة', 'Difficulty') }}</span>
                                    <select v-model="form.difficulty_level_id" :class="selectClass">
                                        <AddOption kind="difficulty" @added="form.difficulty_level_id = $event" />
                                        <option value="">{{ t('بدون تحديد', 'Not set') }}</option>
                                        <option v-for="d in difficultyLevels" :key="d.id" :value="d.id">{{ nameOf(d) }}</option>
                                    </select>
                                </label>
                            </div>
                        </div>
                    </details>

                    <p v-if="problem" role="alert" class="text-sm text-danger">{{ problem }}</p>

                    <div class="flex flex-wrap gap-2">
                        <template v-if="!item">
                            <AppButton v-if="canReview" data-tour="publish" :disabled="busy" @click="submit('published')">{{ t('حفظ ونشر', 'Save & publish') }}</AppButton>
                            <AppButton v-else data-tour="approval" :disabled="busy" @click="submit('in_review')">{{ t('إرسال للاعتماد', 'Send for approval') }}</AppButton>
                            <AppButton variant="secondary" :disabled="busy" @click="submit('draft')">{{ t('حفظ كمسودة', 'Save as draft') }}</AppButton>
                        </template>
                        <template v-else>
                            <AppButton v-if="waiting && canReview" :disabled="busy" @click="submit('published')">{{ t('حفظ واعتماد ونشر', 'Save, approve & publish') }}</AppButton>
                            <AppButton v-else-if="waiting" :disabled="busy" @click="submit('in_review')">{{ t('حفظ وإرسال للاعتماد', 'Save & send for approval') }}</AppButton>
                            <AppButton :variant="waiting ? 'secondary' : 'primary'" :disabled="busy" @click="submit()">{{ t('حفظ التعديلات', 'Save changes') }}</AppButton>
                        </template>
                    </div>
                </div>
            </AppCard>
        </form>
    </AppLayout>
</template>
