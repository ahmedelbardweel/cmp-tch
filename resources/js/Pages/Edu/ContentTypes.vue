<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import { groupTypes } from '../../utils/fileTypeGroups';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppButton from '../../Components/UI/AppButton.vue';

defineProps({
    contentTypes: Array,
    questionTypes: Array,
    difficultyLevels: Array,
});

const { locale } = useLocale();

const contentForm = useForm({ kind: 'content_type', name_ar: '', name_en: '' });
const questionForm = useForm({ kind: 'question_type', name_ar: '', name_en: '' });
const diffForm = useForm({ kind: 'difficulty_level', name_ar: '', name_en: '' });

const submit = (form) => {
    form.post('/edu/taxonomy', {
        preserveScroll: true,
        onSuccess: () => form.reset('name_ar', 'name_en'),
    });
};

const destroy = (kind, id) => {
    if (confirm(locale.value === 'ar' ? 'تأكيد الحذف؟' : 'Confirm deletion?')) {
        router.delete(`/edu/taxonomy/${kind}/${id}`, { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'أنواع الملفات والأسئلة ومستويات الصعوبة' : 'Content Types & Taxonomies'" />

    <AppLayout
        :title="locale === 'ar' ? 'أنواع الملفات والأسئلة ومستويات الصعوبة' : 'Content Types & Taxonomies'"
        :intro="locale === 'ar' ? 'القوائم التي تظهر عند إضافة ملف.' : 'Lists shown when a file is added.'"
        :back="{ href: '/edu/setup', label: locale === 'ar' ? 'الصفوف وأنواع الملفات' : 'Grades & file types' }"
    >
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <!-- Content Types -->
            <AppCard :title="locale === 'ar' ? 'أنواع الملفات' : 'Content Types'">
                <form @submit.prevent="submit(contentForm)" class="space-y-2.5 mb-4">
                    <AppInput
                        v-model="contentForm.name_ar"
                        :placeholder="locale === 'ar' ? 'مثال: ورقة عمل، تحضير...' : 'Name (AR)'"
                        required
                    />
                    <AppInput
                        v-model="contentForm.name_en"
                        :placeholder="locale === 'ar' ? 'بالإنجليزية، مثال: Worksheet' : 'e.g. Worksheet'"
                    />
                    <AppButton type="submit" variant="primary" size="sm" class="w-full" :loading="contentForm.processing">
                        {{ locale === 'ar' ? 'إضافة نوع ملف' : 'Add Content Type' }}
                    </AppButton>
                </form>

                <div v-for="group in groupTypes(contentTypes, locale)" :key="group.key" class="space-y-1.5 mb-4">
                    <p class="text-xs font-semibold text-ink-secondary">{{ group.name }}</p>
                    <div
                        v-for="item in group.types"
                        :key="item.id"
                        class="flex items-center justify-between px-3 py-2 rounded-[5px] border border-border bg-surface-subtle text-sm"
                    >
                        <span class="text-ink">{{ locale === 'ar' ? item.name_ar : (item.name_en || item.name_ar) }}</span>
                        <button type="button" @click="destroy('content_type', item.id)" class="text-xs text-danger hover:underline cursor-pointer max-sm:min-h-10 max-sm:px-3 max-sm:-my-1.5 max-sm:-me-3">
                            {{ locale === 'ar' ? 'حذف' : 'Delete' }}
                        </button>
                    </div>
                </div>
            </AppCard>

            <!-- Question Types -->
            <AppCard :title="locale === 'ar' ? 'أنواع الأسئلة' : 'Question Types'">
                <form @submit.prevent="submit(questionForm)" class="space-y-2.5 mb-4">
                    <AppInput
                        v-model="questionForm.name_ar"
                        :placeholder="locale === 'ar' ? 'مثال: اختيار متعدد، صواب وخطأ...' : 'Name (AR)'"
                        required
                    />
                    <AppInput
                        v-model="questionForm.name_en"
                        :placeholder="locale === 'ar' ? 'بالإنجليزية، مثال: Multiple choice' : 'e.g. Multiple choice'"
                    />
                    <AppButton type="submit" variant="primary" size="sm" class="w-full" :loading="questionForm.processing">
                        {{ locale === 'ar' ? 'إضافة نوع سؤال' : 'Add Question Type' }}
                    </AppButton>
                </form>

                <div class="space-y-1.5">
                    <div
                        v-for="item in questionTypes"
                        :key="item.id"
                        class="flex items-center justify-between px-3 py-2 rounded-[5px] border border-border bg-surface-subtle text-sm"
                    >
                        <span class="text-ink">{{ locale === 'ar' ? item.name_ar : (item.name_en || item.name_ar) }}</span>
                        <button type="button" @click="destroy('question_type', item.id)" class="text-xs text-danger hover:underline cursor-pointer max-sm:min-h-10 max-sm:px-3 max-sm:-my-1.5 max-sm:-me-3">
                            {{ locale === 'ar' ? 'حذف' : 'Delete' }}
                        </button>
                    </div>
                </div>
            </AppCard>

            <!-- Difficulty Levels -->
            <AppCard :title="locale === 'ar' ? 'مستويات الصعوبة' : 'Difficulty Levels'">
                <form @submit.prevent="submit(diffForm)" class="space-y-2.5 mb-4">
                    <AppInput
                        v-model="diffForm.name_ar"
                        :placeholder="locale === 'ar' ? 'مثال: سهل، متوسط، صعب...' : 'Name (AR)'"
                        required
                    />
                    <AppInput
                        v-model="diffForm.name_en"
                        :placeholder="locale === 'ar' ? 'بالإنجليزية، مثال: Easy' : 'e.g. Easy'"
                    />
                    <AppButton type="submit" variant="primary" size="sm" class="w-full" :loading="diffForm.processing">
                        {{ locale === 'ar' ? 'إضافة مستوى صعوبة' : 'Add Difficulty Level' }}
                    </AppButton>
                </form>

                <div class="space-y-1.5">
                    <div
                        v-for="item in difficultyLevels"
                        :key="item.id"
                        class="flex items-center justify-between px-3 py-2 rounded-[5px] border border-border bg-surface-subtle text-sm"
                    >
                        <span class="text-ink">{{ locale === 'ar' ? item.name_ar : (item.name_en || item.name_ar) }}</span>
                        <button type="button" @click="destroy('difficulty_level', item.id)" class="text-xs text-danger hover:underline cursor-pointer max-sm:min-h-10 max-sm:px-3 max-sm:-my-1.5 max-sm:-me-3">
                            {{ locale === 'ar' ? 'حذف' : 'Delete' }}
                        </button>
                    </div>
                </div>
            </AppCard>
        </div>
    </AppLayout>
</template>
