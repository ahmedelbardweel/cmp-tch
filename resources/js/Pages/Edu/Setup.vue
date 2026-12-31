<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { Trash2 } from 'lucide-vue-next';
import { groupOf, groupOptions, groupTypes } from '../../utils/fileTypeGroups';
import { useNames } from '../../composables/useNames';
import AppLayout from '../../Layouts/AppLayout.vue';
import EmptyState from '../../Components/UI/EmptyState.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppSelect from '../../Components/UI/AppSelect.vue';
import FormCard from '../../Components/Form/FormCard.vue';
import FormSection from '../../Components/Form/FormSection.vue';
import FormCheck from '../../Components/Form/FormCheck.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppIcon from '../../Components/UI/AppIcon.vue';
import CardArrow from '../../Components/UI/CardArrow.vue';
import AddServices from '../../Components/Content/AddServices.vue';
import FileTypeIcon from '../../Components/Content/FileTypeIcon.vue';
import { askConfirm } from '../../utils/confirm';
import AppCard from '../../Components/UI/AppCard.vue';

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
        title: t('المراحل والصفوف', 'Stages & grades'), intro: t('اضغط المرحلة لترى صفوفها.', 'Open a stage to see its grades.'),
        back: home.value, add: t('إضافة مرحلة', 'Add stage'), icon: 'edu', items: props.stages, url: 'stages', open: (row) => `${base}?section=stages&stage=${row.id}`,
        note: (row) => t(`الصفوف: ${row.grades?.length || 0}`, `Grades: ${row.grades?.length || 0}`) + (row.has_tracks ? t(' · مسارات', ' · Tracks') : ''),
        warning: t('قد يؤثر حذف المرحلة على الصفوف والمواد المرتبطة بها.', 'Deleting this stage may affect linked grades and subjects.'),
    };
    if (section.value === 'tracks') return {
        title: t('المسارات', 'Tracks'), intro: t('مسارات المرحلة الثانوية، وتختار منها عند إضافة مادة.', 'High school tracks that subjects belong to.'),
        back: home.value, add: t('إضافة مسار', 'Add track'), icon: 'track', items: props.tracks, url: 'tracks',
        note: (row) => (row.stage ? nameOf(row.stage) : t('عام', 'General')),
        warning: t('قد يؤثر حذف المسار على المواد المرتبطة به.', 'Deleting this track may affect linked subjects.'),
    };
    if (section.value === 'subjects') return {
        title: t('المواد الدراسية', 'Subjects'), intro: t('اكتب اسم المادة هنا مرة واحدة، ثم اختره لأي صف.', 'Names that are added to grades from the subjects page.'),
        back: home.value, add: t('إضافة مادة', 'Add subject'), icon: 'library', items: props.subjects, url: 'subjects',
        note: (row) => row.code || '',
        warning: t('قد يؤثر حذف المادة على المحتوى المرتبط بها.', 'Deleting this subject may affect its content.'),
    };
    if (kind.value) return {
        title: taxonomyMeta.value.label, intro: kind.value === 'content_type' ? t('الأيقونات التي يراها المعلم داخل كل مادة.', 'The services teachers choose from, in the order they see.') : t('تختار منها عند إضافة اختبار أو بنك أسئلة.', 'Shown when content is added.'),
        back: home.value, add: kind.value === 'content_type' ? t('إضافة خدمة', 'Add service') : t('إضافة نوع', 'Add'), icon: taxonomyMeta.value.icon, items: taxonomyMeta.value.items, url: `taxonomy/${kind.value}`,
        warning: t('سيُزال من القائمة.', 'This item will be removed from the list.'),
    };
    return null;
});

// What each list is for, and where it shows. The two last ones only describe questions.
const menu = computed(() => {
    const card = (path, icon, title, note, count) => ({ href: `${base}?section=${path}`, icon, title, note, count });
    return [
        {
            title: t('أساس الموقع', 'The basics'),
            steps: true,
            note: t('ابدأ بها بالترتيب.', 'You choose from these when adding a subject or content.'),
            rows: [
                card('stages', 'edu', t('المراحل والصفوف', 'Stages & grades'), t('مثال: المرحلة المتوسطة، وداخلها ثلاثة صفوف.', 'Such as middle school, with its three grades inside.'), props.stages.reduce((n, s) => n + (s.grades?.length || 0), 0)),
                card('tracks', 'track', t('المسارات', 'Tracks'), t('للثانوية فقط. مثال: علوم الحاسب والهندسة.', 'High school only, such as computer science and engineering.'), props.tracks.length),
                card('subjects', 'library', t('أسماء المواد', 'Subject names'), t('مثال: المهارات الرقمية. يُكتب الاسم مرة ثم تختاره لأي صف.', 'Such as Digital Skills. Add the name once, then choose it for any grade.'), props.subjects.length),
                card('taxonomies&kind=content_type', 'file', t('الخدمات', 'Services'), t('مثال: تحضير الدرس. هي الأيقونات التي يراها المعلم داخل المادة.', 'Such as lesson plans. These are the icons teachers see inside a subject.'), props.contentTypes.length),
            ],
        },
        {
            title: t('وصف الأسئلة (اختياري)', 'Describing questions (optional)'),
            note: t('خانتان إضافيتان عند رفع اختبار، ويمكنك تركهما.', 'Two extra fields when adding an exam or question bank.'),
            rows: [
                card('taxonomies&kind=question_type', 'question', t('أنواع الأسئلة', 'Question types'), t('مثال: اختيار من متعدد، صح وخطأ.', 'Such as multiple choice, and true or false.'), props.questionTypes.length),
                card('taxonomies&kind=difficulty_level', 'level', t('مستويات الصعوبة', 'Difficulty levels'), t('مثال: سهل، متوسط، صعب.', 'Such as easy, medium and hard.'), props.difficultyLevels.length),
            ],
        },
    ];
});
const view = computed(() => list.value || { title: home.value.label, intro: t('الأسماء التي يُبنى عليها الموقع. تجهّزها مرة واحدة، وعملك اليومي من «المواد والمحتوى».', 'The names the site is built on. Set them once, then work from Subjects & content.'), back: null });

// Services stand under their sections, as teachers see them
const parts = computed(() => (kind.value === 'content_type' ? groupTypes(props.contentTypes, locale.value) : [{ key: 'all', types: list.value?.items || [] }]));
const moving = ref(null);
const moveTo = (row, category) => {
    router.patch(`/edu/services/${row.id}`, { category }, {
        preserveScroll: true,
        onStart: () => { moving.value = row.id; },
        onFinish: () => { moving.value = null; },
    });
};

// Forms
const stageForm = useForm({ name_ar: '', has_tracks: false, sort_order: 0 });
const gradeForm = useForm({ educational_stage_id: '', name_ar: '', sort_order: 0 });
const trackForm = useForm({ educational_stage_id: '', name_ar: '', sort_order: 0 });
const subjectForm = useForm({ code: '', name_ar: '' });
const taxonomyForm = useForm({ kind: '', name_ar: '', category: '' });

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
            gradeForm.reset('name_ar', 'sort_order');
            adding.value = false;
        },
    });
};

const submitTrack = () => {
    trackForm.post('/edu/tracks', {
        preserveScroll: true,
        onSuccess: () => {
            trackForm.reset('name_ar', 'sort_order');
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
            taxonomyForm.reset('name_ar', 'category');
            adding.value = false;
        },
    });
};

// The open form: all five ask for a name, and some for one thing more
const entry = computed(() => {
    if (stage.value) return { form: gradeForm, send: submitGrade, name: t('اسم الصف', 'Grade'), eg: [t('مثال: السادس الابتدائي', 'e.g. السادس الابتدائي'), 'Grade 6'], save: t('حفظ الصف', 'Save grade') };
    if (section.value === 'stages') return { form: stageForm, send: submitStage, name: t('اسم المرحلة', 'Stage'), eg: [t('مثال: الابتدائية', 'e.g. الابتدائية'), 'Primary'], save: t('حفظ المرحلة', 'Save stage') };
    if (section.value === 'tracks') return { form: trackForm, send: submitTrack, name: t('اسم المسار', 'Track'), eg: [t('مثال: المسار العام', 'e.g. المسار العام'), 'General Track'], save: t('حفظ المسار', 'Save track') };
    if (section.value === 'subjects') return { form: subjectForm, send: submitSubject, name: t('اسم المادة', 'Subject'), eg: [t('مثال: المهارات الرقمية', 'e.g. المهارات الرقمية'), 'Digital Skills'], save: t('حفظ المادة', 'Save subject') };
    return { form: taxonomyForm, send: submitTaxonomy, name: t('الاسم', 'Name'), eg: [taxonomyMeta.value?.placeholder, 'Worksheet'], save: kind.value === 'content_type' ? t('حفظ الخدمة', 'Save service') : t('حفظ', 'Save') };
});

const confirmDelete = async (url, itemName = '', impactNote = '') => {
    const label = itemName ? ` «${itemName}»` : '';
    const extra = impactNote ? `\n${impactNote}` : '';
    const msg =
        locale.value === 'ar'
            ? `حذف${label}؟${extra}`
            : `Warning: Are you sure you want to delete${itemName ? ` "${itemName}"` : ' this item'}?${extra}`;
    if (await askConfirm(msg)) {
        router.delete(url, { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="view.title" />

    <AppLayout :title="view.title" :intro="view.intro" :back="view.back">
        <template v-if="list" #actions>
            <AppButton :action="adding ? 'cancel' : 'add'" data-tour="add" :aria-expanded="adding" @click="adding = !adding">{{ adding ? t('إغلاق', 'Close') : `${list.add}` }}</AppButton>
        </template>

        <template v-if="!list">
            <section v-for="part in menu" :key="part.title" class="space-y-3">
                <div>
                    <h2 class="text-base font-bold text-ink">{{ part.title }}</h2>
                    <p v-if="part.note" class="text-sm text-ink-secondary">{{ part.note }}</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <Link v-for="(row, i) in part.rows" :key="row.href" :href="row.href" class="group card-link p-4 flex items-center gap-3 rounded-card border border-border bg-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30">
                        <span class="shrink-0 w-10 h-10 rounded-mini inline-flex items-center justify-center bg-primary-soft text-primary-dark"><AppIcon :name="row.icon" size="w-5 h-5" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-2 text-sm font-bold text-ink leading-relaxed">{{ part.steps ? `${i + 1}. ` : '' }}{{ row.title }} <span class="px-1.5 rounded-full bg-surface-subtle border border-border text-xs text-ink-secondary tabular-nums">{{ row.count }}</span></span>
                            <span v-if="row.note" class="block text-xs text-ink-secondary leading-relaxed mt-0.5">{{ row.note }}</span>
                        </span>
                        <CardArrow class="self-center" />
                    </Link>
                </div>
            </section>
            <div class="rounded-card border border-border bg-surface p-4 sm:px-5 flex flex-wrap items-center justify-between gap-3">
                <p class="min-w-0 flex-1 basis-60 text-sm text-ink-secondary leading-relaxed"><strong class="text-ink">{{ t('بعد تجهيزها:', 'Once they are ready:') }}</strong> {{ t('أضف المادة إلى صفها، ثم ارفع ملفاتها داخل الخدمات.', 'add the subject to its grade, then upload its files inside the services.') }}</p>
                <Link href="/content" class="max-sm:w-full"><AppButton action="next" class="max-sm:w-full">{{ t('المواد والمحتوى', 'Subjects & content') }}</AppButton></Link>
            </div>
        </template>

        <template v-else>
            <FormCard v-if="adding" data-tour="form" :title="list.add" :submit="entry.save" :busy="entry.form.processing" @submit="entry.send" @cancel="adding = false">
                <FormSection>
                    <AppInput v-model="entry.form.name_ar" :class="kind || section === 'stages' ? 'wide' : ''" dir="rtl" :label="entry.name" :placeholder="entry.eg[0]" :error="entry.form.errors.name_ar" required />
                    <AppInput v-if="section === 'stages'" v-model="entry.form.sort_order" type="number" dir="ltr" placeholder="1" :label="t('الترتيب', 'Order')" :error="entry.form.errors.sort_order" />
                    <FormCheck v-if="section === 'stages' && !stage" v-model="stageForm.has_tracks" class="wide" :label="t('فيها مسارات، مثل المرحلة الثانوية', 'It has tracks, like high school')" />
                    <AppSelect
                        v-if="section === 'tracks'"
                        v-model="trackForm.educational_stage_id"
                        add="stage"
                        :label="t('المرحلة', 'Stage')"
                        :options="[{ value: '', label: t('كل المراحل', 'All stages') }, ...stages.map((s) => ({ value: s.id, label: nameOf(s) }))]"
                        :error="trackForm.errors.educational_stage_id"
                    />
                    <AppSelect v-if="kind === 'content_type'" v-model="taxonomyForm.category" class="wide" :label="t('القسم', 'Section')" placeholder="" :options="groupOptions(locale)" :error="taxonomyForm.errors.category" />
                    <AppInput v-if="section === 'subjects'" v-model="subjectForm.code" dir="ltr" :label="t('الرمز', 'Code')" placeholder="CS101" :error="subjectForm.errors.code" />
                </FormSection>
            </FormCard>

            <AddServices v-if="kind === 'content_type' && missingServices" :count="missingServices" />
            <section v-if="list.items.length" data-tour="group" class="space-y-6">
                <div v-for="part in parts" :key="part.key" class="space-y-3">
                <h2 v-if="part.name" class="text-base font-bold text-ink">{{ part.name }} <span class="text-sm font-normal text-ink-secondary tabular-nums">{{ part.types.length }}</span></h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
                    <div v-for="row in part.types" :key="row.id" :class="['relative p-4 flex items-center gap-3 rounded-card border border-border bg-surface', list.open ? 'group card-link' : '']">
                        <FileTypeIcon v-if="kind === 'content_type'" :slug="row.slug" />
                        <span v-else class="shrink-0 w-10 h-10 rounded-mini inline-flex items-center justify-center bg-primary-soft text-primary-dark"><AppIcon :name="list.icon" size="w-5 h-5" /></span>
                        <div class="flex-1 min-w-0">
                            <component :is="list.open ? Link : 'p'" :href="list.open?.(row)" :class="['block text-sm font-bold text-ink leading-relaxed', list.open ? 'after:absolute after:inset-0' : '']">{{ nameOf(row) }}</component>
                            <p v-if="list.note?.(row)" class="text-xs text-ink-secondary">{{ list.note(row) }}</p>
                            <select
                                v-if="kind === 'content_type'"
                                :value="groupOf(row) === 'other' ? '' : row.category"
                                :disabled="moving === row.id"
                                :aria-label="t(`قسم ${nameOf(row)}`, `Section of ${nameOf(row)}`)"
                                class="field mt-1.5 w-full cursor-pointer"
                                @change="moveTo(row, $event.target.value)"
                            >
                                <option v-for="option in groupOptions(locale)" :key="option.value" :value="option.value">{{ option.label }}</option>
                            </select>
                        </div>
                        <button
                            type="button"
                            :aria-label="t(`حذف ${nameOf(row)}`, `Delete ${nameOf(row)}`)"
                            :title="t('حذف', 'Delete')"
                            class="relative z-10 shrink-0 w-10 h-10 sm:w-9 sm:h-9 inline-flex items-center justify-center rounded-full border border-border text-danger hover:border-danger transition-colors cursor-pointer"
                            @click="confirmDelete(`/edu/${list.url}/${row.id}`, nameOf(row), list.warning)"
                        ><Trash2 class="w-4 h-4" :stroke-width="1.75" aria-hidden="true" /></button>
                        <CardArrow v-if="list.open" />
                    </div>
                </div>
                </div>
            </section>
            <AppCard v-if="!list.items.length">
                <EmptyState icon="library" :text="t('القائمة فارغة', 'The list is empty')" />
            </AppCard>
        </template>
    </AppLayout>
</template>
