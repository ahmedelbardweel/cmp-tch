<script setup>
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { ChevronDown, ClipboardCheck, FileText, X } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import { clock, lessonSeconds, sumSeconds } from '../../utils/duration';
import InlineTitle from '../Content/InlineTitle.vue';
import ActionBar from '../UI/ActionBar.vue';
import AppBadge from '../UI/AppBadge.vue';
import AppButton from '../UI/AppButton.vue';
import ItemForm from './ItemForm.vue';
import LessonForm from './LessonForm.vue';
import ManageLessons from './ManageLessons.vue';
import { askConfirm } from '../../utils/confirm';

// One standard of a course, for the admin: closed it is one line, open it holds everything in it.
const props = defineProps({
    course: { type: Object, required: true },
    standard: { type: Object, required: true },
    first: Boolean,
    last: Boolean,
    open: Boolean,
});
defineEmits(['toggle']);
const { t, titleOf } = useNames();

// lesson, test, file, or name
const form = ref('');
const lessons = computed(() => props.course.lessons.filter((l) => l.course_standard_id === props.standard.id));
const items = (kind) => props.standard.items.filter((i) => i.kind === kind);
const summary = computed(() => {
    const seconds = sumSeconds(lessons.value, lessonSeconds);
    return [
        t(`الدروس: ${lessons.value.length}`, `Lessons: ${lessons.value.length}`),
        seconds ? t(`المدة: ${clock(seconds)}`, `Length: ${clock(seconds)}`) : '',
        items('test').length ? t(`الاختبارات: ${items('test').length}`, `Tests: ${items('test').length}`) : '',
        items('file').length ? t(`الملفات: ${items('file').length}`, `Files: ${items('file').length}`) : '',
    ].filter(Boolean);
});

const url = `/courses-management/standards/${props.standard.id}`;
const keep = { preserveScroll: true };
const move = (direction) => router.patch(`${url}/move`, { direction }, keep);
const toggleFree = () => router.patch(`${url}/free`, {}, keep);
const remove = async () => {
    if (await askConfirm(t(`حذف «${titleOf(props.standard)}»؟ ستُحذف اختباراته وملفاته، وتبقى دروسه في الدورة بدون معيار.`, `Delete "${titleOf(props.standard)}"? Its tests and files are deleted. Its lessons stay in the course.`))) {
        router.delete(url, keep);
    }
};
const removeItem = async (item) => {
    if (await askConfirm(t(`حذف «${item.title}»؟`, `Delete "${item.title}"?`))) {
        router.delete(`/courses-management/items/${item.id}`, keep);
    }
};
const small = 'min-h-[40px] sm:min-h-[34px]';
</script>

<template>
    <section class="scroll-mt-20 rounded-[5px] border border-border bg-surface-subtle">
        <h3>
            <button type="button" class="w-full min-h-[56px] px-3 sm:px-4 py-2.5 flex items-center gap-3 text-start rounded-[5px] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/20 cursor-pointer" :aria-expanded="open" @click="$emit('toggle')">
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-bold text-ink leading-relaxed">{{ titleOf(standard) }}</span>
                    <span class="flex flex-wrap gap-x-3 text-xs font-normal text-ink-secondary tabular-nums"><span v-for="line in summary" :key="line">{{ line }}</span></span>
                </span>
                <AppBadge v-if="standard.is_free && !course.is_free" variant="success" class="shrink-0">{{ t('مجاني', 'Free') }}</AppBadge>
                <ChevronDown class="w-5 h-5 shrink-0 text-ink-muted transition-transform" :class="open ? 'rotate-180' : ''" aria-hidden="true" />
            </button>
        </h3>

        <div v-if="open" class="px-3 sm:px-4 pb-4 space-y-3">
            <div class="flex flex-wrap items-center gap-2">
                <AppButton action="add" size="sm" :class="small" @click="form = form === 'lesson' ? '' : 'lesson'">{{ t('درس', 'Lesson') }}</AppButton>
                <AppButton action="add" size="sm" variant="secondary" :class="small" @click="form = form === 'test' ? '' : 'test'">{{ t('اختبار', 'Test') }}</AppButton>
                <AppButton action="add" size="sm" variant="secondary" :class="small" @click="form = form === 'file' ? '' : 'file'">{{ t('ملف', 'File') }}</AppButton>
            </div>

            <LessonForm v-if="form === 'lesson'" :course-id="course.id" :standards="course.standards" :standard-id="standard.id" @close="form = ''" />
            <ItemForm v-else-if="form === 'test' || form === 'file'" :key="form" :standard-id="standard.id" :kind="form" @close="form = ''" />

            <ManageLessons v-if="lessons.length" :lessons="lessons" :course-id="course.id" :standards="course.standards" :all-free="course.is_free || standard.is_free" />
            <p v-else-if="form !== 'lesson'" class="text-sm text-ink-secondary py-1">{{ t('لا توجد دروس في هذا المعيار بعد.', 'No lessons in this standard yet.') }}</p>

            <template v-for="kind in ['test', 'file']" :key="kind">
                <div v-if="items(kind).length">
                    <p class="text-xs font-semibold text-ink-secondary mb-1.5">{{ kind === 'test' ? t('الاختبارات', 'Tests') : t('الملفات', 'Files') }}</p>
                    <ul class="flex flex-wrap gap-2">
                        <li v-for="item in items(kind)" :key="item.id" class="max-w-full inline-flex items-center rounded-[5px] border border-border bg-surface">
                            <a :href="`/courses/items/${item.id}`" target="_blank" rel="noopener" class="min-h-[40px] ps-3 pe-1 inline-flex items-center gap-2 min-w-0 text-sm text-ink hover:text-primary-dark">
                                <component :is="kind === 'test' ? ClipboardCheck : FileText" class="w-4 h-4 shrink-0 text-accent" aria-hidden="true" />
                                <span class="break-words min-w-0">{{ item.title }}</span>
                            </a>
                            <button type="button" class="w-10 h-10 shrink-0 inline-flex items-center justify-center text-ink-muted hover:text-danger cursor-pointer" :aria-label="t(`حذف ${item.title}`, `Delete ${item.title}`)" @click="removeItem(item)"><X class="w-4 h-4" /></button>
                        </li>
                    </ul>
                </div>
            </template>

            <InlineTitle v-if="form === 'name'" :url="url" method="patch" :value="standard.title_ar" :extra="{ title_en: standard.title_en }" :label="t('اسم المعيار', 'Standard name')" @close="form = ''" />
            <div v-else class="pt-3 border-t border-border">
                <ActionBar>
                <AppButton action="edit" size="sm" @click="form = 'name'">{{ t('تعديل الاسم', 'Rename') }}</AppButton>
                <AppButton action="free" v-if="!course.is_free" size="sm" @click="toggleFree">{{ standard.is_free ? t('اجعله للمشتركين', 'Subscribers only') : t('اجعله مجانيًا', 'Make free') }}</AppButton>
                <AppButton action="up" size="sm" variant="secondary" :disabled="first" @click="move('up')">{{ t('نقل لأعلى', 'Move up') }}</AppButton>
                <AppButton action="down" size="sm" variant="secondary" :disabled="last" @click="move('down')">{{ t('نقل لأسفل', 'Move down') }}</AppButton>
                <AppButton action="delete" size="sm" @click="remove">{{ t('حذف المعيار', 'Delete standard') }}</AppButton>
                </ActionBar>
            </div>
        </div>
    </section>
</template>
