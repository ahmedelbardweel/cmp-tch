<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import { Lock } from 'lucide-vue-next';
import BrandedVideoPlayer from '../../Components/UI/BrandedVideoPlayer.vue';

const props = defineProps({
    course: Object,
    lessons: Array,
    isOpen: { type: Boolean, default: true },
    currentLesson: Object,
    videoSrc: { type: String, default: null },
    completedLessonIds: Array,
    progress: Object,
});

const { locale } = useLocale();
const nameOf = (obj, arKey = 'title_ar', enKey = 'title_en') =>
    obj ? (locale.value === 'ar' ? obj[arKey] : (obj[enKey] || obj[arKey])) : '';

const isCompleted = (lessonId) => (props.completedLessonIds || []).includes(Number(lessonId));

const goToLesson = (lessonId) => {
    router.get(`/courses/${props.course.id}`, { lesson: lessonId }, { preserveScroll: false });
};

const toggleLessonComplete = (lessonId) => {
    router.post(`/courses/lessons/${lessonId}/toggle-complete`, {}, { preserveScroll: true });
};

// Convert YouTube / Vimeo URLs into clean embed URLs
const embedUrl = computed(() => {
    const url = props.currentLesson?.video_url || '';
    if (!url) return null;

    const ytMatch = url.match(/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/)([A-Za-z0-9_-]{6,})/);
    if (ytMatch) {
        return `https://www.youtube.com/embed/${ytMatch[1]}?rel=0`;
    }

    const vimeoMatch = url.match(/vimeo\.com\/(\d+)/);
    if (vimeoMatch) {
        return `https://player.vimeo.com/video/${vimeoMatch[1]}`;
    }

    return null;
});

// The signed address changes on every server response; keep the first one so the video never restarts mid-lesson
const signedVideoSrc = ref(props.videoSrc);
watch(
    () => props.currentLesson?.id,
    () => {
        signedVideoSrc.value = props.videoSrc;
    },
);

const streamUrl = computed(() =>
    props.currentLesson?.video_path ? `/courses/lessons/${props.currentLesson.id}/stream` : null,
);

const directVideoSrc = computed(() => {
    if (streamUrl.value) return signedVideoSrc.value || streamUrl.value;
    if (props.currentLesson?.video_url && !embedUrl.value) return props.currentLesson.video_url;
    return null;
});
</script>

<template>
    <Head :title="nameOf(course)" />

    <AppLayout
        :title="nameOf(course)"
        :intro="locale === 'ar' ? 'شاهد الدرس، ثم ضع علامة بجانبه عند الانتهاء لتعرف أين وصلت.' : 'Watch a lesson, then tick it when you finish to keep your place.'"
        :back="{ href: '/courses', label: locale === 'ar' ? 'الرخصة المهنية' : 'Professional Licence' }"
    >
        <div v-if="!isOpen && !$page.props.freeAccount" class="rounded-[5px] border border-accent/30 bg-accent-soft px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <p class="text-sm text-ink">{{ locale === 'ar' ? 'أنت تشاهد الدروس المجانية. اشترك لفتح بقية الدورة.' : 'You are watching the free lessons. Subscribe to open the rest.' }}</p>
            <Link href="/subscriptions" class="shrink-0"><AppButton variant="accent" size="sm">{{ locale === 'ar' ? 'الاشتراك الآن' : 'Subscribe' }}</AppButton></Link>
        </div>

        <div v-if="currentLesson" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <!-- Main Video Player & Controls -->
            <div data-tour="lesson" class="lg:col-span-8 space-y-4">
                <AppCard :padding="false">
                    <!-- Video Area -->
                    <div v-if="directVideoSrc || embedUrl" class="w-full bg-[#141919] rounded-t-[5px] overflow-hidden">
                        <BrandedVideoPlayer
                            v-if="directVideoSrc"
                            :key="directVideoSrc"
                            :src="directVideoSrc"
                            :fallback-src="streamUrl"
                            :title="nameOf(currentLesson)"
                        />
                        <div v-else-if="embedUrl" class="aspect-video w-full">
                            <iframe
                                :key="embedUrl"
                                :src="embedUrl"
                                class="w-full h-full"
                                frameborder="0"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                allowfullscreen
                            />
                        </div>
                    </div>

                    <!-- Clean Lesson Info (Zero Clutter) -->
                    <div class="p-4 sm:p-5 space-y-3">
                        <h2 class="text-base sm:text-lg font-bold text-ink">{{ nameOf(currentLesson) }}</h2>

                        <p v-if="currentLesson.description" class="text-sm text-ink-secondary leading-relaxed whitespace-pre-line">
                            {{ currentLesson.description }}
                        </p>

                        <!-- Optional Handout Attachment -->
                        <div v-if="currentLesson.attachment_path" class="pt-3 border-t border-border-subtle flex flex-wrap items-center justify-between gap-3">
                            <span class="text-xs text-ink-secondary truncate">
                                <strong class="text-ink">{{ currentLesson.attachment_name }}</strong>
                            </span>
                            <a :href="`/courses/lessons/${currentLesson.id}/attachment`" class="shrink-0">
                                <AppButton size="sm" variant="primary">
                                    {{ locale === 'ar' ? 'تحميل المرفق' : 'Download File' }}
                                </AppButton>
                            </a>
                        </div>
                    </div>
                </AppCard>
            </div>

            <!-- Lessons Playlist & Progress Sidebar -->
            <div class="lg:col-span-4 space-y-4">
                <AppCard data-tour="progress" :title="locale === 'ar' ? 'تقدمك في الدورة' : 'Course Progress'">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-ink-secondary">
                                {{ locale === 'ar'
                                    ? `${progress.completed} من ${progress.total} دروس منجزة`
                                    : `${progress.completed} / ${progress.total} completed` }}
                            </span>
                            <span class="font-bold text-accent">{{ progress.percent }}%</span>
                        </div>
                        <div class="w-full h-2.5 rounded-[5px] bg-surface-subtle overflow-hidden border border-border-subtle">
                            <div
                                class="h-full bg-accent transition-all duration-300"
                                :style="{ width: `${progress.percent}%` }"
                            />
                        </div>
                    </div>
                </AppCard>

                <AppCard data-tour="lessons" :title="locale === 'ar' ? 'دروس الدورة' : 'Course Lessons'" :padding="false">
                    <div class="divide-y divide-border-subtle max-h-[540px] overflow-y-auto">
                        <div
                            v-for="(lesson, idx) in lessons"
                            :key="lesson.id"
                            :class="[
                                'px-3.5 sm:px-4 py-3 min-h-[48px] flex items-center justify-between gap-3 transition',
                                currentLesson.id === lesson.id
                                    ? 'bg-primary-soft text-primary-dark'
                                    : 'hover:bg-surface-subtle text-ink',
                            ]"
                        >
                            <div class="flex items-center gap-3 min-w-0 flex-1">
                                <!-- Interactive Completion Checkbox -->
                                <Lock v-if="lesson.locked" class="w-4 h-4 text-ink-muted shrink-0" :aria-label="locale === 'ar' ? 'للمشتركين' : 'Subscribers only'" />
                                <input
                                    v-else
                                    type="checkbox"
                                    :checked="isCompleted(lesson.id)"
                                    @change="toggleLessonComplete(lesson.id)"
                                    :aria-label="locale === 'ar' ? 'تحديد الدرس كمنجز' : 'Mark lesson completed'"
                                    class="w-5 h-5 sm:w-4 sm:h-4 rounded-[5px] border-border accent-[#C87828] cursor-pointer shrink-0"
                                />

                                <!-- Clickable Lesson Title -->
                                <button
                                    type="button"
                                    @click="goToLesson(lesson.id)"
                                    class="min-w-0 flex-1 text-start flex items-center gap-2 cursor-pointer max-sm:min-h-11 max-sm:-my-2.5"
                                >
                                    <span class="text-xs font-semibold text-ink-muted shrink-0">{{ idx + 1 }}.</span>
                                    <span
                                        :class="[
                                            'text-sm truncate',
                                            currentLesson.id === lesson.id ? 'font-semibold text-primary-dark' : 'font-medium text-ink',
                                            isCompleted(lesson.id) ? 'line-through opacity-75' : '',
                                        ]"
                                    >
                                        {{ nameOf(lesson) }}
                                    </span>
                                </button>
                            </div>

                            <span v-if="lesson.duration_minutes" class="text-xs text-ink-muted shrink-0">
                                {{ lesson.duration_minutes }}{{ locale === 'ar' ? 'د' : 'm' }}
                            </span>
                        </div>
                    </div>
                </AppCard>
            </div>
        </div>

        <AppCard v-else>
            <p class="text-sm text-ink-muted py-8 text-center">
                {{ locale === 'ar' ? 'لم يتم رفع دروس لهذه الدورة بعد.' : 'No lessons uploaded for this course yet.' }}
            </p>
        </AppCard>
    </AppLayout>
</template>
