<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AddOption from '../../Components/UI/AddOption.vue';
import ActionBar from '../../Components/UI/ActionBar.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';

const props = defineProps({
    stages: Array,
});

const { locale } = useLocale();
const isAr = () => locale.value === 'ar';

const stageForm = useForm({
    name_ar: '',
    name_en: '',
    has_tracks: false,
    sort_order: 0,
});

const gradeForm = useForm({
    educational_stage_id: '',
    name_ar: '',
    name_en: '',
    sort_order: 0,
});

const submitStage = () => {
    stageForm.post('/edu/stages', {
        preserveScroll: true,
        onSuccess: () => stageForm.reset(),
    });
};

const submitGrade = () => {
    gradeForm.post('/edu/grades', {
        preserveScroll: true,
        onSuccess: () => gradeForm.reset('name_ar', 'name_en', 'sort_order'),
    });
};

const deleteStage = (id) => {
    if (confirm(isAr() ? 'هل تريد حذف هذه المرحلة وكافة صفوفها؟' : 'Delete this stage and all its grades?')) {
        router.delete(`/edu/stages/${id}`, { preserveScroll: true });
    }
};

const deleteGrade = (id) => {
    if (confirm(isAr() ? 'هل تريد حذف هذا الصف؟' : 'Delete this grade?')) {
        router.delete(`/edu/grades/${id}`, { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'المراحل والصفوف الدراسية' : 'Stages & Grades'" />

    <AppLayout
        :title="locale === 'ar' ? 'المراحل والصفوف الدراسية' : 'Stages & Grades'"
        :intro="locale === 'ar' ? 'المراحل وصفوفها.' : 'Stages and their grades.'"
        :back="{ href: '/edu/setup', label: locale === 'ar' ? 'الصفوف وأنواع الملفات' : 'Grades & file types' }"
    >
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <!-- Add Stage -->
            <AppCard :title="locale === 'ar' ? 'إضافة مرحلة تعليمية' : 'Add Educational Stage'">
                <form @submit.prevent="submitStage" class="space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <AppInput
                            v-model="stageForm.name_ar"
                            :label="locale === 'ar' ? 'اسم المرحلة (عربي)' : 'Stage Name (AR)'"
                            :placeholder="locale === 'ar' ? 'مثال: الابتدائية' : 'e.g. Primary'"
                            :error="stageForm.errors.name_ar"
                            required
                        />
                        <AppInput
                            v-model="stageForm.name_en"
                            :label="locale === 'ar' ? 'اسم المرحلة (إنجليزي)' : 'Stage Name (EN)'"
                            placeholder="Primary"
                            :error="stageForm.errors.name_en"
                        />
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-end">
                        <AppInput
                            v-model="stageForm.sort_order"
                            type="number"
                            :placeholder="locale === 'ar' ? 'مثال: 1' : 'e.g. 1'"
                            :label="locale === 'ar' ? 'الترتيب' : 'Sort Order'"
                        />
                        <label class="flex items-center gap-2 text-sm text-ink pb-2 cursor-pointer">
                            <input type="checkbox" v-model="stageForm.has_tracks" class="rounded-[5px] border-border" />
                            <span>{{ locale === 'ar' ? 'تحتوي على مسارات (مثل الثانوية)' : 'Has academic tracks' }}</span>
                        </label>
                    </div>
                    <AppButton type="submit" variant="primary" :loading="stageForm.processing">
                        {{ locale === 'ar' ? 'إضافة المرحلة' : 'Add Stage' }}
                    </AppButton>
                </form>
            </AppCard>

            <!-- Add Grade -->
            <AppCard :title="locale === 'ar' ? 'إضافة صف دراسي' : 'Add Grade'">
                <form @submit.prevent="submitGrade" class="space-y-3">
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-ink">
                            {{ locale === 'ar' ? 'المرحلة التعليمية' : 'Educational Stage' }}
                        </label>
                        <select
                            v-model="gradeForm.educational_stage_id"
                            required
                            class="w-full rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/15"
                        >
                            <AddOption kind="stage" @added="gradeForm.educational_stage_id = $event" />
                            <option value="">{{ locale === 'ar' ? 'اختر المرحلة...' : 'Select stage...' }}</option>
                            <option v-for="stage in stages" :key="stage.id" :value="stage.id">
                                {{ locale === 'ar' ? stage.name_ar : (stage.name_en || stage.name_ar) }}
                            </option>
                        </select>
                        <p v-if="gradeForm.errors.educational_stage_id" class="text-xs text-danger">
                            {{ gradeForm.errors.educational_stage_id }}
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <AppInput
                            v-model="gradeForm.name_ar"
                            :label="locale === 'ar' ? 'اسم الصف (عربي)' : 'Grade Name (AR)'"
                            :placeholder="locale === 'ar' ? 'مثال: السادس' : 'e.g. Grade 6'"
                            :error="gradeForm.errors.name_ar"
                            required
                        />
                        <AppInput
                            v-model="gradeForm.name_en"
                            :label="locale === 'ar' ? 'اسم الصف (إنجليزي)' : 'Grade Name (EN)'"
                            placeholder="Grade 6"
                            :error="gradeForm.errors.name_en"
                        />
                    </div>
                    <AppInput
                        v-model="gradeForm.sort_order"
                        type="number"
                        :placeholder="locale === 'ar' ? 'مثال: 1' : 'e.g. 1'"
                        :label="locale === 'ar' ? 'الترتيب' : 'Sort Order'"
                    />
                    <AppButton type="submit" variant="accent" :loading="gradeForm.processing">
                        {{ locale === 'ar' ? 'إضافة الصف' : 'Add Grade' }}
                    </AppButton>
                </form>
            </AppCard>
        </div>

        <!-- Stages & Grades List -->
        <div class="space-y-4">
            <AppCard
                v-for="stage in stages"
                :key="stage.id"
                :title="locale === 'ar' ? stage.name_ar : (stage.name_en || stage.name_ar)"
            >
                <template #header>
                    <div class="flex items-center gap-2">
                        <AppBadge v-if="stage.has_tracks" variant="accent">
                            {{ locale === 'ar' ? 'يدعم المسارات' : 'Has Tracks' }}
                        </AppBadge>
                        <AppBadge variant="primary">
                            {{ stage.grades?.length || 0 }} {{ locale === 'ar' ? 'صفوف' : 'grades' }}
                        </AppBadge>
                        <ActionBar><AppButton size="sm" variant="danger" @click="deleteStage(stage.id)">
                            {{ locale === 'ar' ? 'حذف' : 'Delete' }}
                        </AppButton></ActionBar>
                    </div>
                </template>

                <div v-if="stage.grades?.length" class="flex flex-wrap gap-2">
                    <div
                        v-for="grade in stage.grades"
                        :key="grade.id"
                        class="inline-flex items-center gap-2 px-3 py-1.5 rounded-[5px] border border-border bg-surface-subtle text-sm text-ink"
                    >
                        <span>{{ locale === 'ar' ? grade.name_ar : (grade.name_en || grade.name_ar) }}</span>
                        <button
                            type="button"
                            @click="deleteGrade(grade.id)"
                            class="text-base leading-none text-danger hover:underline cursor-pointer max-sm:w-9 max-sm:h-9 max-sm:-my-1 max-sm:-me-2.5"
                            :title="locale === 'ar' ? 'حذف' : 'Delete'"
                            :aria-label="locale === 'ar' ? `حذف ${grade.name_ar}` : `Delete ${grade.name_en || grade.name_ar}`"
                        >
                            ×
                        </button>
                    </div>
                </div>
                <p v-else class="text-sm text-ink-muted">
                    {{ locale === 'ar' ? 'لا توجد صفوف مضافة لهذه المرحلة بعد.' : 'No grades added to this stage yet.' }}
                </p>
            </AppCard>
        </div>
    </AppLayout>
</template>
