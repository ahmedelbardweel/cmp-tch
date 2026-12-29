<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, Pencil, Trash2 } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import { clock, lessonSeconds } from '../../utils/duration';
import AppButton from '../UI/AppButton.vue';
import LessonForm from './LessonForm.vue';

// The lessons of one standard (or of a course without standards), for the admin.
defineProps({
    lessons: { type: Array, required: true },
    courseId: { type: Number, required: true },
    standards: { type: Array, default: () => [] },
    // Everything here is free already, so single lessons need no button
    allFree: { type: Boolean, default: false },
});
const { t, titleOf } = useNames();
const editing = ref(null);

const keep = { preserveScroll: true };
const move = (lesson, direction) => router.patch(`/courses-management/lessons/${lesson.id}/move`, { direction }, keep);
const toggleFree = (lesson) => router.patch(`/courses-management/lessons/${lesson.id}/free`, {}, keep);
const remove = (lesson) => {
    if (confirm(t(`هل تريد حذف درس «${titleOf(lesson)}»؟`, `Delete the lesson "${titleOf(lesson)}"?`))) {
        router.delete(`/courses-management/lessons/${lesson.id}`, keep);
    }
};
const icon = 'w-10 h-10 sm:w-9 sm:h-9 inline-flex items-center justify-center rounded-[5px] text-ink-secondary hover:bg-surface-subtle hover:text-ink disabled:opacity-30 disabled:pointer-events-none focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/20 cursor-pointer';
</script>

<template>
    <ol class="space-y-2">
        <li v-for="(lesson, i) in lessons" :key="lesson.id">
            <LessonForm v-if="editing === lesson.id" :course-id="courseId" :lesson="lesson" :standards="standards" @close="editing = null" />
            <div v-else class="rounded-[5px] border border-border bg-surface px-3 py-2 flex flex-wrap items-center gap-x-3 gap-y-1">
                <div class="flex items-center gap-3 min-w-0 flex-1 basis-56">
                    <span class="w-7 h-7 rounded-[5px] bg-primary-soft text-primary-dark text-xs font-bold inline-flex items-center justify-center shrink-0">{{ i + 1 }}</span>
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-ink leading-snug break-words">{{ titleOf(lesson) }}</p>
                        <p class="flex flex-wrap gap-x-2 text-xs text-ink-secondary mt-0.5">
                            <span v-if="lessonSeconds(lesson)" dir="ltr" class="tabular-nums">{{ clock(lessonSeconds(lesson)) }}</span>
                            <span>{{ lesson.video_path ? t('فيديو مرفوع', 'Uploaded video') : lesson.video_url ? t('رابط فيديو', 'Video link') : t('بلا فيديو', 'No video') }}</span>
                            <span v-if="lesson.attachment_name" class="break-all">{{ lesson.attachment_name }}</span>
                        </p>
                    </div>
                </div>
                <div class="ms-auto flex items-center">
                    <AppButton v-if="!allFree" size="sm" :variant="lesson.is_free ? 'soft' : 'ghost'" class="min-h-[40px] sm:min-h-[36px]" :aria-pressed="Boolean(lesson.is_free)" @click="toggleFree(lesson)">
                        {{ lesson.is_free ? t('✓ مجاني', '✓ Free') : t('اجعله مجانيًا', 'Make free') }}
                    </AppButton>
                    <button type="button" :class="icon" :disabled="i === 0" :aria-label="t('نقل لأعلى', 'Move up')" :title="t('نقل لأعلى', 'Move up')" @click="move(lesson, 'up')"><ArrowUp class="w-4 h-4" /></button>
                    <button type="button" :class="icon" :disabled="i === lessons.length - 1" :aria-label="t('نقل لأسفل', 'Move down')" :title="t('نقل لأسفل', 'Move down')" @click="move(lesson, 'down')"><ArrowDown class="w-4 h-4" /></button>
                    <button type="button" :class="icon" :aria-label="t('تعديل', 'Edit')" :title="t('تعديل', 'Edit')" @click="editing = lesson.id"><Pencil class="w-4 h-4" /></button>
                    <button type="button" :class="[icon, 'hover:text-danger']" :aria-label="t('حذف', 'Delete')" :title="t('حذف', 'Delete')" @click="remove(lesson)"><Trash2 class="w-4 h-4" /></button>
                </div>
            </div>
        </li>
    </ol>
</template>
