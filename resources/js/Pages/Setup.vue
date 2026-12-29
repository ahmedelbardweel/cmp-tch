<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Check } from 'lucide-vue-next';
import { useNames } from '../composables/useNames';
import { groupTypes } from '../utils/fileTypeGroups';
import AppAlert from '../Components/UI/AppAlert.vue';
import AppButton from '../Components/UI/AppButton.vue';
import AppIcon from '../Components/UI/AppIcon.vue';
import AppInput from '../Components/UI/AppInput.vue';
import BrandLogo from '../Components/UI/BrandLogo.vue';
import ThemeLocaleControls from '../Components/UI/ThemeLocaleControls.vue';
import SetupAdd from '../Components/Setup/SetupAdd.vue';
import SetupNames from '../Components/Setup/SetupNames.vue';

const props = defineProps({
    stages: Array,
    tracks: Array,
    subjects: Array,
    years: Array,
    contentTypes: Array,
    contact: Object,
    used: Object,
});

const page = usePage();
const { t, locale, nameOf } = useNames();

const steps = computed(() => [
    { key: 'stages', icon: 'edu', name: t('المراحل', 'Stages'), title: t('المراحل والصفوف', 'Stages and grades'), text: t('هذه المراحل التي يدرّسها معلمو الموقع، وتحت كل مرحلة صفوفها. راجعها وأضف الناقص.', 'The stages taught on the site, each with its grades. Check them and add what is missing.') },
    { key: 'subjects', icon: 'library', name: t('المواد', 'Subjects'), title: t('مواد الحاسب', 'Computer subjects'), text: t('أسماء المواد فقط. بعد التجهيز تربط كل مادة بصفها وتضيف دروسها.', 'Only the names. After the setup you add each one to its grade with its lessons.') },
    { key: 'year', icon: 'calendar', name: t('العام والفصل', 'Year'), title: t('العام والفصل الحالي', 'Current year and semester'), text: t('يفتح الموقع للمعلمين على الفصل الذي تختاره هنا.', 'The site opens for teachers on the semester you choose here.') },
    { key: 'types', icon: 'file', name: t('أنواع الملفات', 'File types'), title: t('أنواع الملفات', 'File types'), text: t('يختار المعلم منها عندما يبحث عن ملف، مثل ورقة عمل أو عرض.', 'Teachers choose from these when they look for a file, such as a worksheet or slides.') },
    { key: 'contact', icon: 'message', name: t('بيانات التواصل', 'Contact'), title: t('بيانات التواصل', 'Contact details'), text: t('تظهر للزوار في قسم «تواصل معنا». اترك الحقل فارغًا إن لم ترد إظهاره.', 'Visitors see these in "Contact us". Leave a field empty to hide it.') },
]);

// at: -1 is the welcome, then the steps, then the end. Kept so the steps continue where they stopped.
const KEY = 'cmptch_setup_step';
const saved = () => {
    try {
        return Number(localStorage.getItem(KEY) ?? -1);
    } catch {
        return -1;
    }
};
const at = ref(Math.min(Math.max(saved(), -1), 5));
const step = computed(() => steps.value[at.value]);
const done = computed(() => at.value >= steps.value.length);
const titleRef = ref(null);
watch(at, async (value) => {
    try {
        localStorage.setItem(KEY, value);
    } catch {
        // Storage unavailable
    }
    await nextTick();
    window.scrollTo(0, 0);
    titleRef.value?.focus({ preventScroll: true });
});

const contactForm = useForm({ contact_email: '', contact_phone: '', contact_whatsapp: '', contact_location_ar: '' });
Object.keys(props.contact).forEach((key) => { contactForm[key] = props.contact[key] || ''; });

const next = () => {
    if (step.value?.key === 'contact') return contactForm.put('/setup/contact', { preserveScroll: true, onSuccess: () => { at.value += 1; } });
    at.value += 1;
};

const finishing = ref(false);
const finish = () => router.post('/setup/finish', {}, {
    onStart: () => { finishing.value = true; },
    onSuccess: () => {
        try {
            localStorage.removeItem(KEY);
        } catch {
            // Storage unavailable
        }
    },
    onFinish: () => { finishing.value = false; },
});
const skip = () => {
    if (confirm(t('لن تظهر هذه الخطوات مرة أخرى. تجد كل شيء لاحقًا في القائمة الجانبية. هل تريد التخطي؟', 'These steps will not open again. You can find everything later in the side menu. Skip them?'))) finish();
};

// Deleting a stage takes its grades with it, so only an empty one can be deleted here
const removeStage = (stage) => {
    if (confirm(t(`هل تريد حذف مرحلة «${nameOf(stage)}»؟`, `Delete the stage "${nameOf(stage)}"?`))) router.delete(`/edu/stages/${stage.id}`, { preserveScroll: true });
};
const tracksOf = (stage) => props.tracks.filter((track) => track.educational_stage_id === stage?.id);
const generalTracks = computed(() => props.tracks.filter((track) => !track.educational_stage_id));
const year = computed(() => props.years.find((row) => row.is_current) || props.years[0]);
const choosing = ref(false);
const choose = (url) => router.patch(url, {}, { preserveScroll: true, onStart: () => { choosing.value = true; }, onFinish: () => { choosing.value = false; } });
const groups = computed(() => groupTypes(props.contentTypes, locale.value));

const summary = computed(() => [
    [t('المراحل', 'Stages'), props.stages.length],
    [t('الصفوف', 'Grades'), props.stages.reduce((sum, row) => sum + row.grades.length, 0)],
    [t('المواد', 'Subjects'), props.subjects.length],
    [t('أنواع الملفات', 'File types'), props.contentTypes.length],
]);
const box = 'rounded-[5px] border border-border bg-surface p-4 sm:p-5';
const choice = (on) => ['min-h-[44px] px-4 inline-flex items-center gap-2 rounded-[5px] border text-sm transition-colors cursor-pointer disabled:opacity-60', on ? 'border-primary bg-primary-soft text-primary-dark font-semibold' : 'border-border bg-surface text-ink hover:bg-surface-subtle'];
</script>

<template>
    <Head :title="t('تجهيز الموقع', 'Site setup')" />

    <div class="min-h-dvh bg-canvas flex flex-col">
        <header class="bg-surface border-b border-border">
            <div class="max-w-3xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
                <BrandLogo size="sm" />
                <div class="flex items-center gap-1.5">
                    <button v-if="!done" type="button" :disabled="finishing" class="min-h-[40px] px-2.5 text-sm text-ink-secondary hover:text-ink cursor-pointer" @click="skip">{{ t('تخطي', 'Skip') }}</button>
                    <ThemeLocaleControls />
                </div>
            </div>
        </header>

        <!-- Where the person is -->
        <nav v-if="step" :aria-label="t('خطوات التجهيز', 'Setup steps')" class="bg-surface border-b border-border">
            <div class="max-w-3xl mx-auto px-4 sm:px-6 py-3">
                <div class="sm:hidden space-y-2">
                    <p class="text-sm text-ink-secondary">{{ t(`الخطوة ${at + 1} من ${steps.length}`, `Step ${at + 1} of ${steps.length}`) }}</p>
                    <div class="h-1.5 rounded-full bg-primary-soft overflow-hidden"><div class="h-full bg-accent motion-safe:transition-all" :style="{ width: `${((at + 1) / steps.length) * 100}%` }" /></div>
                </div>
                <ol class="hidden sm:grid grid-cols-5 gap-2">
                    <li v-for="(row, n) in steps" :key="row.key">
                        <button
                            type="button"
                            :disabled="n >= at"
                            :aria-current="n === at ? 'step' : undefined"
                            :class="['w-full flex items-center gap-2 text-xs text-start enabled:cursor-pointer enabled:hover:text-ink', n === at ? 'text-ink font-semibold' : 'text-ink-secondary']"
                            @click="at = n"
                        >
                            <span :class="['w-7 h-7 rounded-full inline-flex items-center justify-center shrink-0 border', n < at ? 'bg-success-soft border-success/30 text-success' : n === at ? 'bg-accent border-accent text-white' : 'border-border text-ink-muted']">
                                <Check v-if="n < at" class="w-3.5 h-3.5" :stroke-width="2.5" aria-hidden="true" />
                                <template v-else>{{ n + 1 }}</template>
                            </span>
                            {{ row.name }}
                        </button>
                    </li>
                </ol>
            </div>
        </nav>

        <main class="flex-1 w-full max-w-3xl mx-auto px-4 sm:px-6 py-6 sm:py-8">
            <!-- Welcome and end -->
            <div v-if="!step" class="py-8 sm:py-14 flex flex-col items-center text-center gap-4">
                <span :class="['w-16 h-16 rounded-[5px] inline-flex items-center justify-center', done ? 'bg-success-soft text-success' : 'bg-primary-soft text-primary-dark']">
                    <Check v-if="done" class="w-8 h-8" :stroke-width="1.75" aria-hidden="true" />
                    <AppIcon v-else name="settings" size="w-8 h-8" />
                </span>
                <h1 ref="titleRef" tabindex="-1" class="text-2xl font-bold text-primary-dark focus:outline-none">{{ done ? t('الموقع جاهز', 'The site is ready') : t('أهلًا بك، لنجهّز الموقع', 'Welcome, let us set up the site') }}</h1>
                <p class="max-w-md text-sm sm:text-base text-ink-secondary leading-relaxed">
                    {{ done
                        ? t('خطوتك التالية: ربط المواد بصفوفها ورفع ملفاتها من «المواد والملفات». وتعدّل ما جهّزته هنا في أي وقت من القائمة الجانبية.', 'Next, add subjects to their grades and upload files from "Subjects & Files". You can edit what you set here any time from the side menu.')
                        : t('خمس خطوات قصيرة للأشياء الثابتة التي يُبنى عليها الموقع. كل ما تضيفه يُحفظ مباشرة، وتظهر لك هذه الخطوات مرة واحدة فقط.', 'Five short steps for the basics the site is built on. What you add is saved at once, and these steps appear only one time.') }}
                </p>
                <dl v-if="done" class="w-full max-w-md grid grid-cols-2 sm:grid-cols-4 gap-2">
                    <div v-for="[name, count] in summary" :key="name" class="rounded-[5px] border border-border bg-surface p-3">
                        <dd class="text-xl font-bold text-primary-dark tabular-nums">{{ count }}</dd>
                        <dt class="text-xs text-ink-secondary">{{ name }}</dt>
                    </div>
                </dl>
                <ol v-else class="w-full max-w-md grid gap-2 text-start">
                    <li v-for="row in steps" :key="row.key" class="flex items-center gap-3 rounded-[5px] border border-border bg-surface p-3">
                        <span class="w-9 h-9 rounded-[5px] bg-primary-soft text-primary-dark inline-flex items-center justify-center shrink-0"><AppIcon :name="row.icon" size="w-4 h-4" /></span>
                        <span class="text-sm font-medium text-ink">{{ row.title }}</span>
                    </li>
                </ol>
                <div class="w-full max-w-md flex flex-col sm:flex-row justify-center gap-2 pt-2">
                    <AppButton v-if="done" variant="primary" class="min-h-[44px] sm:min-w-44" :disabled="finishing" @click="finish">{{ t('الدخول إلى لوحة التحكم', 'Go to the dashboard') }}</AppButton>
                    <AppButton v-if="done" variant="secondary" class="min-h-[44px]" @click="at -= 1">{{ t('السابق', 'Back') }}</AppButton>
                    <AppButton v-if="!done" variant="primary" class="min-h-[44px] sm:min-w-44" @click="next">{{ t('ابدأ التجهيز', 'Start') }}</AppButton>
                </div>
            </div>

            <div v-else class="space-y-4 sm:space-y-5">
                <div>
                    <h1 ref="titleRef" tabindex="-1" class="text-xl sm:text-2xl font-bold text-primary-dark focus:outline-none">{{ step.title }}</h1>
                    <p class="mt-1 text-sm text-ink-secondary leading-relaxed">{{ step.text }}</p>
                </div>
                <AppAlert v-if="page.props.flash?.error" variant="danger">{{ page.props.flash.error }}</AppAlert>

                <template v-if="step.key === 'stages'">
                    <section v-for="stage in stages" :key="stage.id" :class="[box, 'space-y-3']">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-base font-bold text-ink">{{ nameOf(stage) }}</h2>
                            <button v-if="!stage.grades.length && !tracksOf(stage).length" type="button" class="min-h-[40px] px-2 text-sm text-danger hover:underline cursor-pointer" @click="removeStage(stage)">{{ t('حذف المرحلة', 'Delete stage') }}</button>
                        </div>
                        <SetupNames :items="stage.grades" url="/edu/grades" :used="used.grades" />
                        <SetupAdd url="/edu/grades" :data="{ educational_stage_id: stage.id }" :label="t('صف', 'Grade')" :placeholder="t('مثال: الصف الأول', 'e.g. Grade 7')" />
                        <div v-if="stage.has_tracks" class="pt-3 border-t border-border-subtle space-y-3">
                            <h3 class="text-sm font-semibold text-ink">{{ t('المسارات', 'Tracks') }}</h3>
                            <SetupNames :items="tracksOf(stage)" url="/edu/tracks" :used="used.tracks" />
                            <SetupAdd url="/edu/tracks" :data="{ educational_stage_id: stage.id }" :label="t('مسار', 'Track')" :placeholder="t('مثال: المسار العام', 'e.g. General track')" />
                        </div>
                    </section>
                    <section v-if="generalTracks.length" :class="[box, 'space-y-3']">
                        <h2 class="text-base font-bold text-ink">{{ t('مسارات عامة', 'General tracks') }}</h2>
                        <SetupNames :items="generalTracks" url="/edu/tracks" :used="used.tracks" />
                    </section>
                    <section :class="[box, 'space-y-3']">
                        <h2 class="text-base font-bold text-ink">{{ stages.length ? t('مرحلة أخرى', 'Another stage') : t('أضف أول مرحلة', 'Add the first stage') }}</h2>
                        <SetupAdd url="/edu/stages" :label="t('مرحلة', 'Stage')" :placeholder="t('مثال: المتوسطة', 'e.g. Middle school')" />
                    </section>
                </template>

                <section v-else-if="step.key === 'subjects'" :class="[box, 'space-y-3']">
                    <SetupNames :items="subjects" url="/edu/subjects" :used="used.subjects" />
                    <SetupAdd url="/edu/subjects" :label="t('مادة', 'Subject')" :placeholder="t('مثال: المهارات الرقمية', 'e.g. Digital Skills')" />
                </section>

                <template v-else-if="step.key === 'year'">
                    <section :class="[box, 'space-y-3']">
                        <h2 class="text-base font-bold text-ink">{{ t('العام الدراسي', 'School year') }}</h2>
                        <div v-if="years.length" class="flex flex-wrap gap-2">
                            <button v-for="row in years" :key="row.id" type="button" :disabled="choosing" :aria-pressed="row.is_current" :class="choice(row.is_current)" @click="row.is_current || choose(`/curriculum/years/${row.id}/current`)">
                                <Check v-if="row.is_current" class="w-4 h-4" :stroke-width="2" aria-hidden="true" />{{ nameOf(row) }}
                            </button>
                        </div>
                        <!-- A later year is made from the years page, which copies the subjects and lessons into it -->
                        <SetupAdd v-else url="/curriculum/years" :data="{ is_current: true }" :label="t('عام', 'Year')" :placeholder="t('مثال: 1448 هـ', 'e.g. 2026–2027')" />
                    </section>
                    <section v-if="year" :class="[box, 'space-y-3']">
                        <h2 class="text-base font-bold text-ink">{{ t('الفصل الذي نحن فيه الآن', 'The semester we are in now') }}</h2>
                        <div v-if="year.semesters.length" class="flex flex-wrap gap-2">
                            <button v-for="row in year.semesters" :key="row.id" type="button" :disabled="choosing" :aria-pressed="row.is_current" :class="choice(row.is_current)" @click="row.is_current || choose(`/curriculum/semesters/${row.id}/current`)">
                                <Check v-if="row.is_current" class="w-4 h-4" :stroke-width="2" aria-hidden="true" />{{ nameOf(row) }}
                            </button>
                        </div>
                        <SetupAdd url="/curriculum/semesters" :data="{ academic_year_id: year.id }" :label="t('فصل', 'Semester')" :placeholder="t('مثال: الفصل الدراسي الأول', 'e.g. First semester')" />
                    </section>
                </template>

                <template v-else-if="step.key === 'types'">
                    <section v-for="group in groups" :key="group.key" :class="[box, 'space-y-3']">
                        <h2 class="text-base font-bold text-ink">{{ group.name }}</h2>
                        <SetupNames :items="group.types" url="/edu/taxonomy/content_type" :used="used.types" />
                    </section>
                    <section :class="[box, 'space-y-3']">
                        <h2 class="text-base font-bold text-ink">{{ t('نوع آخر', 'Another type') }}</h2>
                        <SetupAdd url="/edu/taxonomy" :data="{ kind: 'content_type' }" :label="t('نوع', 'Type')" :placeholder="t('مثال: ورقة عمل', 'e.g. Worksheet')" />
                    </section>
                </template>

                <form v-else :class="[box, 'grid grid-cols-1 sm:grid-cols-2 gap-4']" @submit.prevent="next">
                    <AppInput id="setup-whatsapp" v-model="contactForm.contact_whatsapp" type="tel" dir="ltr" inputmode="tel" :label="t('رقم واتساب', 'WhatsApp number')" placeholder="966501234567" :error="contactForm.errors.contact_whatsapp" />
                    <AppInput id="setup-phone" v-model="contactForm.contact_phone" type="tel" dir="ltr" inputmode="tel" :label="t('رقم الاتصال', 'Phone number')" placeholder="966501234567" :error="contactForm.errors.contact_phone" />
                    <AppInput id="setup-email" v-model="contactForm.contact_email" type="email" dir="ltr" inputmode="email" :label="t('البريد الإلكتروني', 'Email')" placeholder="name@example.com" :error="contactForm.errors.contact_email" />
                    <AppInput id="setup-location" v-model="contactForm.contact_location_ar" :label="t('الموقع', 'Location')" :placeholder="t('مثال: المملكة العربية السعودية', 'e.g. Saudi Arabia')" :error="contactForm.errors.contact_location_ar" />
                    <button type="submit" class="hidden" />
                </form>
            </div>
        </main>

        <footer v-if="step" class="sticky bottom-0 bg-surface border-t border-border">
            <div class="max-w-3xl mx-auto px-4 sm:px-6 py-3 flex items-center justify-between gap-2">
                <AppButton variant="secondary" class="min-h-[44px]" @click="at -= 1">{{ t('السابق', 'Back') }}</AppButton>
                <AppButton variant="primary" class="min-h-[44px] flex-1 sm:flex-none sm:min-w-44" :disabled="contactForm.processing" @click="next">{{ contactForm.processing ? t('جارٍ الحفظ...', 'Saving...') : step.key === 'contact' ? t('حفظ وإنهاء', 'Save and finish') : t('التالي', 'Next') }}</AppButton>
            </div>
        </footer>
    </div>
</template>
