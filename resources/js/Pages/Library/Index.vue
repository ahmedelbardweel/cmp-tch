<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import { placeFiles } from '../../utils/placeFiles';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import AppIcon from '../../Components/UI/AppIcon.vue';
import PlacePicker from '../../Components/Content/PlacePicker.vue';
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

const { t, nameOf, titleOf, subjectName, filesCount } = useNames();

const words = ref(props.search || '');
const runSearch = () => router.get('/library', words.value.trim() ? { search: words.value.trim() } : {});
const isFavorite = (id) => props.bookmarkedIds.includes(id);

// Browsing outside "my subjects"
const browsing = ref(Boolean(props.place.grade_id && !props.curriculum));
watch(() => props.place.grade_id, (id) => { if (id && !props.curriculum) browsing.value = true; });

// Subject page
const type = ref('');
const tab = ref('lessons');
const openUnits = ref(new Set());
const units = computed(() => props.curriculum?.units || []);
const usedTypes = computed(() => props.contentTypes.filter((ct) => props.files.some((f) => f.content_type_id === ct.id)));
const shown = computed(() => (type.value ? props.files.filter((f) => f.content_type_id === type.value) : props.files));
const placed = computed(() => placeFiles(props.curriculum, shown.value));
const filesInUnit = (unit) =>
    (placed.value.byUnit[unit.id]?.length || 0) + (unit.lessons || []).reduce((n, l) => n + (placed.value.byLesson[l.id]?.length || 0), 0);
// With a type chosen, only the lessons that have it
const visibleUnits = computed(() => (type.value ? units.value.filter(filesInUnit) : units.value));
const visibleLessons = (unit) => (type.value ? unit.lessons.filter((l) => placed.value.byLesson[l.id]) : unit.lessons || []);

const toggleUnit = (id) => {
    const next = new Set(openUnits.value);
    next.has(id) ? next.delete(id) : next.add(id);
    openUnits.value = next;
};
watch(() => props.curriculum?.id, () => {
    type.value = '';
    tab.value = 'lessons';
    const first = units.value.find(filesInUnit) || units.value[0];
    openUnits.value = new Set(units.value.length <= 3 ? units.value.map((u) => u.id) : [first.id]);
}, { immediate: true });
const pickType = (id) => {
    type.value = id;
    if (id) openUnits.value = new Set(visibleUnits.value.map((u) => u.id));
};

const weeks = computed(() => props.curriculum?.weekly_distributions || []);
const chip = (on) => [
    'min-h-[40px] px-3.5 rounded-[5px] border text-sm font-medium transition-colors cursor-pointer',
    on ? 'bg-primary border-primary text-white' : 'bg-surface border-border text-ink-secondary hover:text-ink hover:border-primary',
];
const openMine = (row) => row.curriculum_id && router.get('/library', { curriculum_id: row.curriculum_id });
</script>

<template>
    <Head :title="t('موادي', 'My Subjects')" />

    <AppLayout :title="t('موادي', 'My Subjects')">
        <template #actions>
            <form class="flex gap-2 w-full sm:w-80" role="search" @submit.prevent="runSearch">
                <input
                    v-model="words"
                    type="search"
                    :aria-label="t('ابحث باسم الملف', 'Search files')"
                    :placeholder="t('ابحث باسم الملف', 'Search files')"
                    class="flex-1 min-w-0 min-h-[42px] rounded-[5px] border border-border bg-surface px-3 text-[16px] text-ink placeholder:text-ink-muted focus:outline-none focus:border-primary"
                />
                <AppButton type="submit" variant="secondary">{{ t('بحث', 'Search') }}</AppButton>
            </form>
        </template>

        <!-- Search -->
        <template v-if="search">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-bold text-ink">{{ t(`نتائج البحث عن «${search}»`, `Results for "${search}"`) }}</h2>
                <Link href="/library" class="text-sm text-ink-secondary underline underline-offset-4 hover:text-ink">{{ t('العودة إلى موادي', 'Back to my subjects') }}</Link>
            </div>
            <div v-if="results.length" class="space-y-3">
                <TeacherFile v-for="file in results" :key="file.id" :file="file" :favorite="isFavorite(file.id)" :has-plan="hasActiveSubscription" show-place />
            </div>
            <AppCard v-else>
                <p class="text-sm text-ink-secondary text-center py-6">{{ t('لا توجد ملفات بهذا الاسم.', 'No files match.') }}</p>
            </AppCard>
        </template>

        <!-- Choosing subjects -->
        <template v-else-if="choosing">
            <SubjectChooser :stages="stages" :available="available" :chosen="mySubjects">
                <template #cancel>
                    <Link v-if="mySubjects.length" href="/library"><AppButton variant="secondary">{{ t('إلغاء', 'Cancel') }}</AppButton></Link>
                </template>
            </SubjectChooser>
        </template>

        <!-- Subject page -->
        <template v-else-if="curriculum">
            <Link href="/library" class="inline-block text-sm text-ink-secondary underline underline-offset-4 hover:text-ink">{{ t('→ جميع موادي', '← All my subjects') }}</Link>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-ink">{{ subjectName(curriculum) }}</h2>
                    <p class="text-sm text-ink-secondary">{{ nameOf(curriculum.grade) }} · {{ nameOf(curriculum.semester) }} · {{ filesCount(files.length) }}</p>
                </div>
                <div v-if="weeks.length" class="flex rounded-[5px] border border-border overflow-hidden" role="tablist">
                    <button
                        v-for="[key, label] in [['lessons', t('الدروس والملفات', 'Lessons & files')], ['plan', t('توزيع المنهج', 'Weekly plan')]]"
                        :key="key"
                        type="button"
                        role="tab"
                        :aria-selected="tab === key"
                        :class="['min-h-[42px] px-4 text-sm font-medium transition-colors cursor-pointer', tab === key ? 'bg-primary text-white' : 'bg-surface text-ink-secondary hover:text-ink']"
                        @click="tab = key"
                    >{{ label }}</button>
                </div>
            </div>

            <template v-if="tab === 'lessons'">
                <div v-if="usedTypes.length > 1" class="flex flex-wrap gap-2" role="group" :aria-label="t('نوع الملف', 'File type')">
                    <button type="button" :aria-pressed="!type" :class="chip(!type)" @click="pickType('')">{{ t('جميع الأنواع', 'All types') }}</button>
                    <button v-for="ct in usedTypes" :key="ct.id" type="button" :aria-pressed="type === ct.id" :class="chip(type === ct.id)" @click="pickType(ct.id)">{{ nameOf(ct) }}</button>
                </div>

                <section v-for="unit in visibleUnits" :key="unit.id" class="rounded-[5px] border border-border bg-surface">
                    <button type="button" :aria-expanded="openUnits.has(unit.id)" class="w-full min-h-[52px] px-4 py-3 flex items-center gap-2.5 text-start cursor-pointer" @click="toggleUnit(unit.id)">
                        <AppIcon name="chevronDown" size="w-4 h-4" :class="['shrink-0 text-ink-muted transition-transform', openUnits.has(unit.id) ? 'rotate-180' : '']" />
                        <span class="flex-1 font-bold text-ink">{{ titleOf(unit) }}</span>
                        <span class="text-xs text-ink-muted">{{ filesCount(filesInUnit(unit)) }}</span>
                    </button>
                    <div v-if="openUnits.has(unit.id)" class="border-t border-border-subtle divide-y divide-border-subtle">
                        <div v-for="lesson in visibleLessons(unit)" :key="lesson.id" class="p-3 sm:p-4 space-y-3">
                            <h3 class="font-semibold text-ink">{{ titleOf(lesson) }}</h3>
                            <TeacherFile v-for="file in placed.byLesson[lesson.id]" :key="file.id" :file="file" :favorite="isFavorite(file.id)" :has-plan="hasActiveSubscription" />
                            <p v-if="!placed.byLesson[lesson.id]" class="text-xs text-ink-muted">{{ t('لا توجد ملفات بعد.', 'No files yet.') }}</p>
                        </div>
                        <div v-if="placed.byUnit[unit.id]" class="p-3 sm:p-4 space-y-3">
                            <h3 class="font-semibold text-ink">{{ t('ملفات عامة للوحدة', 'Files for the whole unit') }}</h3>
                            <TeacherFile v-for="file in placed.byUnit[unit.id]" :key="file.id" :file="file" :favorite="isFavorite(file.id)" :has-plan="hasActiveSubscription" />
                        </div>
                        <p v-if="!unit.lessons?.length && !placed.byUnit[unit.id]" class="p-4 text-xs text-ink-muted">{{ t('لا توجد دروس بعد.', 'No lessons yet.') }}</p>
                    </div>
                </section>

                <AppCard v-if="placed.general.length" :title="t('ملفات عامة للمادة', 'Files for the whole subject')">
                    <div class="space-y-3">
                        <TeacherFile v-for="file in placed.general" :key="file.id" :file="file" :favorite="isFavorite(file.id)" :has-plan="hasActiveSubscription" />
                    </div>
                </AppCard>

                <AppCard v-if="!units.length && !files.length">
                    <p class="text-sm text-ink-secondary text-center py-6">{{ t('لم تُضف دروس هذه المادة بعد.', 'This subject has no lessons yet.') }}</p>
                </AppCard>
            </template>

            <AppCard v-else :title="t('توزيع المنهج على الأسابيع', 'Weekly plan')">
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
            <div v-if="mySubjects.length" class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div v-if="semesters.length > 1" class="flex flex-wrap gap-2" role="group" :aria-label="t('الفصل الدراسي', 'Semester')">
                        <button v-for="s in semesters" :key="s.id" type="button" :aria-pressed="place.semester_id === s.id" :class="chip(place.semester_id === s.id)" @click="router.get('/library', { year_id: place.year_id, semester_id: s.id })">{{ nameOf(s) }}</button>
                    </div>
                    <Link href="/library?choose=1"><AppButton size="sm" variant="secondary">{{ t('تغيير موادي', 'Change my subjects') }}</AppButton></Link>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <button
                        v-for="row in mySubjects"
                        :key="row.id"
                        type="button"
                        :disabled="!row.curriculum_id"
                        class="text-start rounded-[5px] border border-border bg-surface p-4 enabled:hover:border-primary enabled:cursor-pointer transition-colors"
                        @click="openMine(row)"
                    >
                        <span class="block text-base font-bold text-ink">{{ subjectName(row) }}</span>
                        <span class="block text-sm text-ink-secondary mt-0.5">{{ nameOf(row.grade) }}</span>
                        <span class="block text-xs text-ink-muted mt-3">{{ row.curriculum_id ? filesCount(row.files_count) : t('لم تُضف لهذا الفصل بعد', 'Not added for this semester yet') }}</span>
                    </button>
                </div>
            </div>

            <AppCard v-if="browsing || !mySubjects.length" :title="t('تصفح مادة أخرى', 'Browse another subject')">
                <PlacePicker base="/library" :years="years" :semesters="semesters" :stages="stages" :place="place" :subjects="subjects" :curriculum="curriculum" />
            </AppCard>
            <AppButton v-else variant="secondary" @click="browsing = true">{{ t('تصفح مادة أخرى', 'Browse another subject') }}</AppButton>
        </template>
    </AppLayout>
</template>
