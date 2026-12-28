<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import { placeFiles } from '../../utils/placeFiles';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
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
    bookmarkedIds: Array,
    hasActiveSubscription: Boolean,
});

const { t, locale, nameOf, titleOf, subjectName, filesCount } = useNames();

const words = ref(props.search || '');
const runSearch = () => router.get('/library', words.value.trim() ? { search: words.value.trim() } : {});
const isFavorite = (id) => props.bookmarkedIds.includes(id);

// Browsing outside "my subjects"
const browsing = ref(Boolean(props.place.grade_id && !props.curriculum));
watch(() => props.place.grade_id, (id) => { if (id && !props.curriculum) browsing.value = true; });

// Subject page
// The open type is in the address, so the back button returns to the cards
const page = usePage();
const tab = ref('types');
const openUnits = ref(new Set());
const units = computed(() => props.curriculum?.units || []);
const usedTypes = computed(() => props.contentTypes.filter((ct) => props.files.some((f) => f.content_type_id === ct.id)));
const openType = computed(() => {
    const slug = new URLSearchParams(page.url.split('?')[1]).get('type');
    return usedTypes.value.find((ct) => ct.slug === slug);
});
const type = computed(() => openType.value?.id);
const typeUrl = (ct) => `/library?curriculum_id=${props.curriculum.id}${ct ? `&type=${ct.slug}` : ''}`;
const shown = computed(() => (type.value ? props.files.filter((f) => f.content_type_id === type.value) : props.files));
const placed = computed(() => placeFiles(props.curriculum, shown.value));
const filesInUnit = (unit) =>
    (placed.value.byUnit[unit.id]?.length || 0) + (unit.lessons || []).reduce((n, l) => n + (placed.value.byLesson[l.id]?.length || 0), 0);
// Units and lessons with files come first; the others are only named, so they do not hide them
const visibleUnits = computed(() => units.value.filter(filesInUnit));
const visibleLessons = (unit) => (unit.lessons || []).filter((l) => placed.value.byLesson[l.id]);
const emptyLessons = (unit) => (type.value ? [] : (unit.lessons || []).filter((l) => !placed.value.byLesson[l.id]));
const emptyUnits = computed(() => (type.value ? [] : units.value.filter((u) => !filesInUnit(u))));
const names = (list) => list.map(titleOf).filter(Boolean).join(t('، ', ', '));

const toggleUnit = (id) => {
    const next = new Set(openUnits.value);
    next.has(id) ? next.delete(id) : next.add(id);
    openUnits.value = next;
};
watch(() => props.curriculum?.id, () => { tab.value = props.files?.length ? 'types' : 'lessons'; }, { immediate: true });
watch(() => [props.curriculum?.id, type.value], () => {
    const withFiles = units.value.filter(filesInUnit);
    openUnits.value = new Set((type.value || withFiles.length <= 3 ? withFiles : withFiles.slice(0, 1)).map((u) => u.id));
}, { immediate: true });

const weeks = computed(() => props.curriculum?.weekly_distributions || []);
const tabs = computed(() => [
    ...(props.files?.length ? [['types', t('أنواع الملفات', 'File types')]] : []),
    ['lessons', t('الدروس', 'Lessons')],
    ...(weeks.value.length ? [['plan', t('توزيع المنهج', 'Weekly plan')]] : []),
]);
const ready = computed(() => props.mySubjects.filter((row) => row.curriculum_id && row.files_count));
const waiting = computed(() => props.mySubjects.filter((row) => !row.curriculum_id || !row.files_count));

// What the page is, in one line, for each thing it shows
const view = computed(() => {
    const back = { href: '/library', label: t('موادي', 'My subjects') };
    if (props.search) return { title: t('نتائج البحث', 'Search results'), intro: t(`«${props.search}»: ${props.results.length ? filesCount(props.results.length) : 'لا توجد ملفات بهذا الاسم'}`, `"${props.search}": ${filesCount(props.results.length)}`), back };
    if (props.choosing) return { title: t('اختر المواد التي تدرّسها', 'Choose the subjects you teach'), intro: t('اضغط على كل مادة تدرّسها ثم احفظ. تظهر لك بعدها مباشرة، ويمكنك تغييرها متى شئت.', 'Tap every subject you teach, then save. You can change them whenever you like.'), back: props.mySubjects.length ? back : null };
    if (props.curriculum && openType.value) return { title: nameOf(openType.value), intro: [`${subjectName(props.curriculum)}${t('، ', ', ')}${nameOf(props.curriculum.grade)}`, filesCount(shown.value.length)].join(' · '), back: { href: typeUrl(), label: t('كل أنواع الملفات', 'All file types') } };
    if (props.curriculum) return { title: `${subjectName(props.curriculum)}${locale.value === 'ar' ? '، ' : ', '}${nameOf(props.curriculum.grade)}`, intro: [nameOf(props.curriculum.semester), filesCount(props.files.length)].join(' · ') + t('. اختر نوع الملف أو الدرس.', '. Pick a file type or a lesson.'), back };
    return { title: t('موادي', 'My Subjects'), intro: t('افتح مادة لتجد ملفاتها مرتبة حسب الوحدة والدرس.', 'Open a subject to find its files by unit and lesson.'), back: null };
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
        <template v-else-if="!choosing && !curriculum" #toolbar>
            <form class="flex gap-2 flex-1 min-w-0 sm:min-w-64" role="search" @submit.prevent="runSearch">
                <input
                    v-model="words"
                    type="search"
                    :aria-label="t('ابحث باسم الملف', 'Search files')"
                    :placeholder="t('ابحث عن ملف، مثال: بايثون', 'Search files, e.g. Python')"
                    class="flex-1 min-w-0 min-h-[42px] rounded-[5px] border border-border bg-surface px-3 text-[16px] text-ink placeholder:text-ink-muted focus:outline-none focus:border-primary"
                />
                <AppButton type="submit">{{ t('بحث', 'Search') }}</AppButton>
            </form>
            <select
                v-if="!search && semesters.length > 1"
                :value="place.semester_id"
                :aria-label="t('الفصل الدراسي', 'Semester')"
                class="min-h-[42px] rounded-[5px] border border-border bg-surface px-3 text-[16px] text-ink focus:outline-none focus:border-primary"
                @change="router.get('/library', { year_id: place.year_id, semester_id: $event.target.value })"
            >
                <option v-for="s in semesters" :key="s.id" :value="s.id">{{ nameOf(s) }}</option>
            </select>
            <div v-if="!search" data-tour="choose" class="flex gap-2 max-sm:[&>*]:flex-1">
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
                <p class="text-sm text-ink-secondary text-center py-6">{{ t('جرّب كلمة أقصر، مثل اسم الدرس فقط.', 'Try a shorter word, such as the lesson name.') }}</p>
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
            <template v-if="tab === 'types' && !openType">
                <FileTypeCards :types="usedTypes" :files="files" :url="typeUrl" />
            </template>

            <template v-else-if="openType || tab === 'lessons'">
                <section v-for="unit in visibleUnits" data-tour="unit" :key="unit.id" class="rounded-[5px] border border-border bg-surface">
                    <button type="button" :aria-expanded="openUnits.has(unit.id)" class="w-full min-h-[52px] px-4 py-3 flex items-center gap-2.5 text-start cursor-pointer" @click="toggleUnit(unit.id)">
                        <AppIcon name="chevronDown" size="w-4 h-4" :class="['shrink-0 text-ink-muted transition-transform', openUnits.has(unit.id) ? 'rotate-180' : '']" />
                        <span class="flex-1 font-bold text-ink">{{ titleOf(unit) }}</span>
                        <span class="text-xs text-ink-muted">{{ filesCount(filesInUnit(unit)) }}</span>
                    </button>
                    <div v-if="openUnits.has(unit.id)" class="border-t border-border-subtle divide-y divide-border-subtle">
                        <div v-for="lesson in visibleLessons(unit)" :key="lesson.id" class="p-3 sm:p-4 space-y-3">
                            <h3 class="font-semibold text-ink">{{ titleOf(lesson) }}</h3>
                            <div class="grid grid-cols-2 xl:grid-cols-3 gap-3">
                                <TeacherFile v-for="file in placed.byLesson[lesson.id]" :key="file.id" :file="file" :favorite="isFavorite(file.id)" :has-plan="hasActiveSubscription" />
                            </div>
                        </div>
                        <div v-if="placed.byUnit[unit.id]" class="p-3 sm:p-4 space-y-3">
                            <h3 class="font-semibold text-ink">{{ t('ملفات عامة للوحدة', 'Files for the whole unit') }}</h3>
                            <div class="grid grid-cols-2 xl:grid-cols-3 gap-3">
                                <TeacherFile v-for="file in placed.byUnit[unit.id]" :key="file.id" :file="file" :favorite="isFavorite(file.id)" :has-plan="hasActiveSubscription" />
                            </div>
                        </div>
                        <p v-if="emptyLessons(unit).length" class="px-4 py-3 text-xs text-ink-secondary leading-relaxed">{{ t('دروس تُضاف ملفاتها لاحقًا:', 'Lessons without files yet:') }} {{ names(emptyLessons(unit)) }}</p>
                    </div>
                </section>

                <AppCard v-if="placed.general.length" :title="t('ملفات عامة للمادة', 'Files for the whole subject')">
                    <div class="grid grid-cols-2 xl:grid-cols-3 gap-3">
                        <TeacherFile v-for="file in placed.general" :key="file.id" :file="file" :favorite="isFavorite(file.id)" :has-plan="hasActiveSubscription" />
                    </div>
                </AppCard>

                <div v-if="emptyUnits.length" class="rounded-[5px] border border-dashed border-border-strong px-4 py-3 text-sm text-ink-secondary leading-relaxed">
                    <span class="font-semibold text-ink">{{ t('وحدات تُضاف ملفاتها لاحقًا:', 'Units without files yet:') }}</span> {{ names(emptyUnits) }}
                </div>

                <AppCard v-if="!units.length && !files.length">
                    <p class="text-sm text-ink-secondary text-center py-6">{{ t('لم تُضف دروس هذه المادة بعد.', 'This subject has no lessons yet.') }}</p>
                </AppCard>
            </template>

            <AppCard v-else data-tour="weeks" :title="t('توزيع المنهج على الأسابيع', 'Weekly plan')">
                <ul class="divide-y divide-border-subtle">
                    <li v-for="week in weeks" :key="week.id" class="py-3 flex items-center gap-3">
                        <AppBadge variant="primary" class="shrink-0">{{ t('الأسبوع', 'Week') }} {{ week.week_number }}</AppBadge>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-ink">{{ week.title_ar }}</p>
                            <p v-if="week.lesson || week.notes" class="text-xs text-ink-secondary">{{ [titleOf(week.lesson), week.notes].filter(Boolean).join(' · ') }}</p>
                        </div>
                    </li>
                </ul>
            </AppCard>
        </template>

        <!-- My subjects -->
        <template v-else>
            <AppCard v-if="browsing || !mySubjects.length" :title="t('اختر الصف ثم المادة', 'Choose a grade, then a subject')">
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
