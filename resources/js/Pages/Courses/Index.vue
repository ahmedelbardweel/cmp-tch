<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppLayout from '../../Layouts/AppLayout.vue';
import EmptyState from '../../Components/UI/EmptyState.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import CourseCard from '../../Components/Courses/CourseCard.vue';

const props = defineProps({
    courses: Array,
});

const { locale } = useNames();
const sections = computed(() => [
    { key: 'open', title: locale.value === 'ar' ? 'مفتوحة لك' : 'Open for you', courses: props.courses.filter((c) => c.open) },
    { key: 'locked', title: locale.value === 'ar' ? 'تُفتح بالاشتراك' : 'Open with a subscription', courses: props.courses.filter((c) => !c.open) },
].filter((s) => s.courses.length));
</script>

<template>
    <Head :title="locale === 'ar' ? 'الرخصة المهنية' : 'Professional Licence'" />

    <AppLayout
        :title="locale === 'ar' ? 'الرخصة المهنية' : 'Professional Licence'"
    >
        <section v-for="section in sections" :key="section.key" class="space-y-3">
            <h2 class="text-base font-bold text-ink">{{ section.title }}</h2>
            <div :class="['grid grid-cols-1 gap-3 sm:gap-4', section.key === 'open' ? '' : 'sm:grid-cols-2 xl:grid-cols-3']">
                <CourseCard v-for="course in section.courses" :key="course.id" data-tour="course" :course="course" />
            </div>
        </section>

        <AppCard v-if="!courses.length">
            <EmptyState icon="course" :text="locale === 'ar' ? 'لا توجد دورات بعد' : 'No courses yet'" />
        </AppCard>
    </AppLayout>
</template>
