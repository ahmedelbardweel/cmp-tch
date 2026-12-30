<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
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
    bookmarkedIds: Array,
    hasActiveSubscription: Boolean,
});

const { t, you, locale, nameOf, subjectName, filesCount } = useNames();

const isFavorite = (id) => props.bookmarkedIds.includes(id);

// Browsing outside "my subjects"
const browsing = ref(Boolean(props.place.grade_id && !props.curriculum));
watch(() => props.place.grade_id, (id) => { if (id && !props.curriculum) browsing.value = true; });

// Subject page
// The open service is in the address, so the back button returns to the cards
const page = usePage();
const tab = ref('types');
watch(() => props.curriculum?.id, () => { tab.value = 'types'; });
const usedTypes = computed(() => props.contentTypes.filter((ct) => props.files.some((f) => f.content_type_id === ct.id)));
const openType = computed(() => {
    const slug = new URLSearchParams(page.url.split('?')[1]).get('type');
    return usedTypes.value.find((ct) => ct.slug === slug);
});
const typeUrl = (ct) => `/library?curriculum_id=${props.curriculum.id}${ct ? `&type=${ct.slug}` : ''}`;
const shown = computed(() => props.files.filter((f) => f.content_type_id === openType.value?.id));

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
    if (props.choosing) return { title: you('اختر المواد التي تدرّسها', 'اختاري المواد التي تدرّسينها', 'Choose the subjects you teach'), intro: you('اضغط على كل مادة تدرّسها ثم احفظ. تظهر لك بعدها مباشرة، ويمكنك تغييرها متى شئت.', 'اضغطي على كل مادة تدرّسينها ثم احفظي. تظهر لكِ بعدها مباشرة، ويمكنكِ تغييرها متى شئتِ.', 'Tap every subject you teach, then save. You can change them whenever you like.'), back: props.mySubjects.length ? back : null };
    if (props.curriculum && openType.value) return { title: nameOf(openType.value), intro: [`${subjectName(props.curriculum)}${t('، ', ', ')}${nameOf(props.curriculum.grade)}`, filesCount(shown.value.length)].join(' · '), back: { href: typeUrl(), label: t('كل الخدمات', 'All services') } };
    if (props.curriculum) return { title: `${subjectName(props.curriculum)}${locale.value === 'ar' ? '، ' : ', '}${nameOf(props.curriculum.grade)}`, intro: [nameOf(props.curriculum.semester), filesCount(props.files.length)].join(' · ') + (props.files.length ? you('. اختر الخدمة.', '. اختاري الخدمة.', '. Choose a service.') : ''), back };
    return { title: t('موادي', 'My Subjects'), intro: you('افتح مادة، ثم اختر الخدمة التي تريدها.', 'افتحي مادة، ثم اختاري الخدمة التي تريدينها.', 'Open a subject, then choose the service you want.'), back: null };
});
</script>

<template>
    <Head :title="view.title" />

    <AppLayout :title="view.title" :intro="view.intro" :back="view.back">
        <!-- Everything that can be done on the page -->
        <template v-if="curriculum && !search && !choosing && !openType && tabs.length > 1" #toolbar>
            <div class="flex rounded-[5px] border border-border overflow-hidden max-sm:w-full" role="tablist">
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
                <Link href="/library?choose=1"><AppButton variant="secondary" class="w-full">{{ t('تعديل موادي', 'Edit my subjects') }}</AppButton></Link>
                <AppButton variant="secondary" :aria-expanded="browsing" @click="browsing = !browsing">{{ browsing ? t('إغلاق التصفح', 'Close') : t('مادة أخرى', 'Another subject') }}</AppButton>
            </div>
        </template>

        <!-- Search -->
        <template v-if="search">
            <div v-if="results.length" class="grid grid-cols-2 xl:grid-cols-3 gap-3">
                <TeacherFile v-for="file in results" :key="file.id" :file="file" :favorite="isFavorite(file.id)" :has-plan="hasActiveSubscription" show-place />
            </div>
            <AppCard v-else>
                <p class="text-sm text-ink-secondary text-center py-6">{{ you('جرّب كلمة أقصر، مثل: بايثون.', 'جرّبي كلمة أقصر، مثل: بايثون.', 'Try a shorter word, such as Python.') }}</p>
            </AppCard>
        </template>

        <!-- Choosing subjects -->
        <template v-else-if="choosing">
            <SubjectChooser data-tour="chooser" :stages="stages" :available="available" :chosen="mySubjects">
                <template #cancel>
                    <Link v-if="mySubjects.length" href="/library"><AppButton variant="secondary">{{ t('إلغاء', 'Cancel') }}</AppButton></Link>
                </template>
            </SubjectChooser>
        </template>

        <!-- Subject page -->
        <template v-else-if="curriculum">
            <div v-if="openType" class="grid grid-cols-2 xl:grid-cols-3 gap-3">
                <TeacherFile v-for="file in shown" :key="file.id" :file="file" :favorite="isFavorite(file.id)" :has-plan="hasActiveSubscription" />
            </div>

            <template v-else-if="tab === 'types'">
                <FileTypeCards v-if="files.length" :types="usedTypes" :files="files" :url="typeUrl" />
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
                <div class="grid grid-cols-2 lg:grid-cols-3 gap-3">
                    <SubjectCard v-for="row in ready" :key="row.id" :row="row" />
                </div>
            </section>

            <section data-tour="waiting-subjects" v-if="waiting.length" class="space-y-3">
                <h2 class="text-base font-bold text-ink">{{ t('مواد تُضاف ملفاتها لاحقًا', 'Subjects without files yet') }}</h2>
                <div class="grid grid-cols-2 lg:grid-cols-3 gap-3">
                    <SubjectCard v-for="row in waiting" :key="row.id" :row="row" />
                </div>
            </section>
        </template>
    </AppLayout>
</template>
