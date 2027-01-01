<script setup>
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Award, BookOpen, ChartNoAxesColumn, ClipboardCheck, Download, FileCheck, GraduationCap, ListChecks, NotebookText, Presentation, RefreshCw, Search, Timer } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import SectionHead from './SectionHead.vue';

const props = defineProps({ license: { type: Boolean, default: false } });
const { t } = useNames();
const page = usePage();

// The teacher, the student, then the licence. Each card opens its own board; a visitor signs in first to reach the teacher's.
// Beside them, on a computer only, is what the chosen path holds.
const paths = computed(() => [
    {
        href: '/dashboard', icon: Presentation, name: t('أنا معلم', 'I am a teacher'), text: t('أريد تحضيرًا جاهزًا والوصول إلى ملفات مادّتي بسرعة.', 'I want ready lesson plans and quick access to my files.'), go: t('دخول المعلم', 'Teacher sign-in'),
        title: t('ما ستجده في مسار المعلم', 'What the teacher path holds'),
        inside: [[NotebookText, t('تحضير جاهز للدروس', 'Ready lesson plans')], [Presentation, t('عروض تقديمية قابلة للتعديل', 'Slides you can edit')], [ClipboardCheck, t('اختبارات ونماذج إجابة', 'Tests and answer keys')], [ChartNoAxesColumn, t('سجلات متابعة', 'Follow-up records')]],
    },
    {
        href: '/students', icon: GraduationCap, name: t('أنا طالب', 'I am a student'), text: t('أريد ملفات صفّي للمراجعة، من دون تسجيل.', 'I want the files of my grade, without signing in.'), go: t('دخول الطالب', 'Student page'),
        title: t('ما ستجده في مسار الطالب', 'What the student path holds'),
        inside: [[Search, t('تختار صفّك فتظهر مادّتك', 'Choose your grade to see your subject')], [BookOpen, t('ملفات مرتّبة للمراجعة', 'Files arranged for revision')], [Download, t('تحميل مباشر', 'Direct download')], [FileCheck, t('من دون حساب', 'No account needed')]],
    },
    props.license && {
        href: page.props.auth?.user ? '/courses' : '/licence', icon: Award, name: t('أستعد للرخصة المهنية', 'I am preparing for the licence'), text: t('أريد خطة واضحة وتدريبًا يجهّزني للاختبار.', 'I want a clear plan and practice for the exam.'), go: t('دخول الرخصة المهنية', 'Licence path'),
        title: t('ما ستجده في مسار الرخصة', 'What the licence path holds'),
        inside: [[BookOpen, t('كتاب ودورة', 'A book and a course')], [ListChecks, t('بنك أسئلة', 'A question bank')], [RefreshCw, t('ملخصات للمراجعة', 'Summaries to review')], [Timer, t('نماذج محاكية للاختبار', 'Mock exams')]],
    },
].filter(Boolean));
const at = ref(0);
const now = computed(() => paths.value[at.value] || paths.value[0]);
</script>

<template>
    <section id="paths" class="scroll-mt-16 bg-band">
        <div class="home-wrap py-8 sm:py-[54px]">
            <SectionHead :title="t('المسارات التعليمية', 'Learning paths')" :text="t('اختر مسارك، ونأخذك إليه مباشرة.', 'Choose your path and go straight to it.')" />
            <div class="mt-5 sm:mt-7 grid lg:grid-cols-2 gap-3 sm:gap-4">
                <div class="flex flex-col gap-3 sm:gap-4">
                    <Link
                        v-for="(path, n) in paths"
                        :key="path.href"
                        :href="path.href"
                        :class="['path-card card-link flex-1 rounded-card border bg-surface p-4 sm:p-5 flex items-center gap-4 min-w-0', n === at ? 'border-border lg:border-logo' : 'border-border']"
                        @mouseenter="at = n"
                        @focus="at = n"
                    >
                        <span :class="['home-tile text-accent transition-colors', n === at ? 'lg:bg-logo! lg:text-on-accent!' : '']"><component :is="path.icon" class="w-5 h-5" :stroke-width="1.75" aria-hidden="true" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-xl sm:text-[23px] font-bold text-primary-dark leading-snug">{{ path.name }}</span>
                            <span class="mt-1 block text-[15px] sm:text-[16px] text-ink-secondary leading-[1.8]">{{ path.text }}</span>
                            <span class="mt-1.5 inline-flex items-center gap-2 text-[15px] sm:text-[16px] font-semibold text-accent">{{ path.go }}<ArrowLeft class="w-4 h-4 ltr:rotate-180" :stroke-width="2" aria-hidden="true" /></span>
                        </span>
                    </Link>
                </div>

                <div class="max-lg:hidden home-dots rounded-[20px] border border-white/10 bg-panel text-white p-7 flex flex-col" aria-hidden="true">
                    <p class="text-[23px] font-bold text-center leading-snug">{{ now.title }}</p>
                    <ul :key="now.href" class="path-list mt-5 flex-1 flex flex-col gap-2.5">
                        <li v-for="([icon, name], n) in now.inside" :key="name" :style="{ '--n': n }" class="flex-1 min-h-[58px] rounded-ctl border border-white/15 bg-white/[0.07] px-4 flex items-center gap-3.5 text-[17px] font-semibold">
                            <component :is="icon" class="w-5 h-5 text-[#E39A4E] shrink-0" :stroke-width="1.75" />{{ name }}
                        </li>
                    </ul>
                    <Link :href="now.href" tabindex="-1" class="mt-5 home-btn bg-logo hover:bg-logo-hover text-on-accent">{{ now.go }}<ArrowLeft class="w-[18px] h-[18px] ltr:rotate-180" :stroke-width="2" /></Link>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
@media (prefers-reduced-motion: no-preference) {
    .path-list li {
        animation: path-in 320ms cubic-bezier(0.2, 0.7, 0.3, 1) both;
        animation-delay: calc(var(--n) * 50ms);
    }
}

@keyframes path-in {
    from {
        opacity: 0;
        transform: translateX(14px);
    }
}
</style>
