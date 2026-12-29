<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import { groupTypes } from '../../utils/fileTypeGroups';
import { wantsAdd } from '../../utils/quickAdd';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AddOption from '../../Components/UI/AddOption.vue';
import ActionBar from '../../Components/UI/ActionBar.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import FillSite from '../../Components/Content/FillSite.vue';
import FilesBadge from '../../Components/Content/FilesBadge.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import AppIcon from '../../Components/UI/AppIcon.vue';
import CardArrow from '../../Components/UI/CardArrow.vue';
import FileTypeCards from '../../Components/Content/FileTypeCards.vue';
import StaffFile from '../../Components/Content/StaffFile.vue';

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
    allSubjects: Array,
    subjectCards: Array,
    contentTypes: Array,
    canFill: Boolean,
});

const page = usePage();
const { locale, t, nameOf, subjectName, filesCount } = useNames();
const can = (p) => (page.props.auth?.user?.permissions || []).includes(p);
const canPlan = computed(() => can('curriculum.manage'));
const selectClass =
    'w-full min-h-[42px] rounded-[5px] border border-border bg-surface px-3 py-2 text-[16px] text-ink focus:outline-none focus:border-primary';

// The open service is in the address, so the back button returns to the cards
const usedTypes = computed(() => props.contentTypes.filter((ct) => props.curriculum?.service_ids?.includes(ct.id) || props.files.some((f) => f.content_type_id === ct.id)));
const openType = computed(() => {
    const slug = new URLSearchParams(page.url.split('?')[1]).get('type');
    return props.curriculum && props.contentTypes.find((ct) => ct.slug === slug);
});
const typeUrl = (type) => `/content?curriculum_id=${props.curriculum.id}${type ? `&type=${type.slug}` : ''}`;
const typeFiles = computed(() => props.files.filter((f) => f.content_type_id === openType.value?.id));

const tab = ref('types');
watch(() => props.curriculum?.id, () => { tab.value = 'types'; addingService.value = false; });
// First the service, then its content from inside it
const addUrl = computed(() => `/content/create?curriculum_id=${props.curriculum.id}&content_type_id=${openType.value?.id}`);
const canAdd = computed(() => can('content.create'));
const addingService = ref(false);
const serviceForm = useForm({ content_type_id: '' });
const newServices = computed(() => groupTypes(props.contentTypes.filter((ct) => ct.is_active !== false && !usedTypes.value.includes(ct)), locale.value));
const addService = () => serviceForm.post(`/content/subjects/${props.curriculum.id}/services`, { onSuccess: () => { serviceForm.reset(); addingService.value = false; } });
const removeService = () => router.delete(`/content/subjects/${props.curriculum.id}/services/${openType.value.id}`);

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
        if (openType.value) return { title: nameOf(openType.value), intro: `${name} · ${filesCount(typeFiles.value.length)}`, back: { href: typeUrl(), label: t('كل الخدمات', 'All services') } };
        return { title: name, intro: `${nameOf(props.curriculum.semester)} · ${filesCount(props.files.length)}`, back: { href: listUrl.value, label: t('كل المواد', 'All subjects') } };
    }
    return { title: t('المواد والمحتوى', 'Subjects & Content'), intro: t('افتح مادة لترى خدماتها وتضيف المحتوى.', 'Open a subject to see its services and add content.'), back: null };
});
const tabs = computed(() => [
    ['types', t('الخدمات', 'Services')],
    ['plan', t('توزيع المنهج', 'Weekly plan')],
]);

// Weekly plan
const weeks = computed(() => props.curriculum?.weekly_distributions || []);
const addingWeek = ref(false);
const weekForm = useForm({ week_number: 1, title_ar: '', notes: '' });
const openWeekForm = () => {
    weekForm.week_number = Math.min(30, Math.max(0, ...weeks.value.map((w) => w.week_number)) + 1);
    addingWeek.value = true;
};
const saveWeek = () => {
    weekForm.transform((data) => ({ ...data, curriculum_id: props.curriculum.id })).post('/curriculum/distribution', {
        preserveScroll: true,
        onSuccess: () => { weekForm.reset('title_ar', 'notes'); openWeekForm(); },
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
        <template v-if="!curriculum && !search && semesters.length" #toolbar>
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
            <AppButton data-tour="add" v-if="canPlan" variant="secondary" class="ms-auto" :aria-expanded="addingSubject" @click="addingSubject = !addingSubject">+ {{ t('إضافة مادة', 'Add subject') }}</AppButton>
        </template>
        <template v-else-if="curriculum && !search && (!openType || (canAdd && typeFiles.length))" #toolbar>
            <div v-if="!openType" class="flex rounded-[5px] border border-border overflow-hidden max-sm:w-full" role="tablist">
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
            <AppButton v-if="canAdd && !openType && tab === 'types' && usedTypes.length" data-tour="add" variant="accent" class="sm:ms-auto max-sm:w-full" :aria-expanded="addingService" @click="addingService = !addingService">+ {{ t('إضافة خدمة', 'Add service') }}</AppButton>
            <Link v-if="openType" :href="addUrl" data-tour="add-file" class="sm:ms-auto max-sm:w-full">
                <AppButton variant="accent" class="w-full">+ {{ t('إضافة محتوى', 'Add content') }}</AppButton>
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
                <FillSite v-if="canFill" />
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
                                <AppBadge v-else class="whitespace-nowrap">{{ t('بلا محتوى بعد', 'Empty') }}</AppBadge>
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
                    <FillSite v-if="canFill" />
                </AppCard>
            </template>
        </template>

        <!-- Subject page -->
        <template v-else>
            <AppCard v-if="openType && !typeFiles.length">
                <div class="text-center py-6 space-y-3">
                    <p class="text-sm text-ink">{{ t('الخدمة جاهزة. أضف أول محتوى فيها، ولا يراها المعلم حتى تنشره.', 'The service is ready. Add its first content. Teachers see it once you publish.') }}</p>
                    <div v-if="canAdd" class="flex flex-wrap justify-center gap-2">
                        <Link :href="addUrl" data-tour="add-file"><AppButton variant="accent">+ {{ t('إضافة محتوى', 'Add content') }}</AppButton></Link>
                        <AppButton v-if="usedTypes.includes(openType)" variant="secondary" @click="removeService">{{ t('إزالة الخدمة', 'Remove service') }}</AppButton>
                    </div>
                </div>
            </AppCard>
            <div v-else-if="openType" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
                <StaffFile v-for="file in typeFiles" :key="file.id" :file="file" hide-type />
            </div>

            <template v-else>
                <template v-if="tab === 'types'">
                    <AppCard v-if="addingService" data-tour="form" :title="t('إضافة خدمة إلى المادة', 'Add a service to the subject')">
                        <form class="space-y-3" @submit.prevent="addService">
                            <label class="block space-y-1.5 sm:max-w-md">
                                <span class="block text-sm font-medium text-ink">{{ t('الخدمة', 'Service') }}</span>
                                <select v-model="serviceForm.content_type_id" required :class="selectClass">
                                    <AddOption kind="contentType" @added="serviceForm.content_type_id = $event" />
                                    <option value="" disabled>{{ t('اختر الخدمة', 'Choose a service') }}</option>
                                    <optgroup v-for="group in newServices" :key="group.key" :label="group.name">
                                        <option v-for="ct in group.types" :key="ct.id" :value="ct.id">{{ nameOf(ct) }}</option>
                                    </optgroup>
                                </select>
                                <span v-if="serviceForm.errors.content_type_id" class="block text-xs text-danger">{{ serviceForm.errors.content_type_id }}</span>
                            </label>
                            <div class="flex gap-2">
                                <AppButton type="submit" :disabled="serviceForm.processing || !serviceForm.content_type_id">{{ t('إضافة الخدمة', 'Add service') }}</AppButton>
                                <AppButton variant="secondary" @click="addingService = false">{{ t('إلغاء', 'Cancel') }}</AppButton>
                            </div>
                        </form>
                    </AppCard>
                    <FileTypeCards v-if="usedTypes.length" :types="usedTypes" :files="files" :url="typeUrl" />
                    <AppCard v-else-if="!addingService">
                        <div class="text-center py-6 space-y-3">
                            <p class="text-sm text-ink">{{ t('لا خدمات في هذه المادة بعد. أضف خدمة، ثم افتحها وأضف محتواها.', 'No services here yet. Add a service, then open it and add its content.') }}</p>
                            <AppButton v-if="canAdd" data-tour="add" variant="accent" @click="addingService = true">+ {{ t('إضافة خدمة', 'Add service') }}</AppButton>
                        </div>
                    </AppCard>
                </template>

                <!-- Weekly plan -->
                <AppCard v-else data-tour="weeks" :title="t('توزيع المنهج على الأسابيع', 'Weekly plan')">
                    <template v-if="canPlan && !addingWeek" #header>
                        <AppButton size="sm" @click="openWeekForm">+ {{ t('إضافة أسبوع', 'Add week') }}</AppButton>
                    </template>
                    <form v-if="addingWeek" class="grid grid-cols-1 sm:grid-cols-2 gap-3 pb-4 mb-4 border-b border-border-subtle" @submit.prevent="saveWeek">
                        <AppInput v-model="weekForm.week_number" type="number" :placeholder="t('مثال: 3', 'e.g. 3')" :label="t('رقم الأسبوع', 'Week number')" :error="weekForm.errors.week_number" required />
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
                                    <p v-if="week.notes" class="text-xs text-ink-secondary">{{ week.notes }}</p>
                                </div>
                            </div>
                            <ActionBar v-if="canPlan"><AppButton size="sm" variant="danger" @click="removeWeek(week)">{{ t('حذف', 'Delete') }}</AppButton></ActionBar>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-ink-muted text-center py-6">{{ t('لم يُضف توزيع لهذه المادة بعد.', 'No weekly plan yet.') }}</p>
                </AppCard>
            </template>
        </template>
    </AppLayout>
</template>
