<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, BookOpen, Check, ListChecks, RefreshCw, Timer } from 'lucide-vue-next';

const props = defineProps({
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

// «8 معايير», «24 درسًا»: only what the course really holds
const facts = computed(() => [
    props.license.standards && `${props.license.standards} ${props.license.standards > 10 ? 'معيارًا' : 'معايير'}`,
    props.license.lessons && `${props.license.lessons} ${props.license.lessons > 10 ? 'درسًا' : 'دروس'}`,
].filter(Boolean));
</script>

<template>
    <div class="logo-panel night license text-ink py-20 sm:py-28 overflow-hidden">
        <div class="relative max-w-6xl mx-auto px-4 sm:px-6 grid lg:grid-cols-[1.25fr_1fr] gap-12 items-center">
            <div class="max-lg:text-center space-y-6 min-w-0">
                <p class="inline-flex items-center gap-2 h-9 px-4 rounded-full border border-white/20 bg-white/8 text-white text-sm font-semibold">
                    <span class="w-1.5 h-1.5 rounded-full bg-logo" aria-hidden="true" />
                    الرخصة المهنية
                </p>
                <h2 class="text-[26px] sm:text-[40px] font-bold text-white leading-snug">خطوتك الأقرب للرخصة المهنية</h2>
                <p class="text-sm sm:text-lg text-ink-secondary leading-relaxed">أربع محطات مرتّبة لتخصص الحاسب، من أول معيار إلى يوم الاختبار.</p>

                <ol class="steps grid grid-cols-2 sm:grid-cols-4 gap-2 sm:gap-1 text-start">
                    <li v-for="[icon, name, note] in steps" :key="name" class="step bg-white/8 py-3 px-3 sm:ps-6 sm:pe-5 flex items-center gap-2.5 min-w-0">
                        <span class="w-9 h-9 shrink-0 rounded-[5px] bg-white/10 text-[#E39A4E] inline-flex items-center justify-center"><component :is="icon" class="w-[18px] h-[18px]" :stroke-width="1.75" aria-hidden="true" /></span>
                        <span class="min-w-0"><b class="block text-[15px] text-white leading-tight">{{ name }}</b><span class="block text-xs text-ink-secondary mt-1 whitespace-nowrap">{{ note }}</span></span>
                    </li>
                </ol>

                <div class="flex flex-wrap max-lg:justify-center gap-3">
                    <Link :href="signedIn ? '/courses' : '/register'" class="max-sm:w-full min-h-[48px] px-7 inline-flex items-center justify-center gap-2 rounded-[5px] bg-logo hover:bg-logo-hover text-on-accent text-base font-semibold transition">
                        {{ signedIn ? 'افتح الرخصة المهنية' : license.free ? 'جرّب الجزء المجاني' : 'ابدأ الاستعداد' }}
                        <ArrowLeft class="w-4 h-4 shrink-0" :stroke-width="2" aria-hidden="true" />
                    </Link>
                    <a v-if="hasPlans && !signedIn" href="#pricing" class="max-sm:w-full min-h-[48px] px-7 inline-flex items-center justify-center rounded-[5px] border border-white/25 bg-white/6 hover:bg-white/12 text-white text-base font-semibold transition">الباقات</a>
                </div>
            </div>

            <div class="relative w-52 sm:w-72 mx-auto">
                <div class="book relative aspect-[3/4] rounded-[5px] overflow-hidden -rotate-3 shadow-[0_30px_60px_-20px_rgb(0_0_0/0.7)]">
                    <img v-if="license.cover_url" :src="license.cover_url" alt="" loading="lazy" class="absolute inset-0 w-full h-full object-cover" />
                    <div v-else class="absolute inset-0 p-6 flex flex-col items-center justify-between text-center">
                        <span class="w-14 h-14 rounded-[5px] bg-white inline-flex items-center justify-center"><img src="/images/logo.png" alt="" width="40" height="40" loading="lazy" class="w-10 h-10 object-contain" /></span>
                        <span class="text-3xl sm:text-[42px] font-bold text-white leading-tight">الرخصة<br />المهنية</span>
                        <span class="rounded-[5px] bg-logo text-on-accent text-sm sm:text-base font-bold px-4 py-1.5">تخصص الحاسب</span>
                    </div>
                </div>
                <span v-for="(fact, n) in facts" :key="fact" :class="['absolute inline-flex items-center gap-1.5 h-9 px-3.5 rounded-full border border-white/20 bg-[#2C3737] text-white text-sm font-semibold shadow-lg', n ? 'bottom-8 -end-6 sm:-end-14' : 'top-4 -start-6 sm:-start-12']">
                    <Check class="w-4 h-4 text-[#E39A4E]" aria-hidden="true" /> {{ fact }}
                </span>
            </div>
        </div>
    </div>
</template>

<style scoped>
.license {
    --slope: 20px;
    clip-path: polygon(0 var(--slope), 100% 0, 100% calc(100% - var(--slope)), 0 100%);
}

.book {
    background:
        radial-gradient(90% 60% at 100% 45%, rgb(200 120 40 / 0.75), transparent 65%),
        radial-gradient(80% 50% at 0% 70%, rgb(166 94 24 / 0.6), transparent 70%),
        linear-gradient(160deg, #5d7272, #2c3737 75%);
}

.step {
    border-radius: 5px;
}

@media (min-width: 640px) {
    .license {
        --slope: 48px;
    }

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
