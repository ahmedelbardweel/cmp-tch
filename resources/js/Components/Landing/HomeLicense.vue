<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, BookOpen, ListChecks, RefreshCw, Timer } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import HomeSection from './HomeSection.vue';
import LicenceBook from './LicenceBook.vue';

defineProps({
    first: { type: Boolean, default: false },
    license: { type: Object, required: true },
    hasPlans: { type: Boolean, default: false },
});

const page = usePage();
const { t } = useNames();
const signedIn = computed(() => Boolean(page.props.auth?.user));

const steps = computed(() => [
    [BookOpen, t('تعلّم', 'Learn'), t('كتاب ودورة', 'A book and a course')],
    [ListChecks, t('تدرّب', 'Practise'), t('بنك أسئلة', 'A question bank')],
    [RefreshCw, t('راجع', 'Review'), t('ملخصات', 'Summaries')],
    [Timer, t('اختبر', 'Test'), t('نماذج محاكية', 'Mock exams')],
]);
</script>

<template>
    <HomeSection id="license" :first="first" :label="t('الرخصة المهنية', 'Professional licence')" :title="t('خطوتك الأقرب للرخصة المهنية', 'Your nearest step to the licence')" :text="t('أربع محطات مرتّبة لتخصص الحاسب، من أول معيار إلى يوم الاختبار.', 'Four stations for computing teachers, from the first standard to exam day.')">
        <div class="grid lg:grid-cols-[1fr_47.5%] gap-3 sm:gap-4">
            <div class="flex flex-col gap-3 sm:gap-4 min-w-0">
                <ol class="flex-1 grid grid-cols-2 gap-2.5 sm:gap-4">
                    <li v-for="[icon, name, note] in steps" :key="name" class="rounded-card border border-border bg-surface p-4 sm:p-5 flex flex-col justify-center min-w-0">
                        <span class="home-tile text-accent"><component :is="icon" class="w-[18px] h-[18px]" :stroke-width="1.75" aria-hidden="true" /></span>
                        <span class="mt-2 text-base sm:text-[20px] font-bold text-primary-dark leading-relaxed">{{ name }}</span>
                        <span class="mt-0.5 text-sm sm:text-[16px] text-ink-secondary leading-relaxed">{{ note }}</span>
                    </li>
                </ol>
                <div class="flex flex-wrap gap-2.5 sm:gap-3">
                    <Link :href="signedIn ? '/courses' : '/register'" class="home-btn max-sm:w-full bg-logo hover:bg-logo-hover text-on-accent">
                        {{ signedIn ? t('افتح الرخصة المهنية', 'Open the licence') : license.free ? t('جرّب الجزء المجاني', 'Try the free part') : t('ابدأ الاستعداد', 'Start preparing') }}
                        <ArrowLeft class="w-[18px] h-[18px] shrink-0 ltr:rotate-180" :stroke-width="2" aria-hidden="true" />
                    </Link>
                    <Link v-if="hasPlans && !signedIn" href="/plans" class="home-btn max-sm:w-full border border-border-strong text-ink hover:bg-surface">{{ t('الباقات', 'Plans') }}</Link>
                </div>
            </div>
            <div class="home-dots rounded-[20px] bg-panel px-4 py-10 grid place-items-center overflow-hidden">
                <LicenceBook :license="license" />
            </div>
        </div>
    </HomeSection>
</template>
