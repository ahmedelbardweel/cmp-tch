<script setup>
import { ref } from 'vue';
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
    years: Array,
});

const { locale } = useLocale();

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
            <!-- Create Academic Year -->
            <AppCard v-if="adding === 'year'" :title="locale === 'ar' ? 'إنشاء عام دراسي جديد' : 'Create Academic Year'">
                <form @submit.prevent="submitYear" class="space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <AppInput
                            v-model="yearForm.name_ar"
                            :label="locale === 'ar' ? 'العام الدراسي (عربي)' : 'Academic Year (AR)'"
                            :placeholder="locale === 'ar' ? 'مثال: 1448–1449 هـ' : '1448–1449 H'"
                            :error="yearForm.errors.name_ar"
                            required
                        />
                        <AppInput
                            v-model="yearForm.name_en"
                            :label="locale === 'ar' ? 'العام الدراسي (إنجليزي)' : 'Academic Year (EN)'"
                            placeholder="2026–2027"
                        />
                    </div>
                    <label class="flex items-center gap-2 text-sm text-ink cursor-pointer">
                        <input type="checkbox" v-model="yearForm.is_current" class="rounded-[5px] border-border" />
                        <span>{{ locale === 'ar' ? 'تعيين كعام دراسي حالي' : 'Set as current academic year' }}</span>
                    </label>
                    <AppButton type="submit" variant="primary" :loading="yearForm.processing">
                        {{ locale === 'ar' ? 'حفظ العام الدراسي' : 'Save Academic Year' }}
                    </AppButton>
                </form>
            </AppCard>

            <!-- Add Semester -->
            <AppCard v-else :title="locale === 'ar' ? 'إضافة فصل دراسي' : 'Add Semester'">
                <form @submit.prevent="submitSemester" class="space-y-3">
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-ink">
                            {{ locale === 'ar' ? 'العام الدراسي' : 'Academic Year' }}
                        </label>
                        <select
                            v-model="semesterForm.academic_year_id"
                            required
                            class="w-full rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                        >
                            <AddOption kind="year" @added="semesterForm.academic_year_id = $event" />
                            <option value="">{{ locale === 'ar' ? 'اختر العام الدراسي...' : 'Select academic year...' }}</option>
                            <option v-for="y in years" :key="y.id" :value="y.id">
                                {{ locale === 'ar' ? y.name_ar : (y.name_en || y.name_ar) }}
                            </option>
                        </select>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <AppInput
                            v-model="semesterForm.name_ar"
                            :label="locale === 'ar' ? 'اسم الفصل (عربي)' : 'Semester (AR)'"
                            :placeholder="locale === 'ar' ? 'الأول' : 'First'"
                            required
                        />
                        <AppInput
                            v-model="semesterForm.name_en"
                            :label="locale === 'ar' ? 'اسم الفصل (إنجليزي)' : 'Semester (EN)'"
                            placeholder="Term 1"
                        />
                        <AppInput
                            v-model="semesterForm.sort_order"
                            type="number"
                            :placeholder="locale === 'ar' ? 'مثال: 1' : 'e.g. 1'"
                            :label="locale === 'ar' ? 'الترتيب' : 'Order'"
                        />
                    </div>
                    <AppButton type="submit" variant="accent" :loading="semesterForm.processing">
                        {{ locale === 'ar' ? 'إضافة الفصل الدراسي' : 'Add Semester' }}
                    </AppButton>
                </form>
            </AppCard>
        </div>

        <!-- Clone Year Panel -->
        <AppCard
            v-if="cloneSourceId"
            :title="locale === 'ar' ? 'تجهيز عام دراسي جديد' : 'Prepare a new year'"
        >
            <p class="text-sm text-ink-secondary mb-3">
                {{ locale === 'ar'
                    ? 'سيتم نسخ جميع الفصول الدراسية والمواد والوحدات والدروس والأهداف التعليمية وتوزيع المنهج إلى العام الجديد. الملفات لا تُنسخ.'
                    : 'All semesters, curricula, units, lessons, learning objectives, and weekly distributions will be cloned to the new year.' }}
            </p>
            <form @submit.prevent="submitClone" class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
                <AppInput
                    v-model="cloneForm.name_ar"
                    :label="locale === 'ar' ? 'اسم العام الجديد (عربي)' : 'New Year Name (AR)'"
                    :placeholder="locale === 'ar' ? 'مثال: 1449–1450 هـ' : '1449–1450 H'"
                    :error="cloneForm.errors.name_ar"
                    required
                />
                <AppInput
                    v-model="cloneForm.name_en"
                    :label="locale === 'ar' ? 'اسم العام الجديد (إنجليزي)' : 'New Year Name (EN)'"
                    placeholder="2027–2028"
                />
                <div class="flex items-center gap-2">
                    <AppButton type="submit" variant="accent" :loading="cloneForm.processing">
                        {{ locale === 'ar' ? 'تجهيز العام' : 'Prepare year' }}
                    </AppButton>
                    <AppButton type="button" variant="secondary" @click="cloneSourceId = null">
                        {{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}
                    </AppButton>
                </div>
            </form>
        </AppCard>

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
