<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Check } from 'lucide-vue-next';
import { useNames } from '../composables/useNames';
import { groupTypes } from '../utils/fileTypeGroups';
import AppAlert from '../Components/UI/AppAlert.vue';
import ActionBar from '../Components/UI/ActionBar.vue';
import AppButton from '../Components/UI/AppButton.vue';
import AppIcon from '../Components/UI/AppIcon.vue';
import AppInput from '../Components/UI/AppInput.vue';
import AddServices from '../Components/Content/AddServices.vue';
import SetupFrame from '../Components/Setup/SetupFrame.vue';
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
    canFill: Boolean,
    missingServices: { type: Number, default: 0 },
});

const page = usePage();
const { t, locale, nameOf } = useNames();

const steps = computed(() => [
    { key: 'year', icon: 'calendar', name: t('العام والفصول', 'Year'), title: t('العام الدراسي وفصوله', 'School year and semesters'), text: t('أضف العام وفصوله، ثم اختر الفصل الحالي. يفتح الموقع للمعلمين عليه.', 'Add the year and its semesters, then choose the current one. The site opens for teachers on it.') },
    { key: 'stages', icon: 'edu', name: t('المراحل', 'Stages'), title: t('المراحل والصفوف', 'Stages and grades'), text: t('مثل الابتدائية والمتوسطة والثانوية، وتحت كل مرحلة صفوفها.', 'Such as elementary, middle and high school, each with its grades.') },
    { key: 'tracks', icon: 'track', name: t('المسارات', 'Tracks'), title: t('مسارات المرحلة الثانوية', 'High school tracks'), text: t('للمرحلة الثانوية فقط. إن لم تحتجها فاضغط «التالي».', 'For high school only. Press "Next" if you do not need them.') },
    { key: 'subjects', icon: 'library', name: t('المواد', 'Subjects'), title: t('مواد الحاسب', 'Computer subjects'), text: t('أسماء المواد فقط. بعد التجهيز تضيف كل مادة إلى صفها.', 'Only the names. After the setup you add each one to its grade.') },
    { key: 'types', icon: 'file', name: t('الخدمات', 'Services'), title: t('الخدمات التعليمية', 'Services'), text: t('ما تقدمه للمعلم في كل مادة، مثل: تحضير درس، واختبارات، وأوراق عمل.', 'What you offer in every subject, such as lesson plans, exams and worksheets.') },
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
const at = ref(Math.min(Math.max(saved(), -1), 6));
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
const send = (url) => router.post(url, {}, {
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
const finish = () => send('/setup/finish');
const skip = () => {
    if (confirm(t('لن تظهر هذه الخطوات مرة أخرى. تجد كل شيء لاحقًا في القائمة الجانبية. هل تريد التخطي؟', 'These steps will not open again. You can find everything later in the side menu. Skip them?'))) finish();
};

// Deleting a stage takes its grades with it, so only an empty one can be deleted here
const removeStage = (stage) => {
    if (confirm(t(`هل تريد حذف مرحلة «${nameOf(stage)}»؟`, `Delete the stage "${nameOf(stage)}"?`))) router.delete(`/edu/stages/${stage.id}`, { preserveScroll: true });
};
const tracksOf = (stage) => props.tracks.filter((track) => track.educational_stage_id === stage?.id);
// Offered for high school, or for the stage that already has tracks
const pickedStage = ref(null);
const trackStage = computed(() => props.stages.find((row) => row.id === pickedStage.value)
    || props.stages.find((row) => row.has_tracks || tracksOf(row).length)
    || props.stages.find((row) => row.name_ar.includes('ثانو')));
const generalTracks = computed(() => props.tracks.filter((track) => !track.educational_stage_id));
const year = computed(() => props.years.find((row) => row.is_current) || props.years[0]);
const choosing = ref(false);
const choose = (url) => router.patch(url, {}, { preserveScroll: true, onStart: () => { choosing.value = true; }, onFinish: () => { choosing.value = false; } });
const groups = computed(() => groupTypes(props.contentTypes, locale.value));

const summary = computed(() => [
    [t('المراحل', 'Stages'), props.stages.length],
    [t('الصفوف', 'Grades'), props.stages.reduce((sum, row) => sum + row.grades.length, 0)],
    [t('المواد', 'Subjects'), props.subjects.length],
    [t('الخدمات', 'Services'), props.contentTypes.length],
]);
const box = 'rounded-[5px] border border-border bg-surface p-4 sm:p-5';
const choice = (on) => ['min-h-[44px] px-4 inline-flex items-center gap-2 rounded-[5px] border text-sm transition-colors cursor-pointer disabled:opacity-60', on ? 'border-primary bg-primary-soft text-primary-dark font-semibold' : 'border-border bg-surface text-ink hover:bg-surface-subtle'];
</script>

<template>
    <Head :title="t('تجهيز الموقع', 'Site setup')" />

    <SetupFrame :steps="steps" :at="at" :busy="finishing" :skippable="!done" @go="at = $event" @skip="skip">
            <!-- Welcome and end -->
            <div v-if="!step" class="py-8 sm:py-14 flex flex-col items-center text-center gap-4">
                <span :class="['w-16 h-16 rounded-[5px] inline-flex items-center justify-center', done ? 'bg-success-soft text-success' : 'bg-primary-soft text-primary-dark']">
                    <Check v-if="done" class="w-8 h-8" :stroke-width="1.75" aria-hidden="true" />
                    <AppIcon v-else name="settings" size="w-8 h-8" />
                </span>
                <h1 ref="titleRef" tabindex="-1" class="text-2xl font-bold text-primary-dark focus:outline-none">{{ done ? t('الموقع جاهز', 'The site is ready') : t('أهلًا بك، لنجهّز الموقع', 'Welcome, let us set up the site') }}</h1>
                <p class="max-w-md text-sm sm:text-base text-ink-secondary leading-relaxed">
                    {{ done
                        ? t('خطوتك التالية: إضافة المواد إلى صفوفها ثم محتواها من «المواد والمحتوى». وتعدّل ما جهّزته هنا في أي وقت من القائمة الجانبية.', 'Next, add subjects to their grades, then their content, from "Subjects & Content". You can edit what you set here any time from the side menu.')
                        : t('ست خطوات قصيرة للأشياء الثابتة التي يُبنى عليها الموقع. كل ما تضيفه يُحفظ مباشرة، وتظهر لك هذه الخطوات مرة واحدة فقط.', 'Six short steps for the basics the site is built on. What you add is saved at once, and these steps appear only one time.') }}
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
                    <AppButton v-if="!done && canFill" variant="secondary" class="min-h-[44px] sm:min-w-44" :disabled="finishing" @click="send('/setup/fill')">{{ finishing ? t('جارٍ الملء… لا تغلق الصفحة', 'Filling… keep this page open') : t('املأ الموقع كاملًا', 'Fill the whole site') }}</AppButton>
                </div>
                <p v-if="!done && canFill" class="max-w-md text-xs text-ink-secondary leading-relaxed">{{ t('الملء يضيف كل المراحل والصفوف والمواد والخدمات، مع محتوى وباقات ومتجر ودورات. تعدّلها أو تحذفها متى شئت.', 'Filling adds every stage, grade, subject and service, with content, plans, a store and courses. Edit or delete them any time.') }}</p>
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
                            <ActionBar v-if="!stage.grades.length && !tracksOf(stage).length"><button type="button" class="is-danger rounded-[5px] cursor-pointer" @click="removeStage(stage)">{{ t('حذف المرحلة', 'Delete stage') }}</button></ActionBar>
                        </div>
                        <SetupNames :items="stage.grades" url="/edu/grades" :used="used.grades" />
                        <SetupAdd url="/edu/grades" :data="{ educational_stage_id: stage.id }" :label="t('صف', 'Grade')" :placeholder="t('مثال: الأول المتوسط', 'e.g. Grade 7')" />
                    </section>
                    <section :class="[box, 'space-y-3']">
                        <h2 class="text-base font-bold text-ink">{{ stages.length ? t('مرحلة أخرى', 'Another stage') : t('أضف أول مرحلة', 'Add the first stage') }}</h2>
                        <SetupAdd url="/edu/stages" :label="t('مرحلة', 'Stage')" :placeholder="t('مثال: المتوسطة', 'e.g. Middle school')" />
                    </section>
                </template>

                <template v-else-if="step.key === 'tracks'">
                    <section :class="[box, 'space-y-3']">
                        <p v-if="!stages.length" class="text-sm text-ink-secondary">{{ t('أضف المراحل أولًا من الخطوة السابقة.', 'Add the stages first, in the step before.') }}</p>
                        <template v-else>
                            <h2 class="text-base font-bold text-ink">{{ t('المرحلة التي لها مسارات', 'The stage that has tracks') }}</h2>
                            <div class="flex flex-wrap gap-2">
                                <button v-for="row in stages" :key="row.id" type="button" :aria-pressed="row.id === trackStage?.id" :class="choice(row.id === trackStage?.id)" @click="pickedStage = row.id">
                                    <Check v-if="row.id === trackStage?.id" class="w-4 h-4" :stroke-width="2" aria-hidden="true" />{{ nameOf(row) }}
                                </button>
                            </div>
                        </template>
                        <template v-if="trackStage">
                            <SetupNames :items="tracksOf(trackStage)" url="/edu/tracks" :used="used.tracks" />
                            <SetupAdd url="/edu/tracks" :data="{ educational_stage_id: trackStage.id }" :label="t('مسار', 'Track')" :placeholder="t('مثال: مسار علوم الحاسب والهندسة', 'e.g. Computer science and engineering')" />
                        </template>
                    </section>
                    <section v-if="generalTracks.length" :class="[box, 'space-y-3']">
                        <h2 class="text-base font-bold text-ink">{{ t('مسارات عامة', 'General tracks') }}</h2>
                        <SetupNames :items="generalTracks" url="/edu/tracks" :used="used.tracks" />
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
                        <!-- A later year is made from the years page, which copies the subjects into it -->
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
                    <AddServices v-if="missingServices" :count="missingServices" />
                    <section v-for="group in groups" :key="group.key" :class="[box, 'space-y-3']">
                        <h2 class="text-base font-bold text-ink">{{ groups.length > 1 ? group.name : t('الخدمات', 'Services') }}</h2>
                        <SetupNames :items="group.types" url="/edu/taxonomy/content_type" :used="used.types" />
                    </section>
                    <section :class="[box, 'space-y-3']">
                        <h2 class="text-base font-bold text-ink">{{ groups.length ? t('خدمة أخرى', 'Another service') : t('أضف أول خدمة', 'Add the first service') }}</h2>
                        <SetupAdd url="/edu/taxonomy" :data="{ kind: 'content_type' }" :label="t('خدمة', 'Service')" :placeholder="t('مثال: تحضير درس', 'e.g. Lesson plan')" />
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

        <template #footer>
            <AppButton variant="secondary" class="min-h-[44px]" @click="at -= 1">{{ t('السابق', 'Back') }}</AppButton>
            <AppButton variant="primary" class="min-h-[44px] flex-1 sm:flex-none sm:min-w-44" :disabled="contactForm.processing" @click="next">{{ contactForm.processing ? t('جارٍ الحفظ...', 'Saving...') : step.key === 'contact' ? t('حفظ وإنهاء', 'Save and finish') : t('التالي', 'Next') }}</AppButton>
        </template>
    </SetupFrame>
</template>
