<script setup>
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import InlineTitle from '../Content/InlineTitle.vue';
import AppButton from '../UI/AppButton.vue';
import LessonForm from './LessonForm.vue';
import ManageLessons from './ManageLessons.vue';
import ManageStandard from './ManageStandard.vue';

// What is inside a course, for the admin: its standards, then the lessons that belong to none.
const props = defineProps({
    course: { type: Object, required: true },
    canUseStandards: Boolean,
});
const { t } = useNames();

const standards = computed(() => props.course.standards || []);
const loose = computed(() => {
    const known = new Set(standards.value.map((s) => s.id));
    return props.course.lessons.filter((l) => !known.has(l.course_standard_id));
});
// standard or lesson
const form = ref('');
const opened = ref(null);
const adding = ref(false);
const addComputer = () => router.post(`/courses-management/${props.course.id}/standards/computer`, {}, {
    preserveScroll: true,
    onStart: () => { adding.value = true; },
    onFinish: () => { adding.value = false; },
});
const small = 'min-h-[40px] sm:min-h-[34px]';
</script>

<template>
    <div data-tour="lessons" class="space-y-3 pt-4 border-t border-border">
        <div class="flex flex-wrap items-center gap-2">
            <AppButton v-if="canUseStandards" size="sm" :class="small" @click="form = form === 'standard' ? '' : 'standard'">{{ t('+ معيار', '+ Standard') }}</AppButton>
            <AppButton v-if="canUseStandards && !standards.length" size="sm" variant="secondary" :class="small" :disabled="adding" @click="addComputer">{{ t('إضافة معايير الحاسب الـ16 جاهزة', 'Add the 16 computer standards') }}</AppButton>
            <AppButton v-if="!standards.length" size="sm" variant="secondary" :class="small" @click="form = form === 'lesson' ? '' : 'lesson'">{{ t('+ درس', '+ Lesson') }}</AppButton>
        </div>

        <InlineTitle
            v-if="form === 'standard'"
            :url="`/courses-management/${course.id}/standards`"
            :label="t('اسم المعيار', 'Standard name')"
            :placeholder="t('مثال: المعيار 1: الرياضيات', 'e.g. Standard 1: Mathematics')"
            keep-open
            @close="form = ''"
        />
        <LessonForm v-if="form === 'lesson'" :course-id="course.id" @close="form = ''" />

        <ManageStandard
            v-for="(standard, i) in standards"
            :key="standard.id"
            :course="course"
            :standard="standard"
            :first="i === 0"
            :last="i === standards.length - 1"
            :open="opened === standard.id"
            @toggle="opened = opened === standard.id ? null : standard.id"
        />

        <div v-if="loose.length" class="space-y-2">
            <p v-if="standards.length" class="text-sm text-ink-secondary leading-relaxed">
                <strong class="text-ink">{{ t('دروس بدون معيار', 'Lessons without a standard') }}</strong>
                — {{ t('اضغط القلم بجانب الدرس لتختار معياره.', 'Press the pencil beside a lesson to choose its standard.') }}
            </p>
            <ManageLessons :lessons="loose" :course-id="course.id" :standards="standards" :all-free="course.is_free" />
        </div>
        <p v-else-if="!standards.length && !form" class="text-sm text-ink-secondary py-1">
            {{ canUseStandards ? t('ابدأ بإضافة المعايير، ثم ارفع دروس كل معيار داخله.', 'Add the standards first, then upload the lessons of each one inside it.') : t('لا توجد دروس في هذه الدورة بعد.', 'No lessons in this course yet.') }}
        </p>
    </div>
</template>
