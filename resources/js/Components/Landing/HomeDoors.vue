<script setup>
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, BookOpen, ClipboardCheck, Download, Files, GraduationCap, Layers, ListChecks, NotebookPen, Presentation, Table2, UserRound } from 'lucide-vue-next';

const props = defineProps({
    hasPlans: { type: Boolean, default: false },
    license: { type: Object, default: null },
    servicesCount: { type: Number, default: 0 },
});

const page = usePage();
const signedIn = computed(() => Boolean(page.props.auth?.user));

const doors = computed(() => [
    {
        key: 'teacher',
        icon: UserRound,
        name: 'أنا معلم',
        text: 'أريد تحضيرًا جاهزًا وملفات موادي بسرعة.',
        title: 'ما تجده في حساب المعلم',
        rows: [
            [NotebookPen, 'تحضير جاهز لكل درس', 'لكل حصة'],
            [Presentation, 'عروض وأنشطة ومشاريع', 'قابلة للتعديل'],
            [ClipboardCheck, 'اختبارات ونماذج إجابة', 'جاهزة'],
            [Table2, 'سجلات متابعة وتقارير', 'جاهزة'],
        ],
        links: signedIn.value
            ? [{ href: '/library', label: 'خدماتي' }]
            : [
                  { href: '/register', label: 'ابدأ مجانًا' },
                  props.hasPlans && { href: '#pricing', label: 'الباقات', plain: true },
              ].filter(Boolean),
    },
    {
        key: 'student',
        icon: BookOpen,
        name: 'أنا طالب',
        text: 'أبحث عن ملفات تساعدني على المراجعة.',
        title: 'ثلاث خطوات للطالب',
        rows: [
            [GraduationCap, 'اختر صفك', 'بلا تسجيل'],
            [Layers, 'اختر المادة', ''],
            [Download, 'حمّل الملف', 'مجانًا'],
        ],
        links: [{ href: '/students', label: 'ملفات الطلاب' }],
    },
    props.license && {
        key: 'license',
        icon: GraduationCap,
        name: 'أستعد للرخصة المهنية',
        short: 'الرخصة المهنية',
        text: 'أريد خطة واضحة وتدريبًا قبل الاختبار.',
        title: 'مسار الرخصة المهنية',
        rows: [
            [BookOpen, 'شرح المعايير', 'تعلّم'],
            [ListChecks, 'أسئلة على كل معيار', 'تدرّب'],
            [Files, 'ملخصات', 'راجع'],
        ],
        links: [{ href: '#license', label: 'ابدأ خطة الاستعداد', plain: true }],
    },
].filter(Boolean));

const open = ref('teacher');
const now = computed(() => doors.value.find((door) => door.key === open.value) || doors.value[0]);
</script>

<template>
    <div class="max-w-6xl mx-auto px-4 sm:px-6 space-y-8 sm:space-y-10">
        <h2 class="text-center text-xl sm:text-2xl font-bold text-primary-dark leading-relaxed">اختر ما يناسبك، ونوصلك إلى ملفاتك</h2>

        <div class="grid lg:grid-cols-2 gap-4 lg:gap-6 items-stretch" data-still>
            <!-- Beside each other on phones, under each other beside the panel on wide screens -->
            <div role="tablist" aria-label="من أنت؟" :class="['grid gap-2.5 lg:gap-4 lg:grid-cols-1', doors.length > 2 ? 'grid-cols-3' : 'grid-cols-2']">
                <button
                    v-for="(door, n) in doors"
                    :id="`door-${door.key}`"
                    :key="door.key"
                    type="button"
                    role="tab"
                    :aria-selected="now.key === door.key"
                    aria-controls="door-panel"
                    :class="[
                        'rounded-[5px] border bg-surface p-3 sm:p-4 lg:p-6 flex max-lg:flex-col items-center gap-2.5 lg:gap-5 text-center lg:text-start cursor-pointer transition',
                        now.key === door.key ? 'border-logo shadow-[0_10px_30px_-18px_var(--color-logo)]' : 'border-border hover:border-border-strong',
                    ]"
                    @click="open = door.key"
                >
                    <span :class="['w-11 h-11 lg:w-14 lg:h-14 shrink-0 rounded-[5px] inline-flex items-center justify-center transition', now.key === door.key ? 'bg-logo text-on-accent' : 'bg-surface-subtle text-ink-muted']">
                        <component :is="door.icon" class="w-5 h-5 lg:w-6 lg:h-6" :stroke-width="1.75" aria-hidden="true" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span :class="['block text-sm lg:text-xl font-bold leading-snug', now.key === door.key ? 'text-accent' : 'text-primary-dark']">
                            <span class="lg:hidden">{{ door.short || door.name }}</span><span class="max-lg:hidden">{{ door.name }}</span>
                        </span>
                        <span class="block max-lg:hidden text-base text-ink-secondary mt-1.5">{{ door.text }}</span>
                    </span>
                    <span class="max-lg:hidden self-start text-sm font-bold text-ink-muted tabular-nums" aria-hidden="true">0{{ n + 1 }}</span>
                </button>
            </div>

            <div id="door-panel" role="tabpanel" :aria-labelledby="`door-${now.key}`" class="logo-panel night rounded-[5px] p-5 sm:p-7 text-ink lg:min-h-[440px]">
                <Transition name="door" mode="out-in">
                    <div :key="now.key" class="h-full flex flex-col gap-5">
                        <div>
                            <h3 class="text-lg sm:text-xl font-bold text-white">{{ now.title }}</h3>
                            <p class="lg:hidden text-sm text-ink-secondary mt-1">{{ now.text }}</p>
                        </div>
                        <ul class="space-y-2.5 sm:space-y-3">
                            <li v-for="[icon, name, note] in now.rows" :key="name" class="min-h-[56px] rounded-[5px] border border-white/12 bg-white/6 px-3.5 sm:px-4 py-2.5 flex items-center gap-3">
                                <span class="w-9 h-9 shrink-0 rounded-[5px] bg-white/8 text-[#E39A4E] inline-flex items-center justify-center"><component :is="icon" class="w-[18px] h-[18px]" :stroke-width="1.75" aria-hidden="true" /></span>
                                <span class="flex-1 min-w-0 text-[15px] sm:text-base font-semibold text-white">{{ name }}</span>
                                <span v-if="note" class="shrink-0 rounded-full border border-white/12 px-2.5 sm:px-3 py-1 text-xs text-ink-secondary">{{ note }}</span>
                            </li>
                        </ul>
                        <div class="mt-auto flex flex-wrap gap-3 pt-1">
                            <component
                                :is="link.plain ? 'a' : Link"
                                v-for="(link, n) in now.links"
                                :key="link.href"
                                :href="link.href"
                                :class="[
                                    'flex-1 min-h-[48px] px-5 inline-flex items-center justify-center gap-2 rounded-[5px] text-base font-semibold transition',
                                    n ? 'border border-white/25 bg-white/6 hover:bg-white/12 text-white' : 'bg-logo hover:bg-logo-hover text-on-accent',
                                ]"
                            >
                                {{ link.label }}
                                <ArrowLeft v-if="!n" class="w-4 h-4 shrink-0" :stroke-width="2" aria-hidden="true" />
                            </component>
                        </div>
                        <p v-if="now.key === 'teacher' && servicesCount" class="text-sm text-ink-secondary"><b class="text-[#E39A4E] text-lg tabular-nums">{{ servicesCount }}</b> خدمة داخل الحساب</p>
                    </div>
                </Transition>
            </div>
        </div>
    </div>
</template>

<style scoped>
.door-enter-active,
.door-leave-active {
    transition: opacity 160ms, transform 220ms cubic-bezier(0.2, 0.7, 0.2, 1);
}

.door-enter-from {
    opacity: 0;
    transform: translateY(10px);
}

.door-leave-to {
    opacity: 0;
}
</style>
