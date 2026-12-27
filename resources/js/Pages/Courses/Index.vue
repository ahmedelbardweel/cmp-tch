<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';

defineProps({
    courses: Array,
});

const { locale } = useLocale();
const nameOf = (obj, arKey = 'title_ar', enKey = 'title_en') =>
    obj ? (locale.value === 'ar' ? obj[arKey] : (obj[enKey] || obj[arKey])) : '';
</script>

<template>
    <Head :title="locale === 'ar' ? 'التطوير المهني' : 'Professional Development'" />

    <AppLayout :title="locale === 'ar' ? 'التطوير المهني' : 'Professional Development'">
        <div v-if="courses.length" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <AppCard v-for="course in courses" :key="course.id">
                <div class="flex flex-col justify-between h-full gap-4">
                    <div class="space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h3 class="text-base font-bold text-primary-dark">{{ nameOf(course) }}</h3>
                                <p v-if="course.instructor_name" class="text-xs text-ink-muted mt-0.5">
                                    {{ locale === 'ar' ? `المدرب: ${course.instructor_name}` : `Instructor: ${course.instructor_name}` }}
                                </p>
                            </div>
                            <AppBadge :variant="course.progress_percent === 100 ? 'success' : 'accent'">
                                {{ course.progress_percent }}%
                            </AppBadge>
                        </div>

                        <p v-if="nameOf(course, 'description_ar', 'description_en')" class="text-sm text-ink-secondary leading-relaxed line-clamp-2">
                            {{ nameOf(course, 'description_ar', 'description_en') }}
                        </p>

                        <!-- Progress Bar -->
                        <div class="space-y-1.5 pt-1">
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

                    <div class="pt-2 border-t border-border-subtle">
                        <Link :href="`/courses/${course.id}`" class="block">
                            <AppButton :variant="course.progress_percent === 100 ? 'secondary' : 'primary'" class="w-full">
                                <template v-if="course.progress_percent === 100">
                                    {{ locale === 'ar' ? 'مكتملة — مراجعة الدروس' : 'Completed — Review' }}
                                </template>
                                <template v-else-if="course.completed_lessons > 0">
                                    {{ locale === 'ar' ? 'متابعة الدورة' : 'Continue Course' }}
                                </template>
                                <template v-else>
                                    {{ locale === 'ar' ? 'ابدأ المشاهدة' : 'Start Watching' }}
                                </template>
                            </AppButton>
                        </Link>
                    </div>
                </div>
            </AppCard>
        </div>

        <AppCard v-else>
            <p class="text-sm text-ink-muted py-8 text-center">
                {{ locale === 'ar' ? 'لا توجد دورات مهنية منشورة حالياً.' : 'No professional courses published yet.' }}
            </p>
        </AppCard>
    </AppLayout>
</template>
