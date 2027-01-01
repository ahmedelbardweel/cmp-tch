<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import FileFacts from '../../Components/Content/FileFacts.vue';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import CourseStandard from '../../Components/Courses/CourseStandard.vue';
import { clock, sumSeconds } from '../../utils/duration';
import BrandedVideoPlayer from '../../Components/UI/BrandedVideoPlayer.vue';

const props = defineProps({
    course: Object,
    lessons: Array,
    standards: { type: Array, default: () => [] },
    isOpen: { type: Boolean, default: true },
    currentLesson: Object,
    videoSrc: { type: String, default: null },
    completedLessonIds: Array,
    progress: Object,
});

const { locale, you } = useNames();
const nameOf = (obj, arKey = 'title_ar', enKey = 'title_en') =>
    obj ? (locale.value === 'ar' ? obj[arKey] : (obj[enKey] || obj[arKey])) : '';

const completed = computed(() => new Set(props.completedLessonIds || []));
const secondsLeft = computed(() => sumSeconds(props.lessons.filter((l) => !completed.value.has(l.id)), (l) => l.seconds));

// Standards that have something in them, then the lessons that belong to none
const sections = computed(() => {
    const list = props.standards
        .map((s) => ({ ...s, key: s.id, title: nameOf(s), lessons: props.lessons.filter((l) => l.standard_id === s.id) }))
        .filter((s) => s.lessons.length || s.items.length);
    const loose = props.lessons.filter((l) => !l.standard_id);
    if (loose.length) {
        list.push({ key: 'loose', title: list.length ? (locale.value === 'ar' ? 'دروس أخرى' : 'Other lessons') : '', lessons: loose, items: [] });
    }
    return list;
});
// Only one is open, so the list stays short. It starts at the lesson being watched.
const sectionOf = (lessonId) => sections.value.find((s) => s.lessons.some((l) => l.id === lessonId))?.key ?? sections.value[0]?.key;
const openSection = ref(sectionOf(props.currentLesson?.id));
watch(() => props.currentLesson?.id, (id) => { openSection.value = sectionOf(id); });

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
        :back="{ href: '/courses', label: locale === 'ar' ? 'الرخصة المهنية' : 'Professional Licence' }"
    >
        <div v-if="!isOpen && !$page.props.freeAccount" class="rounded-ctl border border-accent/30 bg-accent-soft px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <p class="text-sm text-ink">{{ you('الدروس المجانية مفتوحة، والاشتراك يفتح البقية.', 'الدروس المجانية مفتوحة، والاشتراك يفتح البقية.', 'You are watching the free lessons. Subscribe to open the rest.') }}</p>
            <Link href="/subscriptions" class="shrink-0"><AppButton action="subscribe" size="sm">{{ locale === 'ar' ? 'الاشتراك الآن' : 'Subscribe' }}</AppButton></Link>
        </div>

        <div v-if="sections.length" class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
            <!-- Main Video Player & Controls -->
            <div v-if="currentLesson" data-tour="lesson" class="lg:col-span-8 lg:sticky lg:top-20 space-y-4">
                <!-- On a phone the video reaches both edges of the screen -->
                <AppCard :padding="false" class="max-sm:-mx-3 max-sm:rounded-none max-sm:border-x-0">
                    <!-- Video Area -->
                    <div v-if="directVideoSrc || embedUrl" class="w-full bg-[#141919] sm:rounded-t-card overflow-hidden">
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
                            <span class="min-w-0 space-y-1.5">
                                <strong class="block text-xs text-ink truncate">{{ currentLesson.attachment_name }}</strong>
                                <FileFacts :size="currentLesson.attachment_size" :downloads="currentLesson.downloads" />
                            </span>
                            <a :href="`/courses/lessons/${currentLesson.id}/attachment`" class="shrink-0">
                                <AppButton action="download" size="sm">
                                    {{ locale === 'ar' ? 'تحميل المرفق' : 'Download File' }}
                                </AppButton>
                            </a>
                        </div>
                    </div>
                </AppCard>
            </div>

            <!-- Lessons Playlist & Progress Sidebar -->
            <div class="space-y-4" :class="currentLesson ? 'lg:col-span-4' : 'lg:col-span-12'">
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
                        <div class="w-full h-2.5 rounded-full bg-surface-subtle overflow-hidden border border-border-subtle">
                            <div
                                class="h-full bg-logo transition-all duration-300"
                                :style="{ width: `${progress.percent}%` }"
                            />
                        </div>
                        <p v-if="secondsLeft && progress.completed" class="text-xs text-ink-secondary">
                            {{ locale === 'ar' ? 'باقي من الدورة' : 'Left in the course' }} <span dir="ltr" class="tabular-nums">{{ clock(secondsLeft) }}</span>
                        </p>
                    </div>
                </AppCard>

                <div data-tour="lessons" class="space-y-3">
                    <CourseStandard
                        v-for="section in sections"
                        :key="section.key"
                        :title="section.title"
                        :lessons="section.lessons"
                        :items="section.items"
                        :items-locked="section.locked"
                        :completed="completed"
                        :current-id="currentLesson?.id"
                        :open="openSection === section.key"
                        @toggle="openSection = openSection === section.key ? null : section.key"
                        @lesson="goToLesson"
                        @tick="toggleLessonComplete"
                    />
                </div>
            </div>
        </div>

        <AppCard v-else>
            <p class="text-sm text-ink-muted py-8 text-center">
                {{ locale === 'ar' ? 'لم يتم رفع دروس لهذه الدورة بعد.' : 'No lessons uploaded for this course yet.' }}
            </p>
        </AppCard>
    </AppLayout>
</template>
