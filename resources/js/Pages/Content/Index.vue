<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import { wantsAdd } from '../../utils/quickAdd';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppSelect from '../../Components/UI/AppSelect.vue';
import AddOption from '../../Components/UI/AddOption.vue';
import ActionBar from '../../Components/UI/ActionBar.vue';
import FormCard from '../../Components/Form/FormCard.vue';
import FormSection from '../../Components/Form/FormSection.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import FillSite from '../../Components/Content/FillSite.vue';
import FilesBadge from '../../Components/Content/FilesBadge.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import AppIcon from '../../Components/UI/AppIcon.vue';
import CardArrow from '../../Components/UI/CardArrow.vue';
import FileTypeCards from '../../Components/Content/FileTypeCards.vue';
import FileSections from '../../Components/Content/FileSections.vue';
import InlineTitle from '../../Components/Content/InlineTitle.vue';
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
// Named sections inside the service
const renaming = ref('');
const canEdit = computed(() => can('content.update'));
const sectionUrl = computed(() => `/content/subjects/${props.curriculum.id}/services/${openType.value?.id}/section`);
const canAdd = computed(() => can('content.create'));
const addingService = ref(false);
const serviceForm = useForm({ content_type_id: '' });
const newServices = computed(() => props.contentTypes.filter((ct) => ct.is_active !== false && !usedTypes.value.includes(ct)));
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
                <FormCard
                    v-if="addingSubject"
                    data-tour="form"
                    :title="t('إضافة مادة إلى صف', 'Add a subject to a grade')"
                    :submit="t('إضافة المادة', 'Add subject')"
                    :busy="subjectForm.processing"
                    :disabled="!subjectForm.subject_id || !subjectForm.grade_id"
                    :error="Object.values(subjectForm.errors)[0]"
                    @submit="addSubject"
                    @cancel="addingSubject = false"
                >
                    <FormSection>
                        <AppSelect v-model="subjectForm.grade_id" :label="t('الصف', 'Grade')" required @update:model-value="subjectForm.academic_track_id = ''">
                            <AddOption
                                kind="grade"
                                :choices="{ field: 'educational_stage_id', label: t('المرحلة', 'Stage'), options: stages.map((s) => ({ id: s.id, label: nameOf(s) })) }"
                                @added="subjectForm.grade_id = $event; subjectForm.academic_track_id = ''"
                            />
                            <option value="" disabled>{{ t('اختر الصف', 'Choose a grade') }}</option>
                            <optgroup v-for="s in stages" :key="s.id" :label="nameOf(s)">
                                <option v-for="g in s.grades" :key="g.id" :value="g.id">{{ nameOf(g) }}</option>
                            </optgroup>
                        </AppSelect>
                        <AppSelect v-model="subjectForm.subject_id" :label="t('المادة', 'Subject')" required>
                            <AddOption kind="subject" @added="subjectForm.subject_id = $event" />
                            <option value="" disabled>{{ t('اختر المادة', 'Choose a subject') }}</option>
                            <option v-for="s in allSubjects" :key="s.id" :value="s.id">{{ nameOf(s) }}</option>
                        </AppSelect>
                        <AppSelect v-if="stage?.tracks?.length" v-model="subjectForm.academic_track_id" :label="t('المسار', 'Track')">
                            <AddOption kind="track" :extra="{ educational_stage_id: stage.id }" @added="subjectForm.academic_track_id = $event" />
                            <option value="">{{ t('جميع المسارات', 'All tracks') }}</option>
                            <option v-for="tr in stage.tracks" :key="tr.id" :value="tr.id">{{ nameOf(tr) }}</option>
                        </AppSelect>
                    </FormSection>
                </FormCard>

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
            <FileSections v-else-if="openType" :key="openType.id" :files="typeFiles" grid="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
                <template #actions="{ section }">
                    <InlineTitle
                        v-if="renaming === section.name"
                        method="patch"
                        :url="sectionUrl"
                        :value="section.name"
                        :extra="{ from: section.name }"
                        :label="t('اسم القسم', 'Section name')"
                        @close="renaming = ''"
                    />
                    <ActionBar v-else-if="canAdd || canEdit">
                        <Link v-if="canAdd" :href="`${addUrl}&section=${encodeURIComponent(section.name)}`">+ {{ t('إضافة محتوى للقسم', 'Add to this section') }}</Link>
                        <button v-if="canEdit" type="button" class="cursor-pointer" @click="renaming = section.name">{{ t('تعديل الاسم', 'Rename') }}</button>
                    </ActionBar>
                </template>
                <template #default="{ file }"><StaffFile :file="file" hide-type /></template>
            </FileSections>

            <template v-else>
                <template v-if="tab === 'types'">
                    <FormCard
                        v-if="addingService"
                        data-tour="form"
                        :title="t('إضافة خدمة إلى المادة', 'Add a service to the subject')"
                        :submit="t('إضافة الخدمة', 'Add service')"
                        :busy="serviceForm.processing"
                        :disabled="!serviceForm.content_type_id"
                        @submit="addService"
                        @cancel="addingService = false"
                    >
                        <FormSection>
                            <AppSelect v-model="serviceForm.content_type_id" class="wide" :label="t('الخدمة', 'Service')" :error="serviceForm.errors.content_type_id" required>
                                <AddOption kind="contentType" @added="serviceForm.content_type_id = $event" />
                                <option value="" disabled>{{ t('اختر الخدمة', 'Choose a service') }}</option>
                                <option v-for="ct in newServices" :key="ct.id" :value="ct.id">{{ nameOf(ct) }}</option>
                            </AppSelect>
                        </FormSection>
                    </FormCard>
                    <FileTypeCards v-if="usedTypes.length" :types="usedTypes" :files="files" :url="typeUrl" />
                    <AppCard v-else-if="!addingService">
                        <div class="text-center py-6 space-y-3">
                            <p class="text-sm text-ink">{{ t('لا خدمات في هذه المادة بعد. أضف خدمة، ثم افتحها وأضف محتواها.', 'No services here yet. Add a service, then open it and add its content.') }}</p>
                            <AppButton v-if="canAdd" data-tour="add" variant="accent" @click="addingService = true">+ {{ t('إضافة خدمة', 'Add service') }}</AppButton>
                        </div>
                    </AppCard>
                </template>

                <!-- Weekly plan -->
                <template v-else>
                <FormCard v-if="addingWeek" :title="t('أسبوع جديد', 'New week')" :submit="t('حفظ الأسبوع', 'Save week')" :busy="weekForm.processing" @submit="saveWeek" @cancel="addingWeek = false">
                    <FormSection>
                        <AppInput v-model="weekForm.week_number" type="number" min="1" dir="ltr" placeholder="3" :label="t('رقم الأسبوع', 'Week number')" :error="weekForm.errors.week_number" required />
                        <AppInput v-model="weekForm.title_ar" :placeholder="t('مثال: الجمل الشرطية', 'e.g. Conditions')" :label="t('العنوان', 'Title')" :error="weekForm.errors.title_ar" required />
                        <AppInput v-model="weekForm.notes" class="wide" :label="t('ملاحظات', 'Notes')" :placeholder="t('مثال: اختبار قصير', 'e.g. Short quiz')" :error="weekForm.errors.notes" />
                    </FormSection>
                </FormCard>
                <AppCard data-tour="weeks" :title="t('توزيع المنهج على الأسابيع', 'Weekly plan')">
                    <template v-if="canPlan && !addingWeek" #header>
                        <AppButton size="sm" @click="openWeekForm">+ {{ t('إضافة أسبوع', 'Add week') }}</AppButton>
                    </template>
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
        </template>
    </AppLayout>
</template>
