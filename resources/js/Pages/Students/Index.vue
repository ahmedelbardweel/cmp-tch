<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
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
    contentTypes: Array,
});

const { t, nameOf, subjectName, filesCount } = useNames();
// The services that have something for students
const groups = computed(() => props.contentTypes.map((type) => ({ type, files: props.files.filter((f) => f.content_type_id === type.id) })).filter((g) => g.files.length));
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
                <section v-for="group in groups" :key="group.type.id" class="rounded-[5px] border border-border bg-surface">
                    <h3 class="px-4 py-3 font-bold text-ink border-b border-border-subtle">{{ nameOf(group.type) }}</h3>
                    <article v-for="file in group.files" :key="file.id" class="p-4 space-y-3 border-b border-border-subtle last:border-b-0">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                            <p class="min-w-0 text-sm font-semibold text-ink break-words">{{ file.title }}</p>
                            <div v-if="file.attachments?.length" class="flex flex-wrap gap-2 shrink-0">
                                <a
                                    v-for="att in file.attachments"
                                    :key="att.id"
                                    :href="`/students/files/${att.id}`"
                                    :title="att.original_name"
                                    class="inline-flex items-center justify-center gap-2 min-h-[42px] px-4 text-sm font-medium rounded-[5px] bg-primary text-white hover:bg-primary-hover transition-colors"
                                >{{ t('تحميل', 'Download') }} <span dir="ltr" class="text-xs font-normal">{{ att.extension?.toUpperCase() }}</span></a>
                            </div>
                        </div>
                        <p v-if="file.body" dir="auto" class="text-sm text-ink leading-loose whitespace-pre-line break-words">{{ file.body }}</p>
                    </article>
                </section>
                <p v-if="!groups.length" class="rounded-[5px] border border-border bg-surface p-8 text-center text-sm text-ink-secondary">{{ t('لا توجد ملفات للطلاب في هذه المادة بعد.', 'No student files in this subject yet.') }}</p>
            </template>
        </main>
    </div>
</template>
