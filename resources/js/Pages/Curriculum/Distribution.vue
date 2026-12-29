<script setup>
import { computed, ref } from 'vue';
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
    curricula: Array,
});

const { locale } = useLocale();
const selectedCurriculumId = ref(props.curricula?.[0]?.id || '');

const selectedCurriculum = computed(() =>
    props.curricula.find((c) => String(c.id) === String(selectedCurriculumId.value)),
);

const allLessons = computed(() => {
    if (!selectedCurriculum.value?.units) return [];
    const list = [];
    for (const unit of selectedCurriculum.value.units) {
        for (const lesson of unit.lessons || []) {
            list.push({
                id: lesson.id,
                label: `${locale.value === 'ar' ? unit.title_ar : (unit.title_en || unit.title_ar)} — ${locale.value === 'ar' ? lesson.title_ar : (lesson.title_en || lesson.title_ar)}`,
            });
        }
    }
    return list;
});

const form = useForm({
    curriculum_id: '',
    week_number: 1,
    title_ar: '',
    curriculum_lesson_id: '',
    notes: '',
});

const submit = () => {
    form.curriculum_id = selectedCurriculumId.value;
    form.post('/curriculum/distribution', {
        preserveScroll: true,
        onSuccess: () => {
            form.week_number = Number(form.week_number) + 1;
            form.title_ar = '';
            form.curriculum_lesson_id = '';
            form.notes = '';
        },
    });
};

const destroy = (id) => {
    if (confirm(locale.value === 'ar' ? 'حذف هذا الأسبوع من التوزيع؟' : 'Delete this week from distribution?')) {
        router.delete(`/curriculum/distribution/${id}`, { preserveScroll: true });
    }
};

const nameOf = (obj) => (obj ? (locale.value === 'ar' ? obj.name_ar : (obj.name_en || obj.name_ar)) : '');
</script>

<template>
    <Head :title="locale === 'ar' ? 'التوزيع الدراسي على الأسابيع' : 'Weekly Curriculum Distribution'" />

    <AppLayout
        :title="locale === 'ar' ? 'التوزيع الدراسي على الأسابيع' : 'Weekly Curriculum Distribution'"
        :intro="locale === 'ar' ? 'رتّب دروس المادة على أسابيع الفصل.' : 'Place the lessons on the weeks of the semester.'"
        :back="{ href: '/content', label: locale === 'ar' ? 'كل المواد' : 'All subjects' }"
    >
        <!-- Select Curriculum -->
        <AppCard :title="locale === 'ar' ? 'اختر المنهج الدراسي' : 'Select Curriculum'">
            <select
                v-model="selectedCurriculumId"
                class="w-full rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
            >
                <AddOption kind="curriculum" />
                <option value="">{{ locale === 'ar' ? 'اختر المنهج...' : 'Select curriculum...' }}</option>
                <option v-for="c in curricula" :key="c.id" :value="c.id">
                    {{ `${nameOf(c.subject)} — ${nameOf(c.stage)} / ${nameOf(c.grade)} (${nameOf(c.academic_year)} - ${nameOf(c.semester)})` }}
                </option>
            </select>
        </AppCard>

        <template v-if="selectedCurriculum">
            <!-- Add Week -->
            <AppCard :title="locale === 'ar' ? 'إضافة أسبوع للخطة الدراسية' : 'Add Week to Plan'">
                <form @submit.prevent="submit" class="grid grid-cols-1 md:grid-cols-5 gap-3 items-end">
                    <AppInput
                        v-model="form.week_number"
                        type="number"
                        min="1"
                        max="30"
                        :placeholder="locale === 'ar' ? 'مثال: 3' : 'e.g. 3'"
                        :label="locale === 'ar' ? 'رقم الأسبوع' : 'Week #'"
                        required
                    />
                    <AppInput
                        v-model="form.title_ar"
                        :label="locale === 'ar' ? 'عنوان الأسبوع' : 'Week Title'"
                        :placeholder="locale === 'ar' ? 'مثال: الأسبوع الأول' : 'Week 1'"
                        required
                    />
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-ink">
                            {{ locale === 'ar' ? 'الدرس المرتبط (اختياري)' : 'Linked Lesson' }}
                        </label>
                        <select
                            v-model="form.curriculum_lesson_id"
                            class="w-full rounded-[5px] border border-border bg-surface px-3 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                        >
                            <AddOption
                                v-if="selectedCurriculum.units?.length"
                                kind="lesson"
                                :choices="{ field: 'curriculum_unit_id', label: locale === 'ar' ? 'الوحدة' : 'Unit', options: selectedCurriculum.units.map((u) => ({ id: u.id, label: locale === 'ar' ? u.title_ar : (u.title_en || u.title_ar) })) }"
                                @added="form.curriculum_lesson_id = $event"
                            />
                            <option value="">{{ locale === 'ar' ? '— اختياري —' : '— Optional —' }}</option>
                            <option v-for="l in allLessons" :key="l.id" :value="l.id">{{ l.label }}</option>
                        </select>
                    </div>
                    <AppInput
                        v-model="form.notes"
                        :label="locale === 'ar' ? 'ملاحظات' : 'Notes'"
                        :placeholder="locale === 'ar' ? 'اختبار قصير / نشاط...' : 'Notes...'"
                    />
                    <AppButton type="submit" variant="primary" :loading="form.processing">
                        {{ locale === 'ar' ? 'إضافة الأسبوع' : 'Add Week' }}
                    </AppButton>
                </form>
            </AppCard>

            <!-- Distribution Table -->
            <AppCard :title="locale === 'ar' ? 'جدول التوزيع الأسبوعي' : 'Weekly Plan'">
                <div v-if="selectedCurriculum.weekly_distributions?.length" class="overflow-x-auto">
                    <table class="stack-table w-full text-sm text-start">
                        <thead>
                            <tr class="border-b border-border text-ink-muted">
                                <th class="py-2.5 px-3 text-start">{{ locale === 'ar' ? 'الأسبوع' : 'Week' }}</th>
                                <th class="py-2.5 px-3 text-start">{{ locale === 'ar' ? 'العنوان' : 'Title' }}</th>
                                <th class="py-2.5 px-3 text-start">{{ locale === 'ar' ? 'الدرس' : 'Lesson' }}</th>
                                <th class="py-2.5 px-3 text-start">{{ locale === 'ar' ? 'ملاحظات' : 'Notes' }}</th>
                                <th class="py-2.5 px-3 text-end">{{ locale === 'ar' ? 'إجراء' : 'Action' }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle">
                            <tr v-for="d in selectedCurriculum.weekly_distributions" :key="d.id">
                                <td class="py-2.5 px-3">
                                    <AppBadge variant="primary">{{ locale === 'ar' ? `أسبوع ${d.week_number}` : `Week ${d.week_number}` }}</AppBadge>
                                </td>
                                <td class="py-2.5 px-3 font-medium text-ink max-sm:flex-1">{{ d.title_ar }}</td>
                                <td :class="['py-2.5 px-3 text-ink-secondary max-sm:order-last max-sm:w-full', !d.lesson || d.lesson.title_ar === d.title_ar ? 'max-sm:hidden' : '']">
                                    {{ d.lesson ? (locale === 'ar' ? d.lesson.title_ar : (d.lesson.title_en || d.lesson.title_ar)) : '—' }}
                                </td>
                                <td :class="['py-2.5 px-3 text-ink-muted max-sm:order-last max-sm:w-full', d.notes ? '' : 'max-sm:hidden']">{{ d.notes || '—' }}</td>
                                <td class="py-2.5 px-3 text-end">
                                    <ActionBar>
                                        <AppButton size="sm" variant="danger" @click="destroy(d.id)">
                                            {{ locale === 'ar' ? 'حذف' : 'Delete' }}
                                        </AppButton>
                                    </ActionBar>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p v-else class="text-sm text-ink-muted">
                    {{ locale === 'ar' ? 'لا يوجد توزيع أسبوعي لهذا المنهج بعد.' : 'No weekly distribution yet for this curriculum.' }}
                </p>
            </AppCard>
        </template>
    </AppLayout>
</template>
