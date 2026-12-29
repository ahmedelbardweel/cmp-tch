<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { Trash2 } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import { groupTypes } from '../../utils/fileTypeGroups';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AddOption from '../../Components/UI/AddOption.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppIcon from '../../Components/UI/AppIcon.vue';
import IconCard from '../../Components/UI/IconCard.vue';
import CardArrow from '../../Components/UI/CardArrow.vue';
import AddServices from '../../Components/Content/AddServices.vue';
import FileTypeIcon from '../../Components/Content/FileTypeIcon.vue';

const props = defineProps({
    stages: Array,
    tracks: Array,
    subjects: Array,
    contentTypes: Array,
    missingServices: { type: Number, default: 0 },
    questionTypes: Array,
    difficultyLevels: Array,
});

const page = usePage();
const { t, locale, nameOf } = useNames();

// The open list is in the address: ?section=stages&stage=2 or ?section=taxonomies&kind=content_type
const query = computed(() => new URLSearchParams(page.url.split('?')[1]));
const section = computed(() => (['stages', 'tracks', 'subjects', 'taxonomies'].includes(query.value.get('section')) ? query.value.get('section') : ''));
const stage = computed(() => (section.value === 'stages' && props.stages.find((s) => String(s.id) === query.value.get('stage'))) || null);
const kinds = computed(() => ({
    content_type: { icon: 'file', label: t('الخدمات', 'Services'), items: props.contentTypes, placeholder: t('مثال: تحضير درس', 'e.g. Lesson plan') },
    question_type: { icon: 'question', label: t('أنواع الأسئلة', 'Question types'), items: props.questionTypes, placeholder: t('مثال: اختيار من متعدد', 'e.g. Multiple choice') },
    difficulty_level: { icon: 'level', label: t('مستويات الصعوبة', 'Difficulty levels'), items: props.difficultyLevels, placeholder: t('مثال: متوسط', 'e.g. Medium') },
}));
const kind = computed(() => (section.value === 'taxonomies' && kinds.value[query.value.get('kind')] ? query.value.get('kind') : ''));
const taxonomyMeta = computed(() => kinds.value[kind.value]);

const base = '/edu/setup';
const home = computed(() => ({ href: base, label: t('الصفوف والخدمات', 'Grades & services') }));
const adding = ref(false);

// Everything a list page needs: its words, its cards, and how each one is deleted
const list = computed(() => {
    if (stage.value) return {
        title: t(`صفوف المرحلة ${nameOf(stage.value)}`, `${nameOf(stage.value)} grades`), intro: t('الصفوف التي تُضاف إليها المواد.', 'Grades that subjects are added to.'),
        back: { href: `${base}?section=stages`, label: t('المراحل', 'Stages') }, add: t('إضافة صف', 'Add grade'), icon: 'users', items: stage.value.grades || [], url: 'grades',
        warning: t('قد يؤثر حذف الصف على المواد والملفات المرتبطة به.', 'Deleting this grade may affect linked subjects and files.'),
    };
    if (section.value === 'stages') return {
        title: t('المراحل والصفوف', 'Stages & grades'), intro: t('افتح مرحلة لترى صفوفها.', 'Open a stage to see its grades.'),
        back: home.value, add: t('إضافة مرحلة', 'Add stage'), icon: 'edu', items: props.stages, url: 'stages', open: (row) => `${base}?section=stages&stage=${row.id}`,
        note: (row) => t(`الصفوف: ${row.grades?.length || 0}`, `Grades: ${row.grades?.length || 0}`) + (row.has_tracks ? t(' · مسارات', ' · Tracks') : ''),
        warning: t('قد يؤثر حذف المرحلة على الصفوف والمواد المرتبطة بها.', 'Deleting this stage may affect linked grades and subjects.'),
    };
    if (section.value === 'tracks') return {
        title: t('المسارات', 'Tracks'), intro: t('مسارات المرحلة الثانوية التي تُقسم عليها المواد.', 'High school tracks that subjects belong to.'),
        back: home.value, add: t('إضافة مسار', 'Add track'), icon: 'track', items: props.tracks, url: 'tracks',
        note: (row) => (row.stage ? nameOf(row.stage) : t('عام', 'General')),
        warning: t('قد يؤثر حذف المسار على المواد المرتبطة به.', 'Deleting this track may affect linked subjects.'),
    };
    if (section.value === 'subjects') return {
        title: t('المواد الدراسية', 'Subjects'), intro: t('أسماء المواد التي تُضاف إلى الصفوف من صفحة «المواد والمحتوى».', 'Names that are added to grades from the subjects page.'),
        back: home.value, add: t('إضافة مادة', 'Add subject'), icon: 'library', items: props.subjects, url: 'subjects',
        note: (row) => row.code || '',
        warning: t('قد يؤثر حذف المادة على المحتوى المرتبط بها.', 'Deleting this subject may affect its content.'),
    };
    if (kind.value) return {
        title: taxonomyMeta.value.label, intro: kind.value === 'content_type' ? t('الخدمات التي يختار المعلم منها، مرتبة كما تظهر له.', 'The services teachers choose from, in the order they see.') : t('تظهر عند إضافة محتوى.', 'Shown when content is added.'),
        back: { href: `${base}?section=taxonomies`, label: t('الخدمات وأنواع الأسئلة', 'Services & question types') }, add: kind.value === 'content_type' ? t('إضافة خدمة', 'Add service') : t('إضافة نوع', 'Add'), icon: taxonomyMeta.value.icon, items: taxonomyMeta.value.items, url: `taxonomy/${kind.value}`,
        warning: t('سيُزال من القائمة.', 'This item will be removed from the list.'),
    };
    return null;
});
const groups = computed(() => (kind.value === 'content_type' ? groupTypes(props.contentTypes, locale.value) : [{ key: 'all', name: '', types: list.value?.items || [] }]));

const menu = computed(() => (section.value === 'taxonomies'
    ? Object.entries(kinds.value).map(([key, row]) => ({ href: `${base}?section=taxonomies&kind=${key}`, icon: row.icon, title: row.label, note: t(`العدد: ${row.items.length}`, `${row.items.length} items`) }))
    : [
        { href: `${base}?section=stages`, icon: 'edu', title: t('المراحل والصفوف', 'Stages & grades'), note: t(`المراحل: ${props.stages.length} · الصفوف: ${props.stages.reduce((n, s) => n + (s.grades?.length || 0), 0)}`, `${props.stages.length} stages`) },
        { href: `${base}?section=tracks`, icon: 'track', title: t('المسارات', 'Tracks'), note: t(`العدد: ${props.tracks.length}`, `${props.tracks.length} tracks`) },
        { href: `${base}?section=subjects`, icon: 'library', title: t('المواد الدراسية', 'Subjects'), note: t(`العدد: ${props.subjects.length}`, `${props.subjects.length} subjects`) },
        { href: `${base}?section=taxonomies`, icon: 'file', title: t('الخدمات وأنواع الأسئلة', 'Services & question types'), note: t(`الخدمات: ${props.contentTypes.length}`, `${props.contentTypes.length} services`) },
    ]));
const view = computed(() => list.value || (section.value === 'taxonomies'
    ? { title: t('الخدمات وأنواع الأسئلة', 'Services & question types'), intro: t('اختر القائمة التي تريد تعديلها.', 'Choose a list to edit.'), back: home.value }
    : { title: home.value.label, intro: t('القوائم الأساسية التي يُبنى عليها الموقع. تُعدّل مرة في بداية العام غالبًا.', 'The basic lists of the site, usually edited once a year.'), back: null }));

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
            adding.value = false;
        },
    });
};

const submitGrade = () => {
    gradeForm.educational_stage_id = stage.value?.id || '';
    gradeForm.post('/edu/grades', {
        preserveScroll: true,
        onSuccess: () => {
            gradeForm.reset('name_ar', 'name_en', 'sort_order');
            adding.value = false;
        },
    });
};

const submitTrack = () => {
    trackForm.post('/edu/tracks', {
        preserveScroll: true,
        onSuccess: () => {
            trackForm.reset('name_ar', 'name_en', 'sort_order');
            adding.value = false;
        },
    });
};

const submitSubject = () => {
    subjectForm.post('/edu/subjects', {
        preserveScroll: true,
        onSuccess: () => {
            subjectForm.reset();
            adding.value = false;
        },
    });
};

const submitTaxonomy = () => {
    taxonomyForm.kind = kind.value;
    taxonomyForm.post('/edu/taxonomy', {
        preserveScroll: true,
        onSuccess: () => {
            taxonomyForm.reset('name_ar', 'name_en');
            adding.value = false;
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
    <Head :title="view.title" />

    <AppLayout :title="view.title" :intro="view.intro" :back="view.back">
        <template v-if="list" #actions>
            <AppButton data-tour="add" :variant="adding ? 'secondary' : 'primary'" :aria-expanded="adding" @click="adding = !adding">{{ adding ? t('إغلاق', 'Close') : `+ ${list.add}` }}</AppButton>
        </template>

        <div v-if="!list" class="grid grid-cols-2 gap-3">
            <IconCard v-for="row in menu" :key="row.href" v-bind="row" />
        </div>

        <template v-else>
            <AppCard data-tour="form" v-if="adding" :title="list.add">
                <form v-if="stage" @submit.prevent="submitGrade" class="space-y-3.5">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                        <AppInput v-model="gradeForm.name_ar" dir="rtl" :label="locale === 'ar' ? 'اسم الصف (عربي)' : 'Grade Name (AR)'" placeholder="السادس الابتدائي" :error="gradeForm.errors.name_ar" required />
                        <AppInput v-model="gradeForm.name_en" dir="ltr" :label="locale === 'ar' ? 'الاسم (إنجليزي — اختياري)' : 'Grade Name (EN — optional)'" placeholder="Grade 6" :error="gradeForm.errors.name_en" />
                        <AppInput v-model="gradeForm.sort_order" type="number" dir="ltr" placeholder="1" :label="locale === 'ar' ? 'ترتيب العرض (رقم)' : 'Sort Order'" :error="gradeForm.errors.sort_order" />
                    </div>
                    <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                        <AppButton type="submit" variant="primary" :disabled="gradeForm.processing" class="w-full sm:w-auto min-h-[42px]">{{ locale === 'ar' ? 'حفظ الصف' : 'Save Grade' }}</AppButton>
                        <AppButton type="button" variant="secondary" class="w-full sm:w-auto min-h-[42px]" @click="adding = false">{{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}</AppButton>
                    </div>
                </form>
                <form v-else-if="section === 'stages'" @submit.prevent="submitStage" class="space-y-3.5">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                        <AppInput v-model="stageForm.name_ar" dir="rtl" :label="locale === 'ar' ? 'اسم المرحلة (عربي)' : 'Stage Name (AR)'" placeholder="الابتدائية" :error="stageForm.errors.name_ar" required />
                        <AppInput v-model="stageForm.name_en" dir="ltr" :label="locale === 'ar' ? 'الاسم (إنجليزي — اختياري)' : 'Stage Name (EN — optional)'" placeholder="Primary" :error="stageForm.errors.name_en" />
                        <AppInput v-model="stageForm.sort_order" type="number" dir="ltr" placeholder="1" :label="locale === 'ar' ? 'ترتيب العرض' : 'Sort Order'" :error="stageForm.errors.sort_order" />
                    </div>
                    <label class="flex items-center gap-3 min-h-[44px] px-3.5 py-2.5 rounded-[5px] border border-border bg-canvas text-sm text-ink cursor-pointer">
                        <input type="checkbox" v-model="stageForm.has_tracks" class="w-4 h-4 rounded-[5px] border-border shrink-0" />
                        <span>{{ locale === 'ar' ? 'هذه المرحلة تدعم المسارات والتخصصات (مثل المرحلة الثانوية)' : 'This stage supports tracks & specialties' }}</span>
                    </label>
                    <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                        <AppButton type="submit" variant="primary" :disabled="stageForm.processing" class="w-full sm:w-auto min-h-[42px]">{{ locale === 'ar' ? 'حفظ المرحلة' : 'Save Stage' }}</AppButton>
                        <AppButton type="button" variant="secondary" class="w-full sm:w-auto min-h-[42px]" @click="adding = false">{{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}</AppButton>
                    </div>
                </form>
                <form v-else-if="section === 'tracks'" @submit.prevent="submitTrack" class="space-y-3.5">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                    <div class="space-y-1.5">
                        <label for="track-stage-select" class="block text-sm font-medium text-ink">{{ locale === 'ar' ? 'المرحلة المرتبطة' : 'Linked Stage' }}</label>
                        <select
                            id="track-stage-select"
                            v-model="trackForm.educational_stage_id"
                            class="w-full min-h-[42px] rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                        >
                            <AddOption kind="stage" @added="trackForm.educational_stage_id = $event" />
                            <option value="">{{ locale === 'ar' ? 'عام' : 'General' }}</option>
                            <option v-for="s in stages" :key="s.id" :value="s.id">{{ nameOf(s) }}</option>
                        </select>
                    </div>
                    <AppInput v-model="trackForm.name_ar" dir="rtl" :label="locale === 'ar' ? 'اسم المسار (عربي)' : 'Track Name (AR)'" placeholder="المسار العام" :error="trackForm.errors.name_ar" required />
                    <AppInput v-model="trackForm.name_en" dir="ltr" :label="locale === 'ar' ? 'الاسم (إنجليزي — اختياري)' : 'Track Name (EN — optional)'" placeholder="General Track" :error="trackForm.errors.name_en" />
                </div>
                <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                    <AppButton type="submit" variant="primary" :disabled="trackForm.processing" class="w-full sm:w-auto min-h-[42px]">{{ locale === 'ar' ? 'حفظ المسار' : 'Save Track' }}</AppButton>
                    <AppButton type="button" variant="secondary" class="w-full sm:w-auto min-h-[42px]" @click="adding = false">{{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}</AppButton>
                </div>
            </form>
                <form v-else-if="section === 'subjects'" @submit.prevent="submitSubject" class="space-y-3.5">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                    <AppInput v-model="subjectForm.code" dir="ltr" :label="locale === 'ar' ? 'الرمز (اختياري)' : 'Code (optional)'" placeholder="CS101" :error="subjectForm.errors.code" />
                    <AppInput v-model="subjectForm.name_ar" dir="rtl" :label="locale === 'ar' ? 'اسم المادة (عربي)' : 'Subject Name (AR)'" placeholder="المهارات الرقمية" :error="subjectForm.errors.name_ar" required />
                    <AppInput v-model="subjectForm.name_en" dir="ltr" :label="locale === 'ar' ? 'الاسم (إنجليزي — اختياري)' : 'Subject Name (EN — optional)'" placeholder="Digital Skills" :error="subjectForm.errors.name_en" />
                </div>
                <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                    <AppButton type="submit" variant="primary" :disabled="subjectForm.processing" class="w-full sm:w-auto min-h-[42px]">{{ locale === 'ar' ? 'حفظ المادة' : 'Save Subject' }}</AppButton>
                    <AppButton type="button" variant="secondary" class="w-full sm:w-auto min-h-[42px]" @click="adding = false">{{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}</AppButton>
                </div>
            </form>
                <form v-else @submit.prevent="submitTaxonomy" class="space-y-3.5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        <AppInput v-model="taxonomyForm.name_ar" dir="rtl" :label="locale === 'ar' ? 'الاسم (عربي)' : 'Name (AR)'" :placeholder="taxonomyMeta.placeholder" :error="taxonomyForm.errors.name_ar" required />
                        <AppInput v-model="taxonomyForm.name_en" dir="ltr" placeholder="e.g. Worksheet" :label="locale === 'ar' ? 'الاسم (إنجليزي — اختياري)' : 'Name (EN — optional)'" :error="taxonomyForm.errors.name_en" />
                    </div>
                    <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                        <AppButton type="submit" variant="primary" :disabled="taxonomyForm.processing" class="w-full sm:w-auto min-h-[42px]">{{ locale === 'ar' ? 'حفظ' : 'Save' }}</AppButton>
                        <AppButton type="button" variant="secondary" class="w-full sm:w-auto min-h-[42px]" @click="adding = false">{{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}</AppButton>
                    </div>
                </form>
            </AppCard>

            <AddServices v-if="kind === 'content_type' && missingServices" :count="missingServices" />
            <section v-for="group in groups" data-tour="group" :key="group.key" class="space-y-3">
                <h2 v-if="group.name" class="text-base font-bold text-ink">{{ group.name }}</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
                    <div v-for="row in group.types" :key="row.id" :class="['relative p-3.5 flex items-center gap-3 rounded-[5px] border border-border bg-surface', list.open ? 'group card-link' : '']">
                        <FileTypeIcon v-if="kind === 'content_type'" :slug="row.slug" />
                        <span v-else class="shrink-0 w-10 h-10 rounded-[5px] inline-flex items-center justify-center bg-primary-soft text-primary-dark"><AppIcon :name="list.icon" size="w-5 h-5" /></span>
                        <div class="flex-1 min-w-0">
                            <component :is="list.open ? Link : 'p'" :href="list.open?.(row)" :class="['block text-sm font-bold text-ink leading-relaxed', list.open ? 'after:absolute after:inset-0' : '']">{{ nameOf(row) }}</component>
                            <p v-if="list.note?.(row)" class="text-xs text-ink-secondary">{{ list.note(row) }}</p>
                        </div>
                        <button
                            type="button"
                            :aria-label="t(`حذف ${nameOf(row)}`, `Delete ${nameOf(row)}`)"
                            :title="t('حذف', 'Delete')"
                            class="relative z-10 shrink-0 w-10 h-10 sm:w-9 sm:h-9 inline-flex items-center justify-center rounded-[5px] border border-border text-danger hover:border-danger transition-colors cursor-pointer"
                            @click="confirmDelete(`/edu/${list.url}/${row.id}`, nameOf(row), list.warning)"
                        ><Trash2 class="w-4 h-4" :stroke-width="1.75" aria-hidden="true" /></button>
                        <CardArrow v-if="list.open" />
                    </div>
                </div>
            </section>
            <AppCard v-if="!list.items.length">
                <p class="text-sm text-ink-secondary py-6 text-center">{{ t('القائمة فارغة. ابدأ بالإضافة.', 'The list is empty. Start by adding.') }}</p>
            </AppCard>
        </template>
    </AppLayout>
</template>
