<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import { placeFiles } from '../../utils/placeFiles';
import SiteHeader from '../../Components/UI/SiteHeader.vue';
import PlacePicker from '../../Components/Content/PlacePicker.vue';

const props = defineProps({
    years: Array,
    semesters: Array,
    stages: Array,
    place: Object,
    subjects: Array,
    curriculum: Object,
    files: Array,
});

const { t, nameOf, titleOf, subjectName, filesCount } = useNames();
const placed = computed(() => placeFiles(props.curriculum, props.files));

// Only the units and lessons that have something for students
const groups = computed(() => {
    const list = (props.curriculum?.units || []).map((unit) => ({
        key: unit.id,
        title: titleOf(unit),
        rows: [
            ...(unit.lessons || []).map((l) => ({ title: titleOf(l), files: placed.value.byLesson[l.id] || [] })),
            { title: t('للوحدة كاملة', 'Whole unit'), files: placed.value.byUnit[unit.id] || [] },
        ].filter((row) => row.files.length),
    }));
    list.push({ key: 'general', title: t('للمادة كاملة', 'Whole subject'), rows: placed.value.general.length ? [{ title: '', files: placed.value.general }] : [] });
    return list.filter((g) => g.rows.length);
});
</script>

<template>
    <Head :title="t('قسم الطلاب', 'Students')" />

    <div class="min-h-screen bg-canvas flex flex-col">
        <!-- Public Header -->
        <SiteHeader class="sticky top-0 z-30" />

        <main class="flex-1 w-full max-w-4xl mx-auto px-4 sm:px-6 py-8 space-y-6">
            <div class="space-y-1.5">
                <h1 class="text-2xl font-bold text-primary-dark">{{ t('قسم الطلاب', 'Students') }}</h1>
                <p class="text-sm text-ink-secondary">{{ t('اختر صفك ومادتك وحمّل الملفات مباشرة، بلا حساب ولا تسجيل.', 'Choose your grade and subject, then download. No account needed.') }}</p>
            </div>

            <div class="rounded-[5px] border border-border bg-surface p-4 sm:p-5">
                <PlacePicker base="/students" :years="years" :semesters="semesters" :stages="stages" :place="place" :subjects="subjects" :curriculum="curriculum" />
            </div>

            <template v-if="curriculum">
                <h2 class="text-lg font-bold text-ink">{{ subjectName(curriculum) }} <span class="text-sm font-normal text-ink-secondary">{{ filesCount(files.length) }}</span></h2>
                <section v-for="group in groups" :key="group.key" class="rounded-[5px] border border-border bg-surface">
                    <h3 class="px-4 py-3 font-bold text-ink border-b border-border-subtle">{{ group.title }}</h3>
                    <div v-for="row in group.rows" :key="row.title" class="p-4 space-y-2.5 border-b border-border-subtle last:border-b-0">
                        <h4 v-if="row.title" class="text-sm font-semibold text-ink-secondary">{{ row.title }}</h4>
                        <article v-for="file in row.files" :key="file.id" class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-ink break-words">{{ file.title }}</p>
                                <p class="text-xs text-ink-muted">{{ nameOf(file.content_type) }}</p>
                            </div>
                            <div class="flex flex-wrap gap-2 shrink-0">
                                <a
                                    v-for="att in file.attachments"
                                    :key="att.id"
                                    :href="`/students/files/${att.id}`"
                                    :title="att.original_name"
                                    class="inline-flex items-center justify-center gap-2 min-h-[42px] px-4 text-sm font-medium rounded-[5px] bg-primary text-white hover:bg-primary-hover transition-colors"
                                >{{ t('تحميل', 'Download') }} <span dir="ltr" class="text-xs font-normal">{{ att.extension?.toUpperCase() }}</span></a>
                            </div>
                        </article>
                    </div>
                </section>
                <p v-if="!groups.length" class="rounded-[5px] border border-border bg-surface p-8 text-center text-sm text-ink-secondary">{{ t('لا توجد ملفات للطلاب في هذه المادة بعد.', 'No student files in this subject yet.') }}</p>
            </template>
        </main>
    </div>
</template>
