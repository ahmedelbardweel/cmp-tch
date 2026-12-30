<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppSelect from '../../Components/UI/AppSelect.vue';
import ActionBar from '../../Components/UI/ActionBar.vue';
import FormCard from '../../Components/Form/FormCard.vue';
import FormSection from '../../Components/Form/FormSection.vue';
import FormCheck from '../../Components/Form/FormCheck.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';

defineProps({
    years: Array,
});

const { locale, t } = useNames();

const yearForm = useForm({
    name_ar: '',
    name_en: '',
    is_current: false,
});

const semesterForm = useForm({
    academic_year_id: '',
    name_ar: '',
    name_en: '',
    sort_order: 1,
});

const adding = ref(''); // '' | 'year' | 'semester'
const cloneSourceId = ref(null);
const cloneForm = useForm({
    name_ar: '',
    name_en: '',
});

const submitYear = () => {
    yearForm.post('/curriculum/years', {
        preserveScroll: true,
        onSuccess: () => { yearForm.reset(); adding.value = ''; },
    });
};

const submitSemester = () => {
    semesterForm.post('/curriculum/semesters', {
        preserveScroll: true,
        onSuccess: () => { semesterForm.reset('name_ar', 'name_en'); adding.value = ''; },
    });
};

const setCurrent = (id) => {
    router.patch(`/curriculum/years/${id}/current`, {}, { preserveScroll: true });
};

const setCurrentSemester = (id) => {
    router.patch(`/curriculum/semesters/${id}/current`, {}, { preserveScroll: true });
};

const openClone = (year) => {
    cloneSourceId.value = year.id;
    cloneForm.name_ar = '';
    cloneForm.name_en = '';
};

const submitClone = () => {
    if (!cloneSourceId.value) return;
    cloneForm.post(`/curriculum/years/${cloneSourceId.value}/clone`, {
        preserveScroll: true,
        onSuccess: () => {
            cloneSourceId.value = null;
            cloneForm.reset();
        },
    });
};

const deleteSemester = (id) => {
    if (confirm(locale.value === 'ar' ? 'هل تريد حذف هذا الفصل الدراسي؟' : 'Delete this semester?')) {
        router.delete(`/curriculum/semesters/${id}`, { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'الأعوام والفصول' : 'Years & Semesters'" />

    <AppLayout
        :title="locale === 'ar' ? 'الأعوام والفصول' : 'Years & Semesters'"
        :intro="locale === 'ar' ? 'العام والفصل الحاليان هما ما يفتح للمعلم أولًا.' : 'Teachers see the current year and semester first.'"
    >
        <template #actions>
            <AppButton data-tour="add" :aria-expanded="adding === 'year'" @click="adding = adding === 'year' ? '' : 'year'">{{ locale === 'ar' ? '+ إضافة عام' : '+ Add year' }}</AppButton>
            <AppButton v-if="years.length" variant="secondary" :aria-expanded="adding === 'semester'" @click="adding = adding === 'semester' ? '' : 'semester'">{{ locale === 'ar' ? '+ إضافة فصل' : '+ Add semester' }}</AppButton>
        </template>

        <div data-tour="form" v-if="adding">
            <FormCard v-if="adding === 'year'" :title="t('عام دراسي جديد', 'New academic year')" :submit="t('حفظ العام', 'Save year')" :busy="yearForm.processing" @submit="submitYear" @cancel="adding = ''">
                <FormSection>
                    <AppInput v-model="yearForm.name_ar" :label="t('اسم العام', 'Year')" :placeholder="t('مثال: 1448–1449 هـ', 'e.g. 1448–1449 H')" :error="yearForm.errors.name_ar" required />
                    <AppInput v-model="yearForm.name_en" dir="ltr" :label="t('الاسم بالإنجليزية', 'Name in English')" placeholder="2026–2027" :error="yearForm.errors.name_en" />
                    <FormCheck v-model="yearForm.is_current" class="wide" :label="t('هذا هو العام الحالي', 'This is the current year')" />
                </FormSection>
            </FormCard>

            <FormCard v-else :title="t('فصل دراسي جديد', 'New semester')" :submit="t('حفظ الفصل', 'Save semester')" :busy="semesterForm.processing" @submit="submitSemester" @cancel="adding = ''">
                <FormSection>
                    <AppSelect
                        v-model="semesterForm.academic_year_id"
                        add="year"
                        :label="t('العام الدراسي', 'Academic year')"
                        :placeholder="t('اختر العام', 'Choose a year')"
                        :options="years.map((y) => ({ value: y.id, label: locale === 'ar' ? y.name_ar : y.name_en || y.name_ar }))"
                        :error="semesterForm.errors.academic_year_id"
                        required
                    />
                    <AppInput v-model="semesterForm.sort_order" type="number" dir="ltr" placeholder="1" :label="t('الترتيب', 'Order')" :error="semesterForm.errors.sort_order" />
                    <AppInput v-model="semesterForm.name_ar" :label="t('اسم الفصل', 'Semester')" :placeholder="t('مثال: الأول', 'e.g. First')" :error="semesterForm.errors.name_ar" required />
                    <AppInput v-model="semesterForm.name_en" dir="ltr" :label="t('الاسم بالإنجليزية', 'Name in English')" placeholder="Term 1" :error="semesterForm.errors.name_en" />
                </FormSection>
            </FormCard>
        </div>

        <!-- Clone Year Panel -->
        <FormCard
            v-if="cloneSourceId"
            :title="t('تجهيز عام جديد', 'Prepare a new year')"
            :note="t('تُنسخ الفصول والمواد وتوزيع المنهج، ولا تُنسخ الملفات.', 'Semesters, subjects and the weekly plan are copied. Files are not.')"
            :submit="t('تجهيز العام', 'Prepare year')"
            :busy="cloneForm.processing"
            @submit="submitClone"
            @cancel="cloneSourceId = null"
        >
            <FormSection>
                <AppInput v-model="cloneForm.name_ar" :label="t('اسم العام', 'Year')" :placeholder="t('مثال: 1449–1450 هـ', 'e.g. 1449–1450 H')" :error="cloneForm.errors.name_ar" required />
                <AppInput v-model="cloneForm.name_en" dir="ltr" :label="t('الاسم بالإنجليزية', 'Name in English')" placeholder="2027–2028" :error="cloneForm.errors.name_en" />
            </FormSection>
        </FormCard>

        <!-- Years List -->
        <div class="space-y-4">
            <AppCard
                v-for="year in years"
                data-tour="year"
                :key="year.id"
                :title="locale === 'ar' ? year.name_ar : (year.name_en || year.name_ar)"
            >
                <template #header>
                    <div class="flex flex-wrap items-center gap-2">
                        <AppBadge v-if="year.is_current" variant="success">
                            {{ locale === 'ar' ? 'العام الحالي' : 'Current' }}
                        </AppBadge>
                        <AppBadge variant="primary">
                            {{ year.curricula_count || 0 }} {{ locale === 'ar' ? 'مادة' : 'subjects' }}
                        </AppBadge>
                        <ActionBar>
                        <AppButton v-if="!year.is_current" size="sm" variant="secondary" @click="setCurrent(year.id)">
                            {{ locale === 'ar' ? 'تعيين كعام حالي' : 'Set current' }}
                        </AppButton>
                        <AppButton size="sm" variant="secondary" @click="openClone(year)">
                            {{ locale === 'ar' ? 'نسخ إلى عام جديد' : 'Copy to a new year' }}
                        </AppButton>
                        </ActionBar>
                    </div>
                </template>

                <div v-if="year.semesters?.length" class="flex flex-wrap gap-2">
                    <div
                        v-for="sem in year.semesters"
                        :key="sem.id"
                        class="inline-flex items-center gap-2 px-3 py-1.5 rounded-[5px] border border-border bg-surface-subtle text-sm text-ink max-sm:w-full max-sm:[&>span:first-child]:me-auto"
                    >
                        <span>{{ locale === 'ar' ? sem.name_ar : (sem.name_en || sem.name_ar) }}</span>
                        <AppBadge v-if="sem.is_current" variant="success">{{ locale === 'ar' ? 'الفصل الحالي' : 'Current' }}</AppBadge>
                        <ActionBar>
                        <button v-if="!sem.is_current" type="button" class="rounded-[5px] cursor-pointer" @click="setCurrentSemester(sem.id)">
                            {{ locale === 'ar' ? 'تعيين كفصل حالي' : 'Set current' }}
                        </button>
                        <button
                            type="button"
                            @click="deleteSemester(sem.id)"
                            class="is-danger rounded-[5px] cursor-pointer"
                        >
                            {{ locale === 'ar' ? 'حذف' : 'Delete' }}
                        </button>
                        </ActionBar>
                    </div>
                </div>
                <p v-else class="text-sm text-ink-muted">
                    {{ locale === 'ar' ? 'لا توجد فصول دراسية مضافة لهذا العام.' : 'No semesters added for this year.' }}
                </p>
            </AppCard>
        </div>
    </AppLayout>
</template>
