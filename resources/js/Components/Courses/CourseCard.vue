<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { LockKeyhole } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import CardMenu from '../Content/CardMenu.vue';
import CourseCover from '../Content/CourseCover.vue';
import AppBadge from '../UI/AppBadge.vue';
import AppButton from '../UI/AppButton.vue';
import AppIcon from '../UI/AppIcon.vue';

// A course for the teacher. An open one is wide, with the progress and one button to go on.
// A closed one is upright: what is in it, then the button to subscribe, and a free try when it has one.
const props = defineProps({ course: { type: Object, required: true } });

const { locale, t, you, titleOf } = useNames();
const done = computed(() => props.course.open && props.course.progress_percent === 100);
const href = computed(() => (props.course.open || props.course.free_lessons ? `/courses/${props.course.id}` : undefined));
const description = computed(() => (locale.value === 'ar' ? props.course.description_ar : props.course.description_en || props.course.description_ar));

/** درس واحد، درسان، 3 دروس، 11 درسًا */
const lessons = computed(() => {
    const n = props.course.total_lessons;
    if (locale.value !== 'ar') return n === 1 ? '1 lesson' : `${n} lessons`;
    if (n === 0) return 'لا دروس بعد';
    if (n === 1) return 'درس واحد';
    if (n === 2) return 'درسان';
    const rest = n % 100;
    if (rest >= 3 && rest <= 10) return `${n} دروس`;
    return rest >= 11 ? `${n} درسًا` : `${n} درس`;
});
</script>

<template>
    <article :class="['h-full rounded-card border border-border bg-surface overflow-hidden flex flex-col', course.open ? 'sm:flex-row' : '']">
        <div :class="['relative shrink-0 border-border-subtle bg-primary-soft', course.open ? 'max-sm:border-b sm:border-e sm:w-64 lg:w-72 sm:flex sm:items-center' : 'border-b']">
            <component :is="href ? Link : 'div'" :href="href" class="block w-full" tabindex="-1" aria-hidden="true">
                <CourseCover :src="course.cover_url" />
            </component>
            <AppBadge v-if="done" variant="success" class="absolute top-3 end-3">{{ t('مكتملة', 'Completed') }}</AppBadge>
            <AppBadge v-else-if="!course.open && course.free_lessons" variant="success" class="absolute top-3 end-3">{{ t('تجربة مجانية', 'Free try') }}</AppBadge>
            <AppBadge v-else-if="!course.open" class="absolute top-3 end-3"><LockKeyhole class="w-3 h-3" :stroke-width="2" aria-hidden="true" />{{ t('للمشتركين', 'Subscribers') }}</AppBadge>
        </div>

        <div class="flex-1 min-w-0 p-4 sm:p-5 flex flex-col gap-4">
            <div class="flex-1 space-y-2">
                <div class="flex items-start justify-between gap-2">
                    <h3 class="text-base sm:text-lg font-bold text-ink leading-snug">{{ titleOf(course) }}</h3>
                    <CardMenu kind="course" :id="course.id" :name="titleOf(course)" class="-mt-2 -me-2" />
                </div>
                <p v-if="description" class="text-sm text-ink-secondary leading-relaxed line-clamp-2">{{ description }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs sm:text-sm text-ink-secondary">
                <span class="inline-flex items-center gap-1.5 whitespace-nowrap"><AppIcon name="course" class="text-accent" />{{ lessons }}</span>
                <span v-if="course.total_minutes" class="inline-flex items-center gap-1.5 whitespace-nowrap"><AppIcon name="clock" class="text-accent" />{{ course.total_minutes }} {{ t('دقيقة', 'min') }}</span>
                <span v-if="course.instructor_name" class="inline-flex items-center gap-1.5 min-w-0"><AppIcon name="account" class="shrink-0 text-accent" /><span class="truncate">{{ course.instructor_name }}</span></span>
            </div>

            <div v-if="course.open" class="space-y-2">
                <div class="flex items-center justify-between gap-3 text-xs sm:text-sm">
                    <span class="text-ink-secondary">{{ t(`أنجزت ${course.completed_lessons} من ${course.total_lessons}`, `${course.completed_lessons} of ${course.total_lessons} done`) }}</span>
                    <span class="font-bold text-ink tabular-nums">{{ course.progress_percent }}%</span>
                </div>
                <div class="h-2 rounded-full bg-surface-subtle border border-border-subtle overflow-hidden" aria-hidden="true">
                    <div :class="['chart-reach h-full', done ? 'bg-success' : 'bg-logo']" :style="{ width: `${course.progress_percent}%` }" />
                </div>
            </div>

            <div class="flex gap-2">
                <template v-if="course.open">
                    <Link :href="href" class="w-full sm:w-auto sm:min-w-44">
                        <AppButton v-if="done" action="view" class="w-full min-h-[44px]">{{ t('مراجعة الدروس', 'Review the lessons') }}</AppButton>
                        <AppButton v-else action="start" class="w-full min-h-[44px]">{{ course.completed_lessons ? t('متابعة الدورة', 'Continue') : you('ابدأ الدورة', 'ابدئي الدورة', 'Start') }}</AppButton>
                    </Link>
                </template>
                <template v-else>
                    <Link href="/subscriptions" class="flex-1"><AppButton action="subscribe" class="w-full min-h-[44px] !px-3">{{ you('اشترك', 'اشتركي', 'Subscribe') }}</AppButton></Link>
                    <Link v-if="href" :href="href" class="flex-1"><AppButton action="start" class="w-full min-h-[44px] !px-3 whitespace-nowrap">{{ you('جرّب مجانًا', 'جرّبي مجانًا', 'Try free') }}</AppButton></Link>
                </template>
            </div>
        </div>
    </article>
</template>
