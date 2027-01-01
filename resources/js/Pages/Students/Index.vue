<script setup>
import { computed, onMounted, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import { versionOf } from '../../utils/versions';
import FileFacts from '../../Components/Content/FileFacts.vue';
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
// Students have no account, so the wording they choose is kept in their browser
const KEY = 'cmptch_student';
const who = ref('male');
const choose = (key) => {
    who.value = key;
    try { localStorage.setItem(KEY, key); } catch { /* Storage unavailable */ }
};
onMounted(() => {
    try { if (localStorage.getItem(KEY) === 'female') who.value = 'female'; } catch { /* Storage unavailable */ }
});
const twoWordings = computed(() => (props.files || []).some((f) => versionOf(f).both));
// The services that have something for students
const groups = computed(() => props.contentTypes.map((type) => ({ type, files: props.files.filter((f) => f.content_type_id === type.id).map((f) => ({ ...f, version: versionOf(f, who.value) })) })).filter((g) => g.files.length));
</script>

<template>
    <Head :title="t('قسم الطلاب', 'Students')" />

    <div class="min-h-screen flex flex-col">
        <!-- Public Header -->
        <SiteHeader class="sticky top-0 z-30" />

        <main class="flex-1 w-full max-w-4xl mx-auto px-4 sm:px-6 py-8 space-y-4 sm:space-y-5">
            <div class="space-y-1.5">
                <h1 class="text-2xl font-bold text-primary-dark">{{ t('قسم الطلاب', 'Students') }}</h1>
                <p class="text-sm text-ink-secondary">{{ t('اختر صفك وتظهر ملفات مادتك مباشرة، بلا حساب ولا تسجيل.', 'Choose your grade and the files of your subject appear. No account needed.') }}</p>
            </div>

            <div class="rounded-card border border-border bg-surface p-4 sm:p-5">
                <PlacePicker base="/students" :years="years" :semesters="semesters" :stages="stages" :place="place" :subjects="subjects" :curriculum="curriculum" />
            </div>

            <template v-if="curriculum">
                <h2 class="text-lg font-bold text-ink">{{ subjectName(curriculum) }} <span class="text-sm font-normal text-ink-secondary">{{ filesCount(files.length) }}</span></h2>
                <div v-if="twoWordings" class="grid grid-cols-2 rounded-card border border-border overflow-hidden sm:max-w-xs" role="group" :aria-label="t('صيغة الملفات', 'Wording')">
                    <button
                        v-for="[key, label] in [['male', t('طالب', 'Boys')], ['female', t('طالبة', 'Girls')]]"
                        :key="key"
                        type="button"
                        :data-version="key"
                        :aria-pressed="who === key"
                        :class="['min-h-[42px] px-2 text-sm font-medium transition-colors cursor-pointer', who === key ? 'bg-primary text-white' : 'bg-surface text-ink-secondary hover:text-ink']"
                        @click="choose(key)"
                    >{{ label }}</button>
                </div>
                <section v-for="group in groups" :key="group.type.id" class="rounded-card border border-border bg-surface">
                    <h3 class="px-4 py-3 font-bold text-ink border-b border-border-subtle">{{ nameOf(group.type) }}</h3>
                    <article v-for="file in group.files" :key="file.id" class="p-4 space-y-3 border-b border-border-subtle last:border-b-0">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="min-w-0 space-y-1.5">
                                <p class="text-sm font-semibold text-ink break-words">{{ file.title }}</p>
                                <FileFacts v-for="att in file.version.attachments" :key="att.id" :size="att.file_size" :downloads="att.downloads" :format="file.version.attachments.length > 1 ? att.extension?.toUpperCase() : ''" />
                            </div>
                            <div v-if="file.version.attachments.length" class="flex flex-wrap gap-2 shrink-0">
                                <a
                                    v-for="att in file.version.attachments"
                                    :key="att.id"
                                    :href="`/students/files/${att.id}`"
                                    :title="att.original_name"
                                    class="inline-flex items-center justify-center gap-2 min-h-[42px] px-4 text-sm font-medium rounded-full bg-primary text-white hover:bg-primary-hover transition-colors"
                                >{{ t('تحميل', 'Download') }} <span dir="ltr" class="text-xs font-normal">{{ att.extension?.toUpperCase() }}</span></a>
                            </div>
                        </div>
                        <p v-if="file.version.text" dir="auto" class="text-sm text-ink leading-loose whitespace-pre-line break-words">{{ file.version.text }}</p>
                    </article>
                </section>
                <p v-if="!groups.length" class="rounded-card border border-border bg-surface p-8 text-center text-sm text-ink-secondary">{{ t('لا توجد ملفات للطلاب في هذه المادة بعد.', 'No student files in this subject yet.') }}</p>
            </template>
        </main>
    </div>
</template>
