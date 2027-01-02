<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, BookOpen, Check, ListChecks, RefreshCw, Timer } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import SectionHead from './SectionHead.vue';

// The licence on the home page: a teacher looking over Riyadh at dusk, and beside him the road of four stages to exam day
const props = defineProps({ license: { type: Object, required: true } });
const { t } = useNames();
const page = usePage();
const signedIn = computed(() => Boolean(page.props.auth?.user));
const href = computed(() => (signedIn.value ? '/courses' : '/licence'));
const steps = computed(() => [
    [BookOpen, t('تعلّم', 'Learn'), t('كتاب ودورة', 'A book and a course')],
    [ListChecks, t('تدرّب', 'Practise'), t('بنك أسئلة', 'A question bank')],
    [RefreshCw, t('راجع', 'Review'), t('ملخصات', 'Summaries')],
    [Timer, t('اختبر', 'Test'), t('نماذج محاكية', 'Mock exams')],
]);
// «8 معايير», «24 درسًا»: only what the course really holds
const facts = computed(() => [
    props.license.standards && `${props.license.standards} ${t(props.license.standards > 10 ? 'معيارًا' : 'معايير', 'standards')}`,
    props.license.lessons && `${props.license.lessons} ${t(props.license.lessons > 10 ? 'درسًا' : 'دروس', 'lessons')}`,
].filter(Boolean));

// The road is drawn, and its stages light up in turn, the first time it is seen
const road = ref(null);
const seen = ref(false);
let watcher = null;
onMounted(() => {
    watcher = new IntersectionObserver(([entry]) => {
        if (!entry.isIntersecting) return;
        seen.value = true;
        watcher.disconnect();
    }, { threshold: 0.35 });
    watcher.observe(road.value);
});
onUnmounted(() => watcher?.disconnect());
</script>

<template>
    <section id="license" class="home-wrap scroll-mt-16 pt-10 sm:pt-[74px]">
        <SectionHead :title="t('خطوتك الأقرب للرخصة المهنية', 'Your nearest step to the licence')" :text="t('أربع محطات مرتّبة لتخصص الحاسب، من أول معيار إلى يوم الاختبار.', 'Four stages in order for computing, from the first standard to exam day.')" />
        <div class="licence mt-5 sm:mt-7 relative isolate overflow-hidden rounded-[20px] text-white md:min-h-[500px] md:flex md:items-center">
            <picture>
                <source media="(min-width: 768px)" srcset="/images/licence-riyadh.webp" width="1536" height="864" />
                <img src="/images/licence-riyadh-phone.webp" width="800" height="640" loading="lazy" decoding="async" :alt="t('معلم سعودي ينظر إلى مدينة الرياض وقت الغروب', 'A Saudi teacher looking over Riyadh at dusk')" class="licence-picture w-full object-cover aspect-[5/4] md:absolute md:inset-0 md:h-full md:aspect-auto" />
            </picture>
            <!-- The picture looks the same in both languages, so the words stay at its calm side, the right -->
            <div class="licence-words relative px-5 pb-6 sm:px-7 md:p-8 lg:px-12 md:w-[46%] lg:w-[36%] md:ml-auto md:mr-0">
                <ol ref="road" :class="['road', seen ? 'is-seen' : '']">
                    <li v-for="([icon, name, note], n) in steps" :key="name" class="stage" :style="{ '--n': n }">
                        <Link :href="href" class="group flex items-center gap-4 py-2 rounded-ctl">
                            <span class="stage-mark w-12 h-12 shrink-0 rounded-full inline-flex items-center justify-center"><component :is="icon" class="w-5 h-5" :stroke-width="1.9" aria-hidden="true" /></span>
                            <span class="min-w-0">
                                <span class="block text-[19px] sm:text-[21px] font-bold leading-snug group-hover:text-[#E39A4E] transition-colors">{{ name }}</span>
                                <span class="block text-[15px] sm:text-[16px] text-white/85 leading-relaxed">{{ note }}</span>
                            </span>
                        </Link>
                    </li>
                </ol>
                <Link :href="href" class="mt-5 w-full home-btn bg-logo hover:bg-logo-hover text-on-accent">
                    {{ signedIn ? t('تابع الرخصة المهنية', 'Continue the licence') : license.free ? t('جرّب الجزء المجاني', 'Try the free part') : t('ابدأ الاستعداد', 'Start preparing') }}
                    <ArrowLeft class="w-[18px] h-[18px] shrink-0 ltr:rotate-180" :stroke-width="2" aria-hidden="true" />
                </Link>
                <ul v-if="facts.length" class="mt-4 flex flex-wrap justify-center gap-x-6 gap-y-1 text-[15px] text-white/90">
                    <li v-for="fact in facts" :key="fact" class="inline-flex items-center gap-1.5"><Check class="w-4 h-4 text-[#E39A4E]" aria-hidden="true" />{{ fact }}</li>
                </ul>
            </div>
        </div>
    </section>
</template>

<style scoped>
.licence {
    background: #1B2525;
}

/* The picture fades into the panel: down on a phone, to the right on a computer */
.licence::before {
    content: '';
    position: absolute;
    inset: 0;
    z-index: 0;
    pointer-events: none;
}

.licence-picture {
    mask-image: linear-gradient(#000 62%, transparent);
}

.licence-words {
    margin-top: -28px;
}

@media (min-width: 768px) {
    .licence-picture {
        object-position: 0 32%;
        mask-image: none;
    }

    .licence::before {
        background: linear-gradient(to right, rgb(27 37 37 / 0) 40%, rgb(27 37 37 / 0.8) 68%, rgb(27 37 37 / 0.92));
        z-index: 1;
    }

    .licence-words {
        z-index: 2;
        margin-top: 0;
    }
}

.stage {
    position: relative;
}

/* The road between two stages */
.stage:not(:last-child)::after {
    content: '';
    position: absolute;
    inset-inline-start: 23px;
    top: calc(50% + 24px);
    width: 2px;
    height: calc(100% - 48px);
    background: #E39A4E;
}

.stage-mark {
    border: 2px solid #E39A4E;
    background: #1B2525;
    color: #E39A4E;
}

/* Exam day, where the road ends */
.stage:last-child .stage-mark {
    background: var(--color-logo);
    border-color: var(--color-logo);
    color: var(--color-on-accent);
}

@media (prefers-reduced-motion: no-preference) {
    .stage-mark {
        opacity: 0.35;
        scale: 0.86;
        transition: opacity 320ms, scale 420ms cubic-bezier(0.34, 1.4, 0.64, 1);
        transition-delay: calc(var(--n) * 260ms);
    }

    .stage::after {
        transform: scaleY(0);
        transform-origin: top;
        transition: transform 260ms linear;
        transition-delay: calc(var(--n) * 260ms + 160ms);
    }

    .is-seen .stage-mark {
        opacity: 1;
        scale: 1;
    }

    .is-seen .stage::after {
        transform: none;
    }
}
</style>
