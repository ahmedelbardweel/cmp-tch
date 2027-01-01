<script setup>
import { computed, nextTick, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Search } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import Unfold from '../UI/Unfold.vue';

// «Are the files of my subject here?» A visitor sees how many there are; whoever is signed in goes straight to them.
const props = defineProps({ subjects: { type: Array, default: () => [] } });

const page = usePage();
const { t, nameOf, subjectName, filesCount } = useNames();
const signedIn = computed(() => Boolean(page.props.auth?.user));

const grade = ref('');
const subject = ref('');
const found = ref(null);
const missing = ref('');
const gradeField = ref(null);
const subjectField = ref(null);
const answer = ref(null);

const stages = computed(() => {
    const list = new Map();
    props.subjects.forEach((row) => {
        const key = row.stage?.id ?? 0;
        if (!list.has(key)) list.set(key, { key, name: nameOf(row.stage), grades: new Map() });
        list.get(key).grades.set(row.grade.id, nameOf(row.grade));
    });
    return [...list.values()].map((stage) => ({ ...stage, grades: [...stage.grades] }));
});
const ofGrade = computed(() => props.subjects.filter((row) => row.grade.id === grade.value));

const pickGrade = () => {
    found.value = null;
    missing.value = '';
    // The grade brings its subject: the first one that has files. Where a grade has several, it can still be changed
    subject.value = (ofGrade.value.find((row) => row.files_count) || ofGrade.value[0])?.id ?? '';
};
const pickSubject = () => {
    found.value = null;
    missing.value = '';
};

const show = () => {
    if (!grade.value || !subject.value) {
        missing.value = grade.value ? 'subject' : 'grade';
        (grade.value ? subjectField : gradeField).value?.focus();
        return;
    }
    const row = props.subjects.find((item) => item.id === subject.value);
    if (signedIn.value) {
        router.visit(`/library?curriculum_id=${row.id}`);
        return;
    }
    found.value = row;
    nextTick(() => answer.value?.focus({ preventScroll: true }));
};
</script>

<template>
    <section id="finder" class="home-wrap scroll-mt-24 pt-6 sm:pt-[60px]">
        <form class="rounded-card border border-border bg-surface p-5 sm:p-7" novalidate @submit.prevent="show">
            <h2 class="text-center text-[25px] sm:text-[32px] font-bold text-primary-dark leading-snug">{{ t('هل ملفات مادّتك هنا؟', 'Are your subject’s files here?') }}</h2>
            <p class="mt-1 text-center text-[15px] sm:text-[16px] text-ink-secondary leading-relaxed">{{ t('اختر صفّك وتتحدد مادّتك تلقائيًا للوصول إلى ملفات دروسك.', 'Choose your grade; your subject is set for you, and your lesson files are next.') }}</p>
            <div class="mt-4 grid md:grid-cols-[1fr_1fr_auto] gap-2.5 sm:gap-3.5">
                <select ref="gradeField" v-model="grade" class="home-select field w-full" :aria-label="t('الصف', 'Grade')" :aria-invalid="missing === 'grade' ? 'true' : undefined" aria-describedby="finder-note" @change="pickGrade">
                    <option value="" disabled>{{ t('اختر الصف', 'Choose a grade') }}</option>
                    <optgroup v-for="stage in stages" :key="stage.key" :label="stage.name">
                        <option v-for="[id, name] in stage.grades" :key="id" :value="id">{{ name }}</option>
                    </optgroup>
                </select>
                <select ref="subjectField" v-model="subject" class="home-select field w-full" :disabled="!grade" :aria-label="t('المادة', 'Subject')" :aria-invalid="missing === 'subject' ? 'true' : undefined" aria-describedby="finder-note" @change="pickSubject">
                    <option value="" disabled>{{ t('اختر المادة', 'Choose a subject') }}</option>
                    <option v-for="row in ofGrade" :key="row.id" :value="row.id">{{ subjectName(row) }}</option>
                </select>
                <button type="submit" class="home-btn bg-primary hover:bg-primary-hover text-white md:min-w-[172px]">
                    {{ t('عرض الدروس', 'Show lessons') }}
                    <Search class="w-4 h-4 shrink-0" :stroke-width="2" aria-hidden="true" />
                </button>
            </div>
            <p id="finder-note" role="status" :class="missing ? 'mt-3 text-sm text-danger' : 'sr-only'">{{ missing === 'grade' ? t('اختر الصف أولًا.', 'Choose a grade first.') : missing ? t('اختر المادة أولًا.', 'Choose a subject first.') : '' }}</p>

            <Unfold>
                <div v-if="found" ref="answer" tabindex="-1" class="mt-5 pt-5 border-t border-border flex flex-col lg:flex-row lg:items-center justify-between gap-4 outline-none">
                    <div class="min-w-0">
                        <p class="text-lg font-bold text-ink leading-relaxed">{{ subjectName(found) }}<span class="font-medium text-ink-secondary">، {{ nameOf(found.grade) }}</span></p>
                        <p class="text-[15px] text-ink-secondary">{{ found.files_count ? t(`في المكتبة الآن: ${filesCount(found.files_count)}`, `In the library now: ${filesCount(found.files_count)}`) : t('لا توجد ملفات منشورة لهذه المادة بعد.', 'No files are published for this subject yet.') }}</p>
                    </div>
                    <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 sm:gap-3">
                        <Link href="/register" class="home-btn bg-logo hover:bg-logo-hover text-on-accent">{{ t('أنشئ حسابًا لفتحها', 'Create an account to open them') }}<ArrowLeft class="w-[18px] h-[18px] shrink-0 ltr:rotate-180" :stroke-width="2" aria-hidden="true" /></Link>
                        <Link :href="`/library?curriculum_id=${found.id}`" class="home-btn border border-border-strong text-ink hover:bg-surface-subtle">{{ t('لديّ حساب', 'I have an account') }}</Link>
                    </div>
                </div>
            </Unfold>
        </form>
    </section>
</template>
