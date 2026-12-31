<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, BookOpen, Check, ClipboardCheck, CreditCard, Download, Files, GraduationCap, Layers, NotebookPen, Presentation, Search, ShoppingBag } from 'lucide-vue-next';
import HeroBackdrop from './HeroBackdrop.vue';
import HeroList from './HeroList.vue';
import HeroSlider from './HeroSlider.vue';
import HeroVideo from './HeroVideo.vue';
import LicenceBook from './LicenceBook.vue';
import { sectionIcon } from './serviceIcons';

const props = defineProps({
    title: { type: String, default: '' },
    text: { type: String, default: '' },
    primary: { type: String, default: '' },
    secondary: { type: String, default: '' },
    // A film behind everything. The section is dark then, in both themes.
    video: { type: String, default: '' },
    plans: { type: Array, default: () => [] },
    license: { type: Object, default: null },
    // Some of what the store sells: [{ title_ar, price }]
    products: { type: Array, default: () => [] },
    services: { type: Object, default: () => ({ count: 0, shown: [] }) },
    reviews: { type: Object, default: () => ({ count: 0, average: 0 }) },
});

const page = usePage();
const signedIn = computed(() => Boolean(page.props.auth?.user));

const hasPlans = computed(() => props.plans.length > 0);
const reviewsLabel = computed(() => {
    const n = props.reviews.count;
    if (n < 3) return n === 1 ? 'رأي واحد' : 'رأيان';
    return `${n} ${n > 10 ? 'رأيًا' : 'آراء'}`;
});

// «… من تحضير الدروس», «… من أوراق العمل»: the title goes on with a different word every few seconds
const WORDS = ['تحضير الدروس', 'بناء الاختبارات', 'أوراق العمل', 'سجلات المتابعة', 'ملف الإنجاز', 'الرخصة المهنية'];
const lead = computed(() => (/(^|\s)من$/.test(props.title.trim()) ? '' : 'من '));
const word = ref(0);
let turning = null;
onMounted(() => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    turning = setInterval(() => {
        if (!document.hidden && !away.value) word.value = (word.value + 1) % WORDS.length;
    }, 2600);
});
onUnmounted(() => clearInterval(turning));

// Further down the page nothing up here moves
const root = ref(null);
const away = ref(false);
let looking = null;
onMounted(() => {
    looking = new IntersectionObserver(([entry]) => { away.value = !entry.isIntersecting; });
    looking.observe(root.value);
});
onUnmounted(() => looking?.disconnect());

// A phone goes without the slide of the lesson files
const small = window.matchMedia('(max-width: 767px)');
const onPhone = ref(small.matches);
const sized = () => { onPhone.value = small.matches; };
onMounted(() => small.addEventListener('change', sized));
onUnmounted(() => small.removeEventListener('change', sized));

const riyals = (price) => `${Number(price)} ر.س`;
const cheapest = computed(() => Math.min(...props.plans.map((plan) => Number(plan.price))));

// The platform first, then one slide for each part of it. A part that is empty has no slide.
const slides = computed(() => [
    { key: 'all', label: 'المنصة' },
    !onPhone.value && {
        key: 'teacher',
        label: 'ملفات المعلم',
        title: 'كل ملفات درسك في مكان واحد',
        text: 'اختر صفك ومادتك مرة واحدة، فتجد التحضير والعرض والاختبار وأوراق العمل جاهزة للتعديل والطباعة.',
        link: signedIn.value ? { href: '/library', label: 'خدماتي' } : { href: '/register', label: 'أنشئ حسابك مجانًا' },
        icon: NotebookPen,
        listTitle: 'ملفات الدرس',
        rows: [
            { icon: NotebookPen, name: 'تحضير الدرس', note: 'Word' },
            { icon: Presentation, name: 'العرض التقديمي', note: 'PowerPoint' },
            { icon: ClipboardCheck, name: 'الاختبار ونموذج إجابته', note: 'PDF' },
            { icon: Files, name: 'أوراق العمل', note: 'Word' },
        ],
    },
    props.license && {
        key: 'license',
        label: 'الرخصة المهنية',
        title: 'استعد للرخصة المهنية بثقة',
        text: 'شرح المعايير، وأسئلة تتدرّب عليها، وملخصات للمراجعة، في مسار مرتّب لتخصص الحاسب.',
        link: { href: '#license', label: 'اكتشف المسار', plain: true },
    },
    {
        key: 'students',
        label: 'ملفات الطلاب',
        title: 'ملفات الطلاب بلا تسجيل',
        text: 'يختار الطالب صفه ومادته، ويحمّل الملفات المتاحة له مباشرة.',
        link: { href: '/students', label: 'افتح ملفات الطلاب' },
        icon: BookOpen,
        listTitle: 'ثلاث خطوات',
        rows: [
            { icon: GraduationCap, name: 'اختر صفك', note: '1' },
            { icon: Layers, name: 'اختر المادة', note: '2' },
            { icon: Download, name: 'حمّل الملف', note: '3' },
        ],
    },
    props.products.length && {
        key: 'store',
        label: 'المتجر',
        title: 'اشترِ ملفًا واحدًا بلا اشتراك',
        text: 'حقائب وملفات جاهزة تدفع ثمنها مرة واحدة، وتحمّلها بعد الدفع مباشرة.',
        link: { href: '/store', label: 'تصفّح المتجر' },
        icon: ShoppingBag,
        listTitle: 'من المتجر',
        rows: props.products.map((product) => ({ icon: Files, name: product.title_ar, note: riyals(product.price) })),
    },
    hasPlans.value && {
        key: 'plans',
        label: 'الباقات',
        title: `اشتراكات تبدأ من ${riyals(cheapest.value)}`,
        text: 'اشترك في مادة واحدة أو في كل المواد، بالمدة التي تناسبك.',
        link: { href: '#pricing', label: 'قارن الباقات', plain: true },
        icon: CreditCard,
        listTitle: 'الباقات',
        rows: props.plans.slice(0, 4).map((plan) => ({ icon: Check, name: plan.name_ar, note: riyals(plan.price) })),
    },
].filter(Boolean));
</script>

<template>
    <!-- Fills the first screen. The film goes on under the header; without a film the header lies above. -->
    <section ref="root" :class="['relative overflow-hidden flex', away ? 'away' : '', video ? 'dark -mt-16 pt-16 min-h-[100svh]' : 'min-h-[calc(100svh-4rem)]']">
        <HeroVideo v-if="video" :src="video" />
        <HeroBackdrop v-else />
        <HeroSlider v-slot="{ slide }" :slides="slides">
        <div v-if="slide.key === 'all'" class="relative w-full max-w-6xl mx-auto px-4 sm:px-6 pt-12 pb-10 sm:pt-16 sm:pb-14 lg:py-14 grid lg:grid-cols-[1.05fr_1fr] gap-12 lg:gap-10 items-center">
            <div class="max-lg:text-center space-y-5 min-w-0">
                <h1 class="hero-in text-[32px] sm:text-[44px] lg:text-[50px] font-bold text-primary-dark leading-[1.35]">
                    {{ title }}
                    <span class="relative block text-accent h-[1.45em] overflow-hidden whitespace-nowrap">
                        <span class="sr-only">{{ lead }}{{ WORDS.join('، ') }}</span>
                        <Transition name="word">
                            <span :key="word" class="block" aria-hidden="true">{{ lead }}{{ WORDS[word] }}</span>
                        </Transition>
                    </span>
                </h1>

                <p v-if="text" class="hero-in text-[15px] sm:text-lg text-ink-secondary leading-relaxed max-w-xl max-lg:mx-auto">{{ text }}</p>

                <div class="grid grid-cols-2 sm:flex sm:flex-wrap max-lg:justify-center gap-3 pt-1">
                    <Link :href="signedIn ? '/dashboard' : '/register'" class="max-sm:col-span-2 min-h-[48px] px-6 inline-flex items-center justify-center gap-2 rounded-full glass glass-orange text-on-accent text-base font-semibold">
                        {{ signedIn ? 'لوحة التحكم' : primary || 'ابدأ الآن مجانًا' }}
                        <ArrowLeft class="w-4 h-4 shrink-0" :stroke-width="2" aria-hidden="true" />
                    </Link>
                    <a v-if="hasPlans" href="#pricing" class="min-h-[48px] px-4 sm:px-6 inline-flex items-center justify-center rounded-full glass text-ink text-sm sm:text-base font-semibold">{{ secondary || 'الباقات' }}</a>
                    <Link href="/students" :class="['min-h-[48px] px-4 sm:px-6 inline-flex items-center justify-center rounded-full glass text-ink text-sm sm:text-base font-semibold', hasPlans ? '' : 'max-sm:col-span-2']">ملفات الطلاب</Link>
                </div>

                <a v-if="reviews.count" href="#reviews" class="inline-flex items-center gap-2 min-h-[40px] text-sm font-semibold text-ink-secondary hover:text-ink">
                    <span class="text-logo text-base tracking-wide" aria-hidden="true">★★★★★</span>
                    <span class="tabular-nums">{{ reviews.average }} · {{ reviewsLabel }}</span>
                </a>
            </div>

            <!-- What the account looks like inside. A picture only: nothing here can be opened. A phone shows the words alone; a tablet shows the picture above them. -->
            <div class="relative max-md:hidden max-lg:order-first mx-1 sm:mx-6 lg:mx-0 select-none" aria-hidden="true">
                <svg class="absolute -inset-10 w-[calc(100%+5rem)] h-[calc(100%+5rem)] text-logo max-sm:hidden" viewBox="0 0 400 400" fill="none" preserveAspectRatio="none">
                    <ellipse cx="200" cy="200" rx="190" ry="150" stroke="currentColor" stroke-opacity=".35" stroke-dasharray="4 5" transform="rotate(24 200 200)" vector-effect="non-scaling-stroke" />
                    <ellipse cx="200" cy="200" rx="185" ry="165" stroke="#5D7272" stroke-opacity=".3" transform="rotate(-18 200 200)" vector-effect="non-scaling-stroke" />
                </svg>

                <div class="relative rounded-[28px] glass overflow-hidden">
                    <div class="h-12 px-4 flex items-center gap-3 border-b border-ink/10">
                        <span class="flex gap-1.5"><i class="w-2.5 h-2.5 rounded-full bg-logo" /><i class="w-2.5 h-2.5 rounded-full bg-border-strong" /><i class="w-2.5 h-2.5 rounded-full bg-primary" /></span>
                        <span class="flex-1 h-7 rounded-full bg-ink/8 flex items-center justify-center gap-1.5 text-xs text-ink-secondary"><Search class="w-3 h-3" /> معلم الحاسب / خدماتي</span>
                    </div>
                    <div class="flex">
                        <div class="logo-panel glass-bar w-14 sm:w-20 shrink-0 p-2.5 sm:p-3 space-y-2.5">
                            <i class="block h-3 rounded-[3px] bg-logo" />
                            <i v-for="n in 7" :key="n" :class="['block h-2 rounded-[3px] bg-border-strong/60', n > 4 ? 'max-sm:hidden' : '']" :style="{ width: `${[80, 95, 60, 85, 70, 90, 55][n - 1]}%` }" />
                        </div>
                        <div class="flex-1 min-w-0 p-3 sm:p-4 grid grid-cols-3 gap-2 sm:gap-3">
                            <div v-for="(service, n) in services.shown" :key="service.name_ar" :class="['rounded-[18px] glass-tile px-1.5 py-3 sm:py-4 flex flex-col items-center gap-2 text-center', n > 2 ? 'max-sm:hidden' : '']">
                                <span class="w-9 h-9 rounded-[12px] bg-accent-soft text-accent inline-flex items-center justify-center"><component :is="sectionIcon(service.category)" class="w-[18px] h-[18px]" :stroke-width="1.75" /></span>
                                <span class="text-[11px] sm:text-xs font-semibold text-ink leading-snug line-clamp-2">{{ service.name_ar }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="float absolute -top-6 start-2 sm:-start-4 rounded-[20px] glass px-3 py-2.5 flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-[12px] bg-success-soft text-success inline-flex items-center justify-center"><Check class="w-5 h-5" /></span>
                    <span class="text-sm font-bold text-ink leading-tight">الاختبار جاهز<small class="block text-xs font-normal text-ink-secondary mt-0.5">مع نموذج الإجابة</small></span>
                </div>
                <div class="float float-late absolute -bottom-7 start-6 sm:start-16 rounded-[20px] glass px-3 py-2.5 flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-[12px] bg-accent-soft text-accent inline-flex items-center justify-center"><Layers class="w-5 h-5" /></span>
                    <span class="text-sm font-bold text-ink leading-tight">توزيع المنهج<small class="block text-xs font-normal text-ink-secondary mt-0.5">مرتّب بالأسابيع</small></span>
                </div>
                <div v-if="services.count" class="float float-late absolute -top-5 -end-1 sm:-top-7 sm:-end-6 rounded-[20px] glass glass-orange text-on-accent px-4 py-2 text-center -rotate-3">
                    <b class="block text-2xl leading-tight tabular-nums">{{ services.count }}</b>
                    <span class="text-xs font-semibold">خدمة</span>
                </div>
            </div>
        </div>

        <div v-else class="relative w-full max-w-6xl mx-auto px-4 sm:px-6 pt-10 pb-10 lg:py-14 grid lg:grid-cols-[1.05fr_1fr] gap-10 items-center">
            <div class="max-lg:text-center space-y-5 min-w-0">
                <h2 class="text-[32px] sm:text-[42px] lg:text-[48px] font-bold text-primary-dark leading-[1.35]">{{ slide.title }}</h2>
                <p class="text-[15px] sm:text-lg text-ink-secondary leading-relaxed max-w-xl max-lg:mx-auto">{{ slide.text }}</p>
                <component
                    :is="slide.link.plain ? 'a' : Link"
                    :href="slide.link.href"
                    class="max-sm:w-full min-h-[48px] px-7 inline-flex items-center justify-center gap-2 rounded-full glass glass-orange text-on-accent text-base font-semibold"
                >
                    {{ slide.link.label }}
                    <ArrowLeft class="w-4 h-4 shrink-0" :stroke-width="2" aria-hidden="true" />
                </component>
            </div>
            <LicenceBook v-if="slide.key === 'license'" class="max-md:hidden max-lg:order-first" :license="license" glass />
            <HeroList v-else class="max-md:hidden max-lg:order-first" :icon="slide.icon" :title="slide.listTitle" :rows="slide.rows" />
        </div>
        </HeroSlider>
    </section>
</template>

<style scoped>
.word-enter-active,
.word-leave-active {
    transition: transform 320ms cubic-bezier(0.2, 0.7, 0.2, 1), opacity 220ms;
}

/* The old word leaves while the new one comes, so the line is never empty */
.word-leave-active {
    position: absolute;
    inset-inline: 0;
    top: 0;
}

.word-enter-from {
    transform: translateY(70%);
    opacity: 0;
}

.word-leave-to {
    transform: translateY(-70%);
    opacity: 0;
}

@media (prefers-reduced-motion: no-preference) {
    .float {
        animation: float 5s ease-in-out infinite alternate;
    }

    .float-late {
        animation-delay: -2.5s;
    }

    .away .float,
    .invisible .float {
        animation: none;
    }
}

@keyframes float {
    from {
        translate: 0 -4px;
    }
    to {
        translate: 0 5px;
    }
}
</style>
