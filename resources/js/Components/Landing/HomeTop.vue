<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Check, FileText, LayoutGrid, Presentation } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';

defineProps({
    badge: { type: String, default: '' },
    title: { type: String, default: '' },
    text: { type: String, default: '' },
    primary: { type: String, default: '' },
    secondary: { type: String, default: '' },
});

const page = usePage();
const { t } = useNames();
const signedIn = computed(() => Boolean(page.props.auth?.user));

const files = computed(() => [
    [FileText, t('تحضير الدرس', 'Lesson plan')],
    [Presentation, t('العرض التقديمي', 'Presentation')],
    [Check, t('اختبار ونموذج الإجابة', 'Exam and answer key')],
]);
</script>

<template>
    <section class="home-wrap pt-8 sm:pt-[60px] grid lg:grid-cols-[1fr_47.4%] gap-7 sm:gap-10 items-center">
        <div class="min-w-0">
            <p v-if="badge" class="hero-in inline-flex items-center gap-2 min-h-9 px-3.5 rounded-full bg-band text-sm sm:text-[15px] font-medium text-ink-secondary">
                <i class="w-[7px] h-[7px] rounded-full bg-logo shrink-0" aria-hidden="true" />{{ badge }}
            </p>
            <h1 class="hero-in mt-4 text-[36px] sm:text-[52px] xl:text-[60px] font-bold text-primary-dark leading-[1.4]">{{ title }}</h1>
            <p v-if="text" class="hero-in mt-3 sm:mt-5 text-base sm:text-[19px] text-ink-secondary leading-[1.9] max-w-[540px]">{{ text }}</p>
            <div class="mt-5 flex flex-col sm:flex-row gap-2.5 sm:gap-3">
                <Link :href="signedIn ? '/dashboard' : '/register'" class="home-btn bg-logo hover:bg-logo-hover text-on-accent">
                    {{ signedIn ? t('لوحة التحكم', 'Dashboard') : primary }}
                    <ArrowLeft class="w-[18px] h-[18px] shrink-0 ltr:rotate-180" :stroke-width="2" aria-hidden="true" />
                </Link>
                <a href="#finder" class="home-btn border border-border-strong text-ink hover:bg-surface-subtle">{{ secondary }}</a>
            </div>
        </div>

        <!-- A picture of what a lesson holds: nothing here can be opened -->
        <div class="home-dots bg-panel rounded-[20px] p-4 sm:px-8 sm:py-9 lg:min-h-[410px] flex flex-col justify-center">
            <div class="flex items-center justify-between gap-3 px-1 text-sm sm:text-[16px]">
                <p class="inline-flex items-center gap-2.5 font-semibold text-white"><LayoutGrid class="w-4 h-4 text-[#E39A4E]" :stroke-width="1.75" aria-hidden="true" />{{ t('من مكتبة الدروس', 'From the lesson library') }}</p>
                <p class="text-[#C9D5D2]">{{ t('معاينة', 'Preview') }}</p>
            </div>
            <div class="mt-3 rounded-[20px] bg-surface p-4 sm:p-5">
                <p class="text-sm sm:text-[15px] font-semibold text-accent">{{ t('مثال / المهارات الرقمية', 'Example / Digital Skills') }}</p>
                <p class="mt-1 text-xl sm:text-[28px] font-bold text-primary-dark leading-snug">{{ t('أساسيات البرمجة', 'Programming basics') }}</p>
                <ul class="mt-3 space-y-2" data-still>
                    <li v-for="[icon, name] in files" :key="name" class="min-h-[38px] px-3 py-1.5 rounded-mini bg-primary-soft flex items-center gap-2.5 text-sm sm:text-[15px]">
                        <component :is="icon" class="w-4 h-4 shrink-0 text-ink-secondary" :stroke-width="1.75" aria-hidden="true" />
                        <span class="flex-1 min-w-0 font-semibold text-ink">{{ name }}</span>
                        <span class="text-ink-secondary">{{ t('قابل للتعديل', 'Editable') }}</span>
                    </li>
                </ul>
            </div>
        </div>
    </section>
</template>
