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

defineProps({
    stages: Array,
    tracks: Array,
});

const { locale } = useLocale();

const form = useForm({
    educational_stage_id: '',
    name_ar: '',
    name_en: '',
    sort_order: 0,
});

const submit = () => {
    form.post('/edu/tracks', {
        preserveScroll: true,
        onSuccess: () => form.reset('name_ar', 'name_en', 'sort_order'),
    });
};

const destroy = (id) => {
    if (confirm(locale.value === 'ar' ? 'هل تريد حذف هذا المسار؟' : 'Delete this track?')) {
        router.delete(`/edu/tracks/${id}`, { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'المسارات والتخصصات' : 'Academic Tracks'" />

    <AppLayout
        :title="locale === 'ar' ? 'المسارات والتخصصات' : 'Academic Tracks'"
        :intro="locale === 'ar' ? 'مسارات المرحلة الثانوية.' : 'High school tracks.'"
        :back="{ href: '/edu/setup', label: locale === 'ar' ? 'الصفوف وأنواع الملفات' : 'Grades & file types' }"
    >
        <AppCard :title="locale === 'ar' ? 'إضافة مسار أو تخصص' : 'Add Academic Track'">
            <form @submit.prevent="submit" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-ink">
                        {{ locale === 'ar' ? 'المرحلة المرتبطة' : 'Linked Stage' }}
                    </label>
                    <select
                        v-model="form.educational_stage_id"
                        class="w-full rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                    >
                        <AddOption kind="stage" @added="form.educational_stage_id = $event" />
                        <option value="">{{ locale === 'ar' ? 'عام (بدون تحديد)' : 'General' }}</option>
                        <option v-for="stage in stages" :key="stage.id" :value="stage.id">
                            {{ locale === 'ar' ? stage.name_ar : (stage.name_en || stage.name_ar) }}
                        </option>
                    </select>
                </div>

                <AppInput
                    v-model="form.name_ar"
                    :label="locale === 'ar' ? 'اسم المسار (عربي)' : 'Track Name (AR)'"
                    :placeholder="locale === 'ar' ? 'مثال: المسار العام' : 'e.g. General Track'"
                    :error="form.errors.name_ar"
                    required
                />

                <AppInput
                    v-model="form.name_en"
                    :label="locale === 'ar' ? 'اسم المسار (إنجليزي)' : 'Track Name (EN)'"
                    placeholder="General Track"
                />

                <AppButton type="submit" variant="primary" :loading="form.processing">
                    {{ locale === 'ar' ? 'إضافة المسار' : 'Add Track' }}
                </AppButton>
            </form>
        </AppCard>

        <AppCard :title="locale === 'ar' ? 'المسارات المسجلة' : 'Registered Tracks'">
            <div v-if="tracks.length" class="overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead>
                        <tr class="border-b border-border text-ink-muted">
                            <th class="py-2.5 px-3 text-start">{{ locale === 'ar' ? 'المسار' : 'Track' }}</th>
                            <th class="py-2.5 px-3 text-start">{{ locale === 'ar' ? 'المرحلة' : 'Stage' }}</th>
                            <th class="py-2.5 px-3 text-end">{{ locale === 'ar' ? 'إجراء' : 'Action' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        <tr v-for="track in tracks" :key="track.id">
                            <td class="py-2.5 px-3 font-medium text-ink">
                                {{ locale === 'ar' ? track.name_ar : (track.name_en || track.name_ar) }}
                            </td>
                            <td class="py-2.5 px-3">
                                <AppBadge v-if="track.stage" variant="primary">
                                    {{ locale === 'ar' ? track.stage.name_ar : (track.stage.name_en || track.stage.name_ar) }}
                                </AppBadge>
                                <span v-else class="text-ink-muted">—</span>
                            </td>
                            <td class="py-2.5 px-3 text-end">
                                <ActionBar>
                                    <AppButton size="sm" variant="danger" @click="destroy(track.id)">
                                        {{ locale === 'ar' ? 'حذف' : 'Delete' }}
                                    </AppButton>
                                </ActionBar>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-else class="text-sm text-ink-muted">
                {{ locale === 'ar' ? 'لا توجد مسارات مضافة بعد.' : 'No tracks added yet.' }}
            </p>
        </AppCard>
    </AppLayout>
</template>
