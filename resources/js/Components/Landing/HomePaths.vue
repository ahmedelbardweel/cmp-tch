<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Award, Download, ShoppingBag } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import SectionHead from './SectionHead.vue';

const props = defineProps({ license: { type: Boolean, default: false } });
const { t } = useNames();
const page = usePage();

const paths = computed(() => [
    props.license && { href: '/licence', icon: Award, name: t('الرخصة المهنية', 'Professional licence'), text: t('مسار يساعدك على تنظيم استعدادك لاختبار الرخصة المهنية.', 'A path that arranges your preparation for the licence exam.'), go: t('استكشف المسار', 'Explore the path') },
    page.props.storeOpen && { href: '/store', icon: ShoppingBag, name: t('متجر المعلم', 'Teacher store'), text: t('حقائب وملفات تُشترى مرة واحدة، من دون اشتراك.', 'Packs and files you buy once, without a plan.'), go: t('تصفّح المتجر', 'Browse the store') },
    { href: '/students', icon: Download, name: t('ملفات الطلاب', 'Student files'), text: t('صفحة مباشرة للتحميل، من دون تسجيل.', 'A page to download from, without signing in.'), go: t('انتقل لملفات الطلاب', 'Go to student files') },
].filter(Boolean));
</script>

<template>
    <section class="mt-10 sm:mt-[78px] bg-band">
        <div class="home-wrap py-7 sm:py-[54px]">
            <SectionHead :label="t('أكثر من مكتبة', 'More than a library')" :title="t('مسارات تختصر عليك الوقت', 'Paths that save you time')" />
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
