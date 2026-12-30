<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import { compressVideo } from '../../utils/compressVideo';
import { clock, lessonSeconds } from '../../utils/duration';
import { r2ErrorMessage, uploadDirectToR2 } from '../../utils/r2DirectUpload';
import AppInput from '../UI/AppInput.vue';
import AppSelect from '../UI/AppSelect.vue';
import AppTextarea from '../UI/AppTextarea.vue';
import FormCard from '../Form/FormCard.vue';
import FormSection from '../Form/FormSection.vue';
import FormFile from '../Form/FormFile.vue';
import UploadProgressBar from '../UI/UploadProgressBar.vue';

// Adds a lesson to a course, or edits the one given.
const props = defineProps({
    courseId: { type: Number, required: true },
    lesson: { type: Object, default: null },
    standards: { type: Array, default: () => [] },
    standardId: { type: Number, default: null },
});
const emit = defineEmits(['close']);
const { locale, t, titleOf } = useNames();

const known = props.lesson ? lessonSeconds(props.lesson) : 0;
const form = useForm({
    title_ar: props.lesson?.title_ar || '',
    title_en: props.lesson?.title_en || '',
    description: props.lesson?.description || '',
    video_url: props.lesson?.video_url || '',
    video_file: null,
    attachment_file: null,
    duration: known ? clock(known) : '',
    course_standard_id: props.lesson ? (props.lesson.course_standard_id ?? '') : (props.standardId ?? ''),
});
const standardOptions = computed(() => [
    { value: '', label: t('بدون معيار', 'No standard') },
    ...props.standards.map((s) => ({ value: s.id, label: titleOf(s) })),
]);

const root = ref(null);
onMounted(() => {
    root.value?.$el.scrollIntoView({ block: 'nearest' });
    root.value?.$el.querySelector('input')?.focus({ preventScroll: true });
});

const sending = ref(false);
const compressing = ref(false);
const progress = ref(null);
const uploadError = ref('');
const compressedSummary = ref('');
let active = null;

const busy = computed(() => sending.value || compressing.value || form.processing);
const shownProgress = computed(() => progress.value || form.progress);
const percent = computed(() => Math.round(shownProgress.value?.percentage || 0));

const stop = () => {
    active?.abort();
    active = null;
};
const cancel = () => {
    stop();
    form.cancel();
    emit('close');
};
onBeforeUnmount(stop);

const chooseVideo = (file) => {
    form.video_file = file;
    compressedSummary.value = '';
    if (!file) return;

    // The length is read from the file, so nobody types it
    const address = URL.createObjectURL(file);
    const probe = document.createElement('video');
    probe.preload = 'metadata';
    probe.onloadedmetadata = () => {
        if (form.video_file === file && Number.isFinite(probe.duration) && probe.duration > 0) form.duration = clock(probe.duration);
        URL.revokeObjectURL(address);
    };
    probe.onerror = () => URL.revokeObjectURL(address);
    probe.src = address;
};

const formatMb = (bytes) => `${(bytes / (1024 * 1024)).toFixed(1)} MB`;

const submit = async () => {
    if (active || form.processing) return;
    const run = new AbortController();
    active = run;
    uploadError.value = '';
    progress.value = null;
    const onProgress = (p) => {
        if (!run.signal.aborted) progress.value = p;
    };

    let video = form.video_file;
    let attachment = form.attachment_file;
    const direct = {};
    try {
        if (video) {
            const original = video;
            compressing.value = true;
            progress.value = { percentage: 0 };
            video = await compressVideo(original, { signal: run.signal, onProgress });
            compressing.value = false;
            progress.value = null;
            compressedSummary.value = video === original ? '' : `${formatMb(original.size)} → ${formatMb(video.size)}`;

            sending.value = true;
            const sent = await uploadDirectToR2(video, 'course-videos', onProgress);
            if (sent.usedR2) {
                direct.r2_video_key = sent.key;
                video = null;
            }
        }
        if (attachment) {
            sending.value = true;
            const sent = await uploadDirectToR2(attachment, 'course-attachments', onProgress);
            if (sent.usedR2) {
                direct.r2_attachment_key = sent.key;
                direct.r2_attachment_name = sent.filename;
                attachment = null;
            }
        }
    } catch {
        if (run.signal.aborted) return;
        progress.value = null;
        uploadError.value = r2ErrorMessage(locale.value);
        return;
    } finally {
        // A cancelled run must not touch the state of a newer one
        if (active === run) {
            active = null;
            compressing.value = false;
            sending.value = false;
        }
    }
    if (run.signal.aborted) return;

    form.transform((data) => ({ ...data, video_file: video, attachment_file: attachment, ...direct })).post(
        props.lesson ? `/courses-management/lessons/${props.lesson.id}` : `/courses-management/${props.courseId}/lessons`,
        { forceFormData: true, preserveScroll: true, onSuccess: () => emit('close') },
    );
};

</script>

<template>
    <FormCard
        ref="root"
        class="scroll-mt-20"
        :title="lesson ? t('تعديل الدرس', 'Edit lesson') : t('درس جديد', 'New lesson')"
        :submit="t('حفظ الدرس', 'Save lesson')"
        :busy="busy"
        :busy-text="compressing ? t('جارٍ الضغط...', 'Compressing...') : shownProgress ? t(`جارٍ الرفع ${percent}%`, `Uploading ${percent}%`) : ''"
        :error="uploadError"
        @submit="submit"
        @cancel="cancel"
    >
        <FormSection :title="t('الدرس', 'Lesson')">
            <AppInput v-model="form.title_ar" class="wide" :label="t('العنوان', 'Title')" :placeholder="t('مثال: التحويل بين أنظمة العد', 'e.g. Converting between number systems')" :error="form.errors.title_ar" required />
            <AppSelect v-if="standards.length" v-model="form.course_standard_id" class="wide" :label="t('المعيار', 'Standard')" :options="standardOptions" placeholder="" :error="form.errors.course_standard_id" />
            <AppTextarea v-model="form.description" class="wide" :rows="2" :label="t('ملخص', 'Summary')" :placeholder="t('مثال: شرح النظام الثنائي والسداسي عشر مع أمثلة', 'e.g. Binary and hexadecimal, with examples')" :error="form.errors.description" />
        </FormSection>
        <FormSection :title="t('الفيديو', 'Video')" :note="t('أبقِ الصفحة مفتوحة حتى ينتهي الرفع.', 'Keep this page open until the upload ends.')">
            <FormFile
                :label="lesson?.video_path ? t('استبدال الفيديو', 'Replace the video') : t('رفع فيديو', 'Upload a video')"
                accept=".mp4,.webm,.mov"
                :hint="compressedSummary ? t(`بعد الضغط: ${compressedSummary}`, `Compressed: ${compressedSummary}`) : t('MP4 أو WebM.', 'MP4 or WebM.')"
                :error="form.errors.video_file"
                @choose="chooseVideo"
            />
            <AppInput v-model="form.video_url" dir="ltr" :label="t('أو رابط', 'Or a link')" placeholder="https://youtu.be/..." :hint="t('يوتيوب أو Vimeo.', 'YouTube or Vimeo.')" :error="form.errors.video_url" />
            <AppInput v-model="form.duration" dir="ltr" :label="t('المدة', 'Length')" placeholder="10:27" :hint="t('دقيقة:ثانية', 'minutes:seconds')" :error="form.errors.duration" />
        </FormSection>
        <FormSection :title="t('ملف مع الدرس', 'Lesson file')" optional>
            <FormFile class="wide" :label="t('الملف', 'File')" accept=".pdf,.doc,.docx,.ppt,.pptx,.zip" :current="lesson?.attachment_name || ''" :hint="t('PDF أو Word أو PowerPoint أو ZIP.', 'PDF, Word, PowerPoint or ZIP.')" :error="form.errors.attachment_file" @choose="form.attachment_file = $event" />
        </FormSection>
        <template #status>
            <UploadProgressBar :processing="busy" :label="compressing ? t('جارٍ ضغط الفيديو...', 'Compressing the video...') : ''" :progress="shownProgress" />
        </template>
    </FormCard>
</template>
