<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, BookOpen, ListChecks, RefreshCw, Timer } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import LicenceBook from './LicenceBook.vue';
import SectionHead from './SectionHead.vue';

// The licence on the home page: its four stages beside its book, on a dark panel
defineProps({ license: { type: Object, required: true } });
const { t } = useNames();
const page = usePage();
const signedIn = computed(() => Boolean(page.props.auth?.user));
const steps = computed(() => [
    [BookOpen, t('تعلّم', 'Learn'), t('كتاب ودورة', 'A book and a course')],
    [ListChecks, t('تدرّب', 'Practise'), t('بنك أسئلة', 'A question bank')],
    [RefreshCw, t('راجع', 'Review'), t('ملخصات', 'Summaries')],
    [Timer, t('اختبر', 'Test'), t('نماذج محاكية', 'Mock exams')],
]);
</script>

<template>
    <section id="license" class="home-wrap scroll-mt-16 pt-10 sm:pt-[74px]">
        <SectionHead :title="t('خطوتك الأقرب للرخصة المهنية', 'Your nearest step to the licence')" :text="t('أربع محطات مرتّبة لتخصص الحاسب، من أول معيار إلى يوم الاختبار.', 'Four stages in order for computing, from the first standard to exam day.')" />
        <div class="mt-5 sm:mt-7 home-dots rounded-[20px] bg-panel text-white p-5 sm:p-7 lg:px-14 lg:py-10 grid md:grid-cols-[1.15fr_1fr] gap-10 items-center overflow-hidden">
            <div class="min-w-0">
                <ol class="grid grid-cols-2 gap-2.5 sm:gap-3">
                    <li v-for="[icon, name, note] in steps" :key="name" class="rounded-ctl border border-white/15 bg-white/[0.07] p-4 text-center">
                        <component :is="icon" class="w-5 h-5 mx-auto text-[#E39A4E]" :stroke-width="1.75" aria-hidden="true" />
                        <span class="mt-1.5 block text-[18px] font-bold leading-relaxed">{{ name }}</span>
                        <span class="block text-[15px] text-white/80 leading-relaxed">{{ note }}</span>
                    </li>
                </ol>
                <Link :href="signedIn ? '/courses' : '/licence'" class="mt-4 w-full home-btn bg-logo hover:bg-logo-hover text-on-accent">
                    {{ signedIn ? t('تابع الرخصة المهنية', 'Continue the licence') : license.free ? t('جرّب الجزء المجاني', 'Try the free part') : t('ابدأ الاستعداد', 'Start preparing') }}
                    <ArrowLeft class="w-[18px] h-[18px] shrink-0 ltr:rotate-180" :stroke-width="2" aria-hidden="true" />
                </Link>
            </div>
            <div class="py-4 lg:py-0"><LicenceBook :license="license" /></div>
        </div>
    </section>
</template>
