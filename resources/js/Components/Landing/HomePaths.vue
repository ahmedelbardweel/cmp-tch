<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Award, GraduationCap, Presentation } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import SectionHead from './SectionHead.vue';

const props = defineProps({ license: { type: Boolean, default: false } });
const { t } = useNames();
const page = usePage();

// The teacher, the student, then the licence. Each card opens its own board; a visitor signs in first to reach the teacher's.
const paths = computed(() => [
    {
        href: '/dashboard', icon: Presentation, name: t('أنا معلم', 'I am a teacher'), text: t('أريد تحضيرًا جاهزًا والوصول إلى ملفات مادّتي بسرعة.', 'I want ready lesson plans and quick access to my files.'), go: t('دخول المعلم', 'Teacher sign-in'),
    },
    {
        href: '/students', icon: GraduationCap, name: t('أنا طالب', 'I am a student'), text: t('أريد ملفات صفّي للمراجعة، من دون تسجيل.', 'I want the files of my grade, without signing in.'), go: t('دخول الطالب', 'Student page'),
    },
    props.license && {
        href: page.props.auth?.user ? '/courses' : '/licence', icon: Award, name: t('أستعد للرخصة المهنية', 'I am preparing for the licence'), text: t('أريد خطة واضحة وتدريبًا يجهّزني للاختبار.', 'I want a clear plan and practice for the exam.'), go: t('دخول الرخصة المهنية', 'Licence path'),
    },
].filter(Boolean));
</script>

<template>
    <section id="paths" class="scroll-mt-16 bg-band">
        <div class="home-wrap py-8 sm:py-[54px]">
            <SectionHead :title="t('المسارات التعليمية', 'Learning paths')" :text="t('اختر مسارك، ونأخذك إليه مباشرة.', 'Choose your path and go straight to it.')" />
            <div :class="['mt-5 sm:mt-7 grid gap-3 sm:gap-4', paths.length === 3 ? 'lg:grid-cols-3' : 'lg:grid-cols-2']">
                <Link v-for="path in paths" :key="path.href" :href="path.href" class="path-card card-link group rounded-card border border-border lg:hover:border-logo bg-surface p-4 sm:p-5 lg:p-7 flex items-center lg:flex-col lg:items-start gap-4 lg:gap-5 min-w-0">
                    <span class="home-tile text-accent transition-colors lg:group-hover:bg-logo! lg:group-hover:text-on-accent!"><component :is="path.icon" class="w-5 h-5" :stroke-width="1.75" aria-hidden="true" /></span>
                    <span class="min-w-0 flex-1 lg:flex lg:flex-col">
                        <span class="block text-xl sm:text-[23px] font-bold text-primary-dark leading-snug">{{ path.name }}</span>
                        <span class="mt-1 block text-[15px] sm:text-[16px] text-ink-secondary leading-[1.8]">{{ path.text }}</span>
                        <span class="mt-1.5 lg:mt-auto lg:pt-4 inline-flex items-center gap-2 text-[15px] sm:text-[16px] font-semibold text-accent">{{ path.go }}<ArrowLeft class="w-4 h-4 ltr:rotate-180" :stroke-width="2" aria-hidden="true" /></span>
                    </span>
                </Link>
            </div>
        </div>
    </section>
</template>
