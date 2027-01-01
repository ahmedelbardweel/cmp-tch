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
    { href: '/dashboard', icon: Presentation, name: t('مسار المعلم', 'Teacher path'), text: t('تحضير وعروض واختبارات مادّتك، مرتّبة في لوحتك.', 'Lesson plans, slides and tests of your subject, arranged on your board.'), go: t('ادخل لوحة المعلم', 'Open the teacher board') },
    { href: '/students', icon: GraduationCap, name: t('مسار الطالب', 'Student path'), text: t('ملفات صفّك للتحميل مباشرة، من دون تسجيل.', 'The files of your grade to download, without signing in.'), go: t('ادخل صفحة الطالب', 'Open the student page') },
    props.license && { href: page.props.auth?.user ? '/courses' : '/licence', icon: Award, name: t('مسار الرخصة المهنية', 'Licence path'), text: t('خطوات مرتّبة تجهّزك لاختبار الرخصة المهنية.', 'Steps in order that prepare you for the licence exam.'), go: t('ادخل مسار الرخصة', 'Open the licence path') },
].filter(Boolean));
</script>

<template>
    <section class="mt-10 sm:mt-[78px] bg-band">
        <div class="home-wrap py-7 sm:py-[54px]">
            <SectionHead :title="t('المسارات التعليمية', 'Learning paths')" />
            <div :class="['mt-4 sm:mt-6 grid gap-3 sm:gap-4', paths.length > 2 ? 'md:grid-cols-3' : 'md:grid-cols-2']">
                <Link v-for="path in paths" :key="path.href" :href="path.href" class="card-link rounded-card border border-border bg-surface p-4 sm:p-5 flex flex-col min-w-0">
                    <span class="flex items-center gap-3">
                        <span class="home-tile text-accent"><component :is="path.icon" class="w-[18px] h-[18px]" :stroke-width="1.75" aria-hidden="true" /></span>
                        <span class="text-xl sm:text-[23px] font-bold text-primary-dark leading-snug">{{ path.name }}</span>
                    </span>
                    <span class="mt-2.5 flex-1 text-[15px] sm:text-[16px] text-ink-secondary leading-[1.85]">{{ path.text }}</span>
                    <span class="mt-2 inline-flex items-center gap-2 text-[15px] sm:text-[16px] font-semibold text-accent">{{ path.go }}<ArrowLeft class="w-4 h-4 ltr:rotate-180" :stroke-width="2" aria-hidden="true" /></span>
                </Link>
            </div>
        </div>
    </section>
</template>
