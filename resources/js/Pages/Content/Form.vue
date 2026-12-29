<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppTextarea from '../../Components/UI/AppTextarea.vue';
import AddOption from '../../Components/UI/AddOption.vue';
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
});

const page = usePage();
const { locale, t, nameOf, titleOf } = useNames();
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
    curriculum_unit_id: start('curriculum_unit_id'),
    curriculum_lesson_id: start('curriculum_lesson_id'),
    content_type_id: start('content_type_id'),
    question_type_id: start('question_type_id'),
    difficulty_level_id: start('difficulty_level_id'),
    title: props.item?.title || '',
    description: props.item?.description || '',
    // Empty follows the rule of the file type
    free_access: yesNo(props.item?.free_access),
    for_students: yesNo(props.item?.for_students),
    status: '',
    attachments: [],
});

// ---- Where the file goes
const cascade = reactive({ curriculum_id: null, semesters: [], grades: [], tracks: [], subjects: [], units: [], lessons: [] });
const cascadeKeys = ['academic_year_id', 'educational_stage_id', 'grade_id', 'academic_track_id', 'semester_id', 'subject_id', 'curriculum_unit_id'];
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
    academic_year_id: ['semester_id', 'subject_id', 'curriculum_unit_id', 'curriculum_lesson_id'],
    educational_stage_id: ['grade_id', 'academic_track_id', 'subject_id', 'curriculum_unit_id', 'curriculum_lesson_id'],
    grade_id: ['subject_id', 'curriculum_unit_id', 'curriculum_lesson_id'],
    academic_track_id: ['subject_id', 'curriculum_unit_id', 'curriculum_lesson_id'],
    semester_id: ['subject_id', 'curriculum_unit_id', 'curriculum_lesson_id'],
    subject_id: ['curriculum_unit_id', 'curriculum_lesson_id'],
    curriculum_unit_id: ['curriculum_lesson_id'],
};
const changed = (key) => {
    dependents[key].forEach((k) => { form[k] = ''; });
    fetchCascade();
};

// Added from inside a list: it is chosen, and what depends on it is asked again
const choose = (key, id) => {
    form[key] = id;
    if (dependents[key]) changed(key);
    else fetchCascade();
};
const otherSubjects = computed(() => (props.allSubjects || []).filter((s) => !byId(cascade.subjects, s.id)).map((s) => s.name_ar));

const placeKnown = computed(() => Boolean(form.semester_id && form.grade_id && form.subject_id));
const editingPlace = ref(!placeKnown.value);
const byId = (list, id) => (list || []).find((x) => String(x.id) === String(id));
const placeText = computed(() =>
    [
        nameOf(byId(cascade.grades, form.grade_id)),
        nameOf(byId(cascade.subjects, form.subject_id)),
        nameOf(byId(cascade.semesters, form.semester_id)),
        titleOf(byId(cascade.units, form.curriculum_unit_id)),
        titleOf(byId(cascade.lessons, form.curriculum_lesson_id)),
    ].filter(Boolean),
);
onMounted(fetchCascade);

// ---- The file itself
const suggestedTitle = ref('');
const picker = ref(null);
const dragging = ref(false);

const useFiles = (list) => {
    form.attachments = Array.from(list || []);
    problem.value = '';
    const name = form.attachments[0]?.name.replace(/\.[^.]+$/, '').replace(/[_-]+/g, ' ').replace(/\s+/g, ' ').trim();
    // Never replace a title the person typed
    if (name && (!form.title || form.title === suggestedTitle.value)) {
        form.title = suggestedTitle.value = name.slice(0, 220);
    }
};
const sizeOf = (bytes) => (bytes < 1048576 ? `${Math.max(1, Math.round(bytes / 1024))} KB` : `${(bytes / 1048576).toFixed(1)} MB`);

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
        problem.value = t('حدّد مكان الملف: الصف والفصل والمادة.', 'Choose where the file goes: grade, semester and subject.');
    } else if (status !== 'draft' && !form.attachments.length && !props.item?.attachments?.length) {
        problem.value = t('اختر الملف أولاً.', 'Choose a file first.');
    } else if (!form.content_type_id) {
        problem.value = t('اختر نوع الملف.', 'Choose the file type.');
    } else if (!form.title.trim()) {
        problem.value = t('اكتب عنوان الملف.', 'Enter a title.');
    }
    if (problem.value) return;

    // Straight to storage when it is connected; otherwise through the server
    const viaServer = [];
    const viaR2 = [];
    uploading.value = form.attachments.length > 0;
    try {
        for (const file of form.attachments) {
            const res = await uploadDirectToR2(file, 'content-attachments', (p) => { uploadProgress.value = p; });
            if (res.usedR2) viaR2.push({ key: res.key, name: res.filename, size: file.size });
            else viaServer.push(file);
        }
    } catch {
        problem.value = r2ErrorMessage(locale.value);
        return;
    } finally {
        uploading.value = false;
        uploadProgress.value = null;
    }

    form.transform((data) => {
        const { status: _none, ...rest } = data;
        return { ...rest, ...(status ? { status } : {}), attachments: viaServer, r2_attachments: viaR2 };
    }).post(props.item ? `/content/${props.item.id}` : '/content', {
        forceFormData: true,
        onError: (errors) => {
            if (cascadeKeys.some((k) => errors[k])) editingPlace.value = true;
        },
    });
};

const heading = computed(() => (props.item ? t('تعديل الملف', 'Edit file') : t('إضافة ملف', 'Add file')));
const fileError = computed(() => Object.entries(form.errors).find(([k]) => k.startsWith('attachments') || k.startsWith('r2_attachments'))?.[1]);
const waiting = computed(() => props.item && ['draft', 'in_review'].includes(props.item.status));
</script>

<template>
    <Head :title="heading" />

    <AppLayout :title="heading" :intro="t('اختر مكان الملف ونوعه، ثم ارفعه.', 'Choose where the file goes and its type, then upload it.')" :back="{ href: backUrl, label: t('رجوع', 'Back') }">

        <div v-if="item?.review_note" class="rounded-[5px] border border-accent/30 bg-accent-soft px-4 py-3 text-sm text-ink whitespace-pre-line">
            <strong>{{ t('المطلوب تعديله:', 'Requested change:') }}</strong> {{ item.review_note }}
        </div>

        <form class="space-y-4 sm:space-y-5" novalidate @submit.prevent>
            <!-- Place -->
            <AppCard data-tour="place">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-sm font-semibold text-ink">{{ t('مكان الملف', 'Where the file goes') }}</h2>
                        <p v-if="!editingPlace" class="text-sm text-ink-secondary mt-1">
                            {{ loadedPlace ? placeText.join(t(' ← ', ' → ')) : t('جارٍ التحميل…', 'Loading…') }}
                        </p>
                    </div>
                    <AppButton v-if="placeKnown" size="sm" variant="secondary" @click="editingPlace = !editingPlace">
                        {{ editingPlace ? t('تم', 'Done') : t('تغيير المكان', 'Change') }}
                    </AppButton>
                </div>

                <div v-if="editingPlace" class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-4">
                    <label v-if="years.length > 1" class="space-y-1.5 block">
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
                    <label class="space-y-1.5 block">
                        <span class="block text-sm font-medium text-ink">{{ t('الوحدة', 'Unit') }}</span>
                        <select v-model="form.curriculum_unit_id" :class="selectClass" :disabled="!cascade.curriculum_id" @change="changed('curriculum_unit_id')">
                            <AddOption kind="unit" :extra="{ curriculum_id: cascade.curriculum_id }" @added="choose('curriculum_unit_id', $event)" />
                            <option value="">{{ t('المادة كاملة', 'Whole subject') }}</option>
                            <option v-for="u in cascade.units" :key="u.id" :value="u.id">{{ titleOf(u) }}</option>
                        </select>
                    </label>
                    <label v-if="form.curriculum_unit_id" class="space-y-1.5 block">
                        <span class="block text-sm font-medium text-ink">{{ t('الدرس', 'Lesson') }}</span>
                        <select v-model="form.curriculum_lesson_id" :class="selectClass">
                            <AddOption kind="lesson" :extra="{ curriculum_unit_id: form.curriculum_unit_id }" @added="choose('curriculum_lesson_id', $event)" />
                            <option value="">{{ t('الوحدة كاملة', 'Whole unit') }}</option>
                            <option v-for="l in cascade.lessons" :key="l.id" :value="l.id">{{ titleOf(l) }}</option>
                        </select>
                    </label>
                </div>
                <p v-if="form.errors.curriculum_unit_id" class="text-xs text-danger mt-2">{{ form.errors.curriculum_unit_id }}</p>
            </AppCard>

            <AppCard>
                <div class="space-y-5">
                    <!-- 1. File -->
                    <div data-tour="upload" class="space-y-2">
                        <p class="text-sm font-semibold text-ink">{{ t('الملف', 'File') }}</p>
                        <ul v-if="item?.attachments?.length" class="space-y-2">
                            <li v-for="att in item.attachments" :key="att.id" class="flex items-center justify-between gap-2 rounded-[5px] border border-border bg-surface-subtle px-3 py-2">
                                <a :href="`/content/attachments/${att.id}/file`" target="_blank" rel="noopener" class="min-w-0 truncate text-sm text-ink hover:text-primary">{{ att.original_name }}</a>
                                <ActionBar v-if="can('content.delete')" class="shrink-0"><AppButton size="sm" variant="danger" @click="removeAttachment(att)">{{ t('حذف', 'Delete') }}</AppButton></ActionBar>
                            </li>
                        </ul>
                        <button
                            type="button"
                            :class="[
                                'w-full rounded-[5px] border border-dashed px-4 py-6 text-center transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary',
                                dragging ? 'border-primary bg-primary-soft' : 'border-border-strong bg-surface-subtle hover:border-primary',
                            ]"
                            @click="picker.click()"
                            @dragover.prevent="dragging = true"
                            @dragleave="dragging = false"
                            @drop.prevent="dragging = false; useFiles($event.dataTransfer.files)"
                        >
                            <template v-if="form.attachments.length">
                                <span v-for="f in form.attachments" :key="f.name" class="block text-sm font-medium text-ink break-all">{{ f.name }} <span class="text-ink-muted font-normal" dir="ltr">({{ sizeOf(f.size) }})</span></span>
                                <span class="block text-xs text-ink-secondary mt-1">{{ t('اضغط لاختيار ملف آخر', 'Click to choose another file') }}</span>
                            </template>
                            <template v-else>
                                <span class="block text-sm font-semibold text-ink">{{ item?.attachments?.length ? t('إضافة ملف آخر', 'Add another file') : t('اضغط لاختيار الملف أو اسحبه هنا', 'Click to choose a file, or drop it here') }}</span>
                                <span class="block text-xs text-ink-secondary mt-1">{{ t('PDF أو Word أو PowerPoint أو Excel أو صورة أو ZIP، حتى 25 ميجابايت', 'PDF, Word, PowerPoint, Excel, image or ZIP, up to 25 MB') }}</span>
                            </template>
                        </button>
                        <input ref="picker" type="file" multiple class="hidden" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.png,.jpg,.jpeg" @change="useFiles($event.target.files)" />
                        <p v-if="fileError" class="text-xs text-danger">{{ fileError }}</p>
                        <UploadProgressBar :processing="uploading || (form.processing && form.attachments.length > 0)" :progress="uploadProgress || form.progress" />
                    </div>

                    <!-- 2. Type -->
                    <fieldset class="space-y-2" data-tour="type">
                        <legend class="text-sm font-semibold text-ink">{{ t('نوع الملف', 'File type') }}</legend>
                        <select v-model="form.content_type_id" :aria-label="t('نوع الملف', 'File type')" :class="selectClass">
                            <AddOption kind="contentType" @added="form.content_type_id = $event" />
                            <option value="" disabled>{{ t('اختر النوع', 'Choose a type') }}</option>
                            <optgroup v-for="group in typeGroups" :key="group.key" :label="group.name">
                                <option v-for="ct in group.types" :key="ct.id" :value="ct.id">{{ nameOf(ct) }}</option>
                            </optgroup>
                        </select>
                        <p v-if="form.errors.content_type_id" class="text-xs text-danger">{{ form.errors.content_type_id }}</p>
                    </fieldset>

                    <!-- 3. Title -->
                    <AppInput id="file-title" v-model="form.title" :label="t('عنوان الملف', 'Title')" :placeholder="t('مثال: ورقة عمل المتغيرات في بايثون', 'e.g. Python variables worksheet')" :hint="t('هذا ما يراه المعلم.', 'This is what teachers see.')" :error="form.errors.title" />

                    <details class="rounded-[5px] border border-border" :open="Boolean(item?.description || item?.question_type_id || item?.difficulty_level_id || form.free_access || form.for_students)">
                        <summary class="min-h-[44px] px-4 py-3 text-sm font-medium text-ink-secondary cursor-pointer">{{ t('خيارات إضافية', 'More options') }}</summary>
                        <div class="px-4 pb-4 space-y-3">
                            <AppTextarea v-model="form.description" :placeholder="t('مثال: ورقة من صفحتين عن أنواع المتغيرات في بايثون مع نموذج الإجابة', 'e.g. Two pages on Python variable types, with an answer key')" :label="t('وصف مختصر', 'Short description')" :rows="3" :error="form.errors.description" />
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <label class="space-y-1.5 block">
                                    <span class="block text-sm font-medium text-ink">{{ t('للمعلم بدون اشتراك', 'Without a subscription') }}</span>
                                    <select v-model="form.free_access" :class="selectClass">
                                        <option value="">{{ t('حسب نوع الملف', 'Follow the file type') }}</option>
                                        <option value="1">{{ t('مجاني', 'Free') }}</option>
                                        <option value="0">{{ t('للمشتركين فقط', 'Subscribers only') }}</option>
                                    </select>
                                </label>
                                <label class="space-y-1.5 block">
                                    <span class="block text-sm font-medium text-ink">{{ t('صفحة الطلاب', 'Student page') }}</span>
                                    <select v-model="form.for_students" :class="selectClass">
                                        <option value="">{{ t('حسب نوع الملف', 'Follow the file type') }}</option>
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
