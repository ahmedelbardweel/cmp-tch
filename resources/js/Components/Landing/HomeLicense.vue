<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, BookOpen, ListChecks, RefreshCw, Timer } from 'lucide-vue-next';
import LicenceBook from './LicenceBook.vue';

defineProps({
    // White on a gray section, gray on a white one
    stepClass: { type: String, default: 'bg-surface' },
    license: { type: Object, required: true },
    hasPlans: { type: Boolean, default: false },
});

const page = usePage();
const signedIn = computed(() => Boolean(page.props.auth?.user));

const steps = [
    [BookOpen, 'تعلّم', 'كتاب ودورة'],
    [ListChecks, 'تدرّب', 'بنك أسئلة'],
    [RefreshCw, 'راجع', 'ملخصات'],
    [Timer, 'اختبر', 'نماذج محاكية'],
];
</script>

<template>
    <div class="overflow-hidden">
        <div class="relative max-w-6xl mx-auto px-4 sm:px-6 grid lg:grid-cols-[1.25fr_1fr] gap-12 items-center">
            <div class="max-lg:text-center space-y-6 min-w-0">
                <h2 class="text-[26px] sm:text-[40px] font-bold text-primary-dark leading-snug">خطوتك الأقرب للرخصة المهنية</h2>
                <p class="text-sm sm:text-lg text-ink-secondary leading-relaxed">أربع محطات مرتّبة لتخصص الحاسب، من أول معيار إلى يوم الاختبار.</p>

                <ol class="steps grid grid-cols-2 sm:grid-cols-4 gap-2 sm:gap-1 text-start">
                    <li v-for="[icon, name, note] in steps" :key="name" :class="['step py-3 px-3 sm:ps-6 sm:pe-5 flex items-center gap-2.5 min-w-0', stepClass]">
                        <span class="w-9 h-9 shrink-0 rounded-mini bg-accent-soft text-accent inline-flex items-center justify-center"><component :is="icon" class="w-[18px] h-[18px]" :stroke-width="1.75" aria-hidden="true" /></span>
                        <span class="min-w-0"><b class="block text-[15px] text-ink leading-tight">{{ name }}</b><span class="block text-xs text-ink-secondary mt-1 whitespace-nowrap">{{ note }}</span></span>
                    </li>
                </ol>

                <div class="flex flex-wrap max-lg:justify-center gap-3">
                    <Link :href="signedIn ? '/courses' : '/register'" class="max-sm:w-full min-h-[48px] px-7 inline-flex items-center justify-center gap-2 rounded-full bg-logo hover:bg-logo-hover text-on-accent text-base font-semibold transition">
                        {{ signedIn ? 'افتح الرخصة المهنية' : license.free ? 'جرّب الجزء المجاني' : 'ابدأ الاستعداد' }}
                        <ArrowLeft class="w-4 h-4 shrink-0" :stroke-width="2" aria-hidden="true" />
                    </Link>
                    <a v-if="hasPlans && !signedIn" href="#pricing" class="max-sm:w-full min-h-[48px] px-7 inline-flex items-center justify-center rounded-full border border-border-strong bg-surface hover:bg-surface-subtle text-ink text-base font-semibold transition">الباقات</a>
                </div>
            </div>

            <LicenceBook :license="license" />
        </div>
    </div>
</template>

<style scoped>
.step {
    border-radius: 16px;
}

@media (min-width: 640px) {
    /* Each step points to the next one, to the left */
    .step {
        border-radius: 0;
        clip-path: polygon(100% 0, 14px 0, 0 50%, 14px 100%, 100% 100%, calc(100% - 14px) 50%);
    }

    .step:first-child {
        clip-path: polygon(100% 0, 14px 0, 0 50%, 14px 100%, 100% 100%);
    }
}
</style>
