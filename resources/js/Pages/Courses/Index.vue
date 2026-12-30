<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import CourseCover from '../../Components/Content/CourseCover.vue';

const props = defineProps({
    courses: Array,
});

const { locale, you } = useNames();
const nameOf = (obj, arKey = 'title_ar', enKey = 'title_en') =>
    obj ? (locale.value === 'ar' ? obj[arKey] : (obj[enKey] || obj[arKey])) : '';
const sections = computed(() => [
    { key: 'open', title: locale.value === 'ar' ? 'مفتوحة لك' : 'Open for you', courses: props.courses.filter((c) => c.open) },
    { key: 'locked', title: locale.value === 'ar' ? 'تُفتح بالاشتراك' : 'Open with a subscription', courses: props.courses.filter((c) => !c.open) },
].filter((s) => s.courses.length));
</script>

<template>
    <Head :title="locale === 'ar' ? 'الرخصة المهنية' : 'Professional Licence'" />

    <AppLayout
        :title="locale === 'ar' ? 'الرخصة المهنية' : 'Professional Licence'"
        :intro="you('شرح معايير الرخصة وأسئلتها، ودورات قصيرة لمعلمي الحاسب. تشاهد الدروس متى شئت ويُحفظ تقدمك.', 'شرح معايير الرخصة وأسئلتها، ودورات قصيرة لمعلمات الحاسب. تشاهدين الدروس متى شئتِ ويُحفظ تقدمك.', 'The licence standards and questions, with short courses for computer teachers. Watch any time; your progress is saved.')"
    >
        <section v-for="section in sections" :key="section.key" class="space-y-3">
            <h2 class="text-base font-bold text-ink">{{ section.title }}</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
            <article v-for="course in section.courses" data-tour="course" :key="course.id" class="rounded-[5px] border border-border bg-surface overflow-hidden flex flex-col">
                <div class="relative border-b border-border-subtle">
                    <component :is="course.open || course.free_lessons ? Link : 'div'" :href="course.open || course.free_lessons ? `/courses/${course.id}` : undefined" class="block" tabindex="-1" aria-hidden="true">
                        <CourseCover :src="course.cover_url" />
                    </component>
                    <AppBadge v-if="!course.open" variant="neutral" class="absolute top-2.5 end-2.5">{{ locale === 'ar' ? 'للمشتركين' : 'Subscribers' }}</AppBadge>
                    <AppBadge v-else :variant="course.progress_percent === 100 ? 'success' : 'accent'" class="absolute top-2.5 end-2.5">{{ course.progress_percent }}%</AppBadge>
                </div>
                <div class="p-4 flex flex-col justify-between flex-1 gap-4">
                    <div class="space-y-2.5">
                        <div>
                            <h3 class="text-base font-bold text-primary-dark">{{ nameOf(course) }}</h3>
                            <p v-if="course.instructor_name" class="text-xs text-ink-muted mt-0.5">
                                {{ locale === 'ar' ? `المدرب: ${course.instructor_name}` : `Instructor: ${course.instructor_name}` }}
                            </p>
                        </div>

                        <p v-if="nameOf(course, 'description_ar', 'description_en')" class="text-sm text-ink-secondary leading-relaxed line-clamp-2">
                            {{ nameOf(course, 'description_ar', 'description_en') }}
                        </p>

                        <!-- Progress Bar -->
                        <p v-if="!course.open" class="text-xs text-ink-secondary">{{ locale === 'ar' ? `عدد الدروس: ${course.total_lessons}` : `Lessons: ${course.total_lessons}` }}</p>
                        <div v-else class="space-y-1.5 pt-1">
                            <div class="flex items-center justify-between text-xs text-ink-muted">
                                <span>
                                    {{ locale === 'ar'
                                        ? `تم إنجاز ${course.completed_lessons} من ${course.total_lessons} دروس`
                                        : `${course.completed_lessons} / ${course.total_lessons} lessons completed` }}
                                </span>
                                <span v-if="course.total_minutes">
                                    {{ course.total_minutes }} {{ locale === 'ar' ? 'دقيقة' : 'min' }}
                                </span>
                            </div>
                            <div class="w-full h-2 rounded-[5px] bg-surface-subtle overflow-hidden border border-border-subtle">
                                <div
                                    class="h-full bg-accent transition-all duration-300"
                                    :style="{ width: `${course.progress_percent}%` }"
                                />
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-border-subtle">
                        <div v-if="!course.open" class="flex flex-wrap gap-2">
                            <Link v-if="course.free_lessons" :href="`/courses/${course.id}`" class="flex-1"><AppButton class="w-full">{{ you('جرّب مجانًا', 'جرّبي مجانًا', 'Try free') }}</AppButton></Link>
                            <Link href="/subscriptions" class="flex-1"><AppButton variant="secondary" class="w-full">{{ you('اشترك لفتحها', 'اشتركي لفتحها', 'Subscribe') }}</AppButton></Link>
                        </div>
                        <Link v-else :href="`/courses/${course.id}`" class="block">
                            <AppButton :variant="course.progress_percent === 100 ? 'secondary' : 'primary'" class="w-full">
                                <template v-if="course.progress_percent === 100">
                                    {{ locale === 'ar' ? 'مكتملة — مراجعة الدروس' : 'Completed — Review' }}
                                </template>
                                <template v-else-if="course.completed_lessons > 0">
                                    {{ locale === 'ar' ? 'متابعة الدورة' : 'Continue Course' }}
                                </template>
                                <template v-else>
                                    {{ you('ابدأ الدورة', 'ابدئي الدورة', 'Start Course') }}
                                </template>
                            </AppButton>
                        </Link>
                    </div>
                </div>
            </article>
            </div>
        </section>

        <AppCard v-if="!courses.length">
            <p class="text-sm text-ink-muted py-8 text-center">
                {{ locale === 'ar' ? 'لا توجد دورات مهنية منشورة حالياً.' : 'No professional courses published yet.' }}
            </p>
        </AppCard>
    </AppLayout>
</template>
