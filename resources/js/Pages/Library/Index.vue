<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import { useServiceGroup } from '../../composables/useServiceGroup';
import { arranged, inOrder, placeInto } from '../../utils/serviceLayout';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import FileSections from '../../Components/Content/FileSections.vue';
import ServiceGroups from '../../Components/Content/ServiceGroups.vue';
import ServiceArranger from '../../Components/Content/ServiceArranger.vue';
import AppIcon from '../../Components/UI/AppIcon.vue';
import FileTypeCards from '../../Components/Content/FileTypeCards.vue';
import PlacePicker from '../../Components/Content/PlacePicker.vue';
import SubjectCard from '../../Components/Content/SubjectCard.vue';
import SubjectChooser from '../../Components/Content/SubjectChooser.vue';
import TeacherFile from '../../Components/Content/TeacherFile.vue';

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
    mySubjects: Array,
    choosing: Boolean,
    available: Array,
    contentTypes: Array,
    // Null until the database is updated from the site
    serviceLayout: Object,
    hasActiveSubscription: Boolean,
});

const { t, you, locale, nameOf, subjectName, filesCount } = useNames();

// Browsing outside "my subjects"
const browsing = ref(Boolean(props.place.grade_id && !props.curriculum));
watch(() => props.place.grade_id, (id) => { if (id && !props.curriculum) browsing.value = true; });

// Subject page
// The open service is in the address, so the back button returns to the cards
const page = usePage();
const tab = ref('types');
const arranging = ref(false);
watch(() => props.curriculum?.id, () => { tab.value = 'types'; arranging.value = false; });
const usedTypes = computed(() => props.contentTypes.filter((ct) => props.files.some((f) => f.content_type_id === ct.id)));
const openType = computed(() => {
    const slug = new URLSearchParams(page.url.split('?')[1]).get('type');
    return usedTypes.value.find((ct) => ct.slug === slug);
});
const typeUrl = (ct) => `/library?curriculum_id=${props.curriculum.id}${ct ? `&type=${ct.slug}` : ''}`;
const shown = computed(() => props.files.filter((f) => f.content_type_id === openType.value?.id));

// The teacher's own order, hidden services and starred ones; shown at once, then saved
const layout = ref(props.serviceLayout);
watch(() => props.serviceLayout, (value) => { layout.value = value; });
const saving = ref(false);
const visible = computed(() => arranged(usedTypes.value, layout.value));
// One section of them, such as exams alone
const { groups, group, choose, within } = useServiceGroup(visible);
const cards = computed(() => within(visible.value));
const hiddenCount = computed(() => within(usedTypes.value).length - cards.value.length);
const isArranged = computed(() => ['order', 'hidden', 'starred'].some((key) => layout.value?.[key].length));
const saveLayout = (next, done) => {
    const before = layout.value;
    layout.value = next;
    saving.value = true;
    router.post('/library/services', next, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => done?.(),
        onError: () => { layout.value = before; },
        onFinish: () => { saving.value = false; },
    });
};
const star = ({ id }) => {
    const { starred } = layout.value;
    saveLayout({ ...layout.value, starred: starred.includes(id) ? starred.filter((x) => x !== id) : [...starred, id] });
};
const saveOrder = ({ ids, hidden }) => saveLayout({
    ...layout.value,
    order: placeInto(props.contentTypes, layout.value, ids),
    // What is hidden in other subjects stays hidden
    hidden: [...layout.value.hidden.filter((id) => !ids.includes(id)), ...hidden.filter((id) => ids.includes(id))],
}, () => { arranging.value = false; });
const resetLayout = () => saveLayout({ order: [], hidden: [], starred: [] }, () => { arranging.value = false; });

const weeks = computed(() => props.curriculum?.weekly_distributions || []);
const tabs = computed(() => [
    ['types', t('الخدمات', 'Services')],
    ...(weeks.value.length ? [['plan', t('توزيع المنهج', 'Weekly plan')]] : []),
]);
const ready = computed(() => props.mySubjects.filter((row) => row.curriculum_id && row.files_count));
const waiting = computed(() => props.mySubjects.filter((row) => !row.curriculum_id || !row.files_count));

// What the page is, in one line, for each thing it shows
const view = computed(() => {
    const back = { href: '/library', label: t('موادي', 'My subjects') };
    if (props.search) return { title: t('نتائج البحث', 'Search results'), intro: t(`«${props.search}»: ${props.results.length ? filesCount(props.results.length) : 'لا توجد ملفات بهذا الاسم'}`, `"${props.search}": ${filesCount(props.results.length)}`), back };
    if (props.choosing) return { title: you('اختر المواد التي تدرّسها', 'اختاري المواد التي تدرّسينها', 'Choose the subjects you teach'), intro: '', back: props.mySubjects.length ? back : null };
    if (props.curriculum && openType.value) return { title: nameOf(openType.value), intro: [`${subjectName(props.curriculum)}${t('، ', ', ')}${nameOf(props.curriculum.grade)}`, filesCount(shown.value.length)].join(' · '), back: { href: typeUrl(), label: t('كل الخدمات', 'All services') } };
    if (props.curriculum) return { title: `${subjectName(props.curriculum)}${locale.value === 'ar' ? '، ' : ', '}${nameOf(props.curriculum.grade)}`, intro: [nameOf(props.curriculum.semester), filesCount(props.files.length)].join(' · '), back };
    return { title: t('موادي', 'My Subjects'), intro: '', back: null };
});
</script>

<template>
    <Head :title="view.title" />

    <AppLayout :title="view.title" :intro="view.intro" :back="view.back">
        <!-- Everything that can be done on the page -->
        <template v-if="curriculum && !search && !choosing && !openType && (tabs.length > 1 || (layout && usedTypes.length > 1))" #toolbar>
            <div v-if="tabs.length > 1" class="flex rounded-[5px] border border-border overflow-hidden max-sm:w-full" role="tablist">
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
            <AppButton v-if="layout && usedTypes.length > 1 && tab === 'types'" data-tour="arrange" variant="secondary" class="sm:ms-auto max-sm:w-full" :aria-expanded="arranging" @click="arranging = !arranging">
                <AppIcon name="settings" size="w-4 h-4" class="text-accent" /> {{ t('ترتيب الخدمات', 'Arrange services') }}
            </AppButton>
        </template>
        <template v-else-if="!choosing && !curriculum && !search" #toolbar>
            <select
                v-if="semesters.length > 1"
                :value="place.semester_id"
                :aria-label="t('الفصل الدراسي', 'Semester')"
                class="min-h-[42px] rounded-[5px] border border-border bg-surface px-3 text-[16px] text-ink focus:outline-none focus:border-primary"
                @change="router.get('/library', { year_id: place.year_id, semester_id: $event.target.value })"
            >
                <option v-for="s in semesters" :key="s.id" :value="s.id">{{ nameOf(s) }}</option>
            </select>
            <div data-tour="choose" class="flex gap-2 max-sm:[&>*]:flex-1">
                <Link href="/library?choose=1"><AppButton action="edit" class="w-full">{{ t('تعديل موادي', 'Edit my subjects') }}</AppButton></Link>
                <AppButton :action="browsing ? 'cancel' : 'search'" variant="secondary" :aria-expanded="browsing" @click="browsing = !browsing">{{ browsing ? t('إغلاق التصفح', 'Close') : t('مادة أخرى', 'Another subject') }}</AppButton>
            </div>
        </template>

        <!-- Search -->
        <template v-if="search">
            <div v-if="results.length" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
                <TeacherFile v-for="file in results" :key="file.id" :file="file" :has-plan="hasActiveSubscription" show-place />
            </div>
            <AppCard v-else>
                <p class="text-sm text-ink-secondary text-center py-6">{{ you('جرّب كلمة أقصر، مثل: بايثون.', 'جرّبي كلمة أقصر، مثل: بايثون.', 'Try a shorter word, such as Python.') }}</p>
            </AppCard>
        </template>

        <!-- Choosing subjects -->
        <template v-else-if="choosing">
            <SubjectChooser data-tour="chooser" :stages="stages" :available="available" :chosen="mySubjects">
                <template #cancel>
                    <Link v-if="mySubjects.length" href="/library"><AppButton action="cancel">{{ t('إلغاء', 'Cancel') }}</AppButton></Link>
                </template>
            </SubjectChooser>
        </template>

        <!-- Subject page -->
        <template v-else-if="curriculum">
            <FileSections v-if="openType" v-slot="{ file }" grid="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3" :key="openType.id" :files="shown">
                <TeacherFile :file="file" :has-plan="hasActiveSubscription" />
            </FileSections>

            <template v-else-if="tab === 'types'">
                <ServiceArranger
                    v-if="arranging && layout"
                    :types="within(inOrder(usedTypes, layout))"
                    :hidden="layout.hidden"
                    :starred="layout.starred"
                    :busy="saving"
                    :can-reset="isArranged"
                    @save="saveOrder"
                    @reset="resetLayout"
                    @cancel="arranging = false"
                />
                <template v-else-if="files.length">
                    <ServiceGroups :groups="groups" :active="group" @choose="choose" />
                    <FileTypeCards v-if="cards.length" :types="cards" :files="files" :url="typeUrl" :starred="layout?.starred" @star="star" />
                    <p v-if="hiddenCount" class="text-sm text-ink-secondary text-center">
                        {{ t(`خدمات مخفية: ${hiddenCount}`, `Hidden services: ${hiddenCount}`) }}
                        <button type="button" class="min-h-[40px] px-2 font-semibold text-primary hover:underline cursor-pointer" @click="arranging = true">{{ t('إظهارها', 'Show') }}</button>
                    </p>
                </template>
                <AppCard v-else>
                    <p class="text-sm text-ink-secondary text-center py-6">{{ t('لم يُضف محتوى لهذه المادة بعد.', 'Nothing has been added to this subject yet.') }}</p>
                </AppCard>
            </template>

            <AppCard v-else data-tour="weeks" :title="t('توزيع المنهج على الأسابيع', 'Weekly plan')">
                <ul class="divide-y divide-border-subtle">
                    <li v-for="week in weeks" :key="week.id" class="py-3 flex items-center gap-3">
                        <AppBadge variant="primary" class="shrink-0">{{ t('الأسبوع', 'Week') }} {{ week.week_number }}</AppBadge>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-ink">{{ week.title_ar }}</p>
                            <p v-if="week.notes" class="text-xs text-ink-secondary">{{ week.notes }}</p>
                        </div>
                    </li>
                </ul>
            </AppCard>
        </template>

        <!-- My subjects -->
        <template v-else>
            <AppCard v-if="browsing || !mySubjects.length" :title="you('اختر الصف ثم المادة', 'اختاري الصف ثم المادة', 'Choose a grade, then a subject')">
                <PlacePicker base="/library" :years="years" :semesters="semesters" :stages="stages" :place="place" :subjects="subjects" :curriculum="curriculum" />
            </AppCard>

            <section data-tour="ready" v-if="ready.length" class="space-y-3">
                <h2 class="text-base font-bold text-ink">{{ t('مواد فيها ملفات', 'Subjects with files') }}</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                    <SubjectCard v-for="row in ready" :key="row.id" :row="row" :href="row.curriculum_id ? `/library?curriculum_id=${row.curriculum_id}` : undefined">
                        <AppBadge v-if="row.curriculum_id && row.files_count" :variant="row.subscribed ? 'success' : 'neutral'">{{ row.subscribed ? t('مفتوحة كلها', 'All open') : t('المجاني فقط', 'Free only') }}</AppBadge>
                    </SubjectCard>
                </div>
            </section>

            <section data-tour="waiting-subjects" v-if="waiting.length" class="space-y-3">
                <h2 class="text-base font-bold text-ink">{{ t('مواد تُضاف ملفاتها لاحقًا', 'Subjects without files yet') }}</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                    <SubjectCard v-for="row in waiting" :key="row.id" :row="row" :href="row.curriculum_id ? `/library?curriculum_id=${row.curriculum_id}` : undefined" />
                </div>
            </section>
        </template>
    </AppLayout>
</template>
