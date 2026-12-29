<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import ActionBar from '../../Components/UI/ActionBar.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';

defineProps({
    subjects: Array,
});

const { locale } = useLocale();

const form = useForm({
    code: '',
    name_ar: '',
    name_en: '',
});

const submit = () => {
    form.post('/edu/subjects', {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};

const destroy = (id) => {
    if (confirm(locale.value === 'ar' ? 'هل تريد حذف هذه المادة؟' : 'Delete this subject?')) {
        router.delete(`/edu/subjects/${id}`, { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'المواد الدراسية' : 'Subjects'" />

    <AppLayout
        :title="locale === 'ar' ? 'المواد الدراسية' : 'Subjects'"
        :intro="locale === 'ar' ? 'أسماء المواد التي تُضاف إلى الصفوف.' : 'Names that are added to grades.'"
        :back="{ href: '/edu/setup', label: locale === 'ar' ? 'الصفوف وأنواع الملفات' : 'Grades & file types' }"
    >
        <AppCard :title="locale === 'ar' ? 'إضافة مادة دراسية' : 'Add Subject'">
            <form @submit.prevent="submit" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                <AppInput
                    v-model="form.code"
                    :label="locale === 'ar' ? 'رمز المادة (اختياري)' : 'Code (Optional)'"
                    placeholder="CS101"
                    :error="form.errors.code"
                />
                <AppInput
                    v-model="form.name_ar"
                    :label="locale === 'ar' ? 'اسم المادة (عربي)' : 'Subject Name (AR)'"
                    :placeholder="locale === 'ar' ? 'مثال: المهارات الرقمية' : 'e.g. Digital Skills'"
                    :error="form.errors.name_ar"
                    required
                />
                <AppInput
                    v-model="form.name_en"
                    :label="locale === 'ar' ? 'اسم المادة (إنجليزي)' : 'Subject Name (EN)'"
                    placeholder="Digital Skills"
                />
                <AppButton type="submit" variant="primary" :loading="form.processing">
                    {{ locale === 'ar' ? 'إضافة المادة' : 'Add Subject' }}
                </AppButton>
            </form>
        </AppCard>

        <AppCard :title="locale === 'ar' ? 'المواد الدراسية المسجلة' : 'Registered Subjects'">
            <div v-if="subjects.length" class="overflow-x-auto">
                <table class="stack-table w-full text-sm text-start">
                    <thead>
                        <tr class="border-b border-border text-ink-muted">
                            <th class="py-2.5 px-3 text-start">{{ locale === 'ar' ? 'الرمز' : 'Code' }}</th>
                            <th class="py-2.5 px-3 text-start">{{ locale === 'ar' ? 'الاسم بالعربية' : 'Arabic Name' }}</th>
                            <th class="py-2.5 px-3 text-start">{{ locale === 'ar' ? 'الاسم بالإنجليزية' : 'English Name' }}</th>
                            <th class="py-2.5 px-3 text-end">{{ locale === 'ar' ? 'إجراء' : 'Action' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        <tr v-for="subject in subjects" :key="subject.id">
                            <td class="py-2.5 px-3">
                                <AppBadge v-if="subject.code" variant="primary">{{ subject.code }}</AppBadge>
                                <span v-else class="text-ink-muted">—</span>
                            </td>
                            <td class="py-2.5 px-3 font-medium text-ink max-sm:flex-1">{{ subject.name_ar }}</td>
                            <td class="py-2.5 px-3 text-ink-secondary max-sm:order-last max-sm:w-full">{{ subject.name_en || '—' }}</td>
                            <td class="py-2.5 px-3 text-end">
                                <ActionBar>
                                    <AppButton size="sm" variant="danger" @click="destroy(subject.id)">
                                        {{ locale === 'ar' ? 'حذف' : 'Delete' }}
                                    </AppButton>
                                </ActionBar>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-else class="text-sm text-ink-muted">
                {{ locale === 'ar' ? 'لا توجد مواد دراسية بعد.' : 'No subjects added yet.' }}
            </p>
        </AppCard>
    </AppLayout>
</template>
