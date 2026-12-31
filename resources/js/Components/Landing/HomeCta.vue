<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Check, ClipboardCheck, NotebookPen, Presentation } from 'lucide-vue-next';

defineProps({
    title: { type: String, default: '' },
    text: { type: String, default: '' },
    hasPlans: { type: Boolean, default: false },
});

const page = usePage();
const signedIn = computed(() => Boolean(page.props.auth?.user));

const papers = [
    [Presentation, 'العرض التقديمي', 'شرح وأنشطة', 'PowerPoint'],
    [ClipboardCheck, 'الاختبار الفتري', 'مع نموذج الإجابة', 'PDF · Word'],
    [NotebookPen, 'تحضير الدرس', 'لكل حصة', 'PDF · Word'],
];
const promises = ['وصول فوري بعد الاشتراك', 'ملفات قابلة للتعديل', 'دعم مباشر طوال العام'];
</script>

<template>
    <div class="max-w-6xl mx-auto px-4 sm:px-6">
        <div class="logo-panel night rounded-[5px] text-ink px-5 py-10 sm:p-12 overflow-hidden">
            <div class="grid lg:grid-cols-[1.4fr_1fr] gap-12 items-center">
                <div class="max-lg:text-center space-y-5 min-w-0">
                    <h2 class="text-2xl sm:text-[38px] font-bold text-white leading-snug">{{ title }}</h2>
                    <p v-if="text" class="text-sm sm:text-lg text-ink-secondary leading-relaxed">{{ text }}</p>
                    <div class="flex flex-wrap max-lg:justify-center gap-3 pt-1">
                        <a v-if="hasPlans" href="#pricing" class="max-sm:w-full min-h-[48px] px-8 inline-flex items-center justify-center gap-2 rounded-[5px] bg-logo hover:bg-logo-hover text-on-accent text-base font-semibold transition">اشترك الآن <ArrowLeft class="w-4 h-4" :stroke-width="2" aria-hidden="true" /></a>
                        <Link :href="signedIn ? '/dashboard' : '/register'" class="max-sm:w-full min-h-[48px] px-7 inline-flex items-center justify-center rounded-[5px] border border-white/25 bg-white/6 hover:bg-white/12 text-white text-base font-semibold transition">{{ signedIn ? 'لوحة التحكم' : 'حساب مجاني' }}</Link>
                    </div>
                </div>

                <div class="relative h-52 max-w-xs w-full mx-auto max-sm:hidden" aria-hidden="true">
                    <div v-for="([icon, name, note, kind], n) in papers" :key="name" class="paper absolute inset-x-4 top-4 rounded-[5px] bg-white p-4 shadow-2xl" :style="{ '--turn': `${[7, -6, 1][n]}deg`, '--drop': `${n * 14}px` }">
                        <div class="flex items-center gap-3">
                            <span class="w-10 h-10 rounded-[5px] bg-[#FBF4EC] text-[#A65E18] inline-flex items-center justify-center"><component :is="icon" class="w-5 h-5" :stroke-width="1.75" /></span>
                            <span class="text-[15px] font-bold text-[#242E2E] leading-tight">{{ name }}<small class="block text-xs font-normal text-[#5A6666] mt-1">{{ note }}</small></span>
                        </div>
                        <i class="block h-1.5 rounded bg-[#E5E7EB] mt-4" /><i class="block h-1.5 rounded bg-[#E5E7EB] mt-2 w-4/5" /><i class="block h-1.5 rounded bg-[#F0D9BE] mt-2 w-1/2" />
                        <p class="flex justify-between text-xs text-[#5A6666] mt-4"><span dir="ltr">{{ kind }}</span><b class="text-[#A65E18]">جاهز</b></p>
                    </div>
                </div>
            </div>
            <ul class="mt-9 pt-6 border-t border-white/12 flex flex-wrap max-lg:justify-center gap-x-8 gap-y-3 text-sm sm:text-base text-ink-secondary">
                <li v-for="promise in promises" :key="promise" class="inline-flex items-center gap-2"><Check class="w-4 h-4 text-[#E39A4E]" aria-hidden="true" /> {{ promise }}</li>
            </ul>
        </div>
    </div>
</template>

<style scoped>
.paper {
    transform: translateY(var(--drop)) rotate(var(--turn));
}
</style>
