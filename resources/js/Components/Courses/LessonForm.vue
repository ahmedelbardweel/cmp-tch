<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import { compressVideo } from '../../utils/compressVideo';
import { clock, lessonSeconds } from '../../utils/duration';
import { r2ErrorMessage, uploadDirectToR2 } from '../../utils/r2DirectUpload';
import AppButton from '../UI/AppButton.vue';
import AppInput from '../UI/AppInput.vue';
import AppSelect from '../UI/AppSelect.vue';
import AppTextarea from '../UI/AppTextarea.vue';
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
    root.value?.scrollIntoView({ block: 'nearest' });
    root.value?.querySelector('input')?.focus({ preventScroll: true });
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

const chooseVideo = (event) => {
    const file = event.target.files?.[0] || null;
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

const fileInput = 'w-full rounded-[5px] border border-border bg-surface px-3 py-2 text-[16px] text-ink file:me-3 file:rounded-[5px] file:border-0 file:bg-primary file:px-3 file:py-1 file:text-xs file:text-white cursor-pointer';
</script>

<template>
    <div ref="root" class="scroll-mt-20 p-4 rounded-[5px] border border-border bg-surface space-y-3">
        <h4 class="text-sm font-semibold text-ink">{{ lesson ? t('تعديل الدرس', 'Edit lesson') : t('درس جديد', 'New lesson') }}</h4>
        <form class="space-y-3" @submit.prevent="submit">
            <div class="grid grid-cols-1 gap-3" :class="standards.length ? 'md:grid-cols-2' : ''">
                <AppInput v-model="form.title_ar" :label="t('عنوان الدرس', 'Lesson title')" :placeholder="t('مثال: التحويل بين أنظمة العد', 'e.g. Converting between number systems')" :error="form.errors.title_ar" required />
                <AppSelect v-if="standards.length" v-model="form.course_standard_id" :label="t('المعيار', 'Standard')" :options="standardOptions" placeholder="" :error="form.errors.course_standard_id" />
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-ink">
                        {{ lesson?.video_path ? t('استبدال الفيديو (اختياري)', 'Replace the video (optional)') : t('ملف الفيديو (MP4 أو WebM)', 'Video file (MP4 or WebM)') }}
                        <input type="file" accept=".mp4,.webm,.mov" :class="[fileInput, 'mt-1.5 font-normal']" @change="chooseVideo" />
                    </label>
                    <p class="text-xs text-ink-secondary leading-relaxed">{{ t('يُضغط الفيديو الكبير تلقائيًا. أبقِ الصفحة مفتوحة حتى ينتهي الرفع.', 'Large videos are compressed. Keep this page open until the upload ends.') }}</p>
                    <p v-if="compressedSummary" class="text-xs text-success">{{ t('بعد الضغط:', 'Compressed:') }} <span dir="ltr">{{ compressedSummary }}</span></p>
                    <p v-if="form.errors.video_file" class="text-xs text-danger">{{ form.errors.video_file }}</p>
                </div>
                <AppInput v-model="form.video_url" dir="ltr" :label="t('أو رابط الفيديو (يوتيوب أو Vimeo)', 'Or a video link (YouTube or Vimeo)')" placeholder="https://youtu.be/..." :error="form.errors.video_url" />
                <AppInput v-model="form.duration" dir="ltr" :label="t('المدة (دقيقة:ثانية)', 'Length (minutes:seconds)')" placeholder="10:27" :hint="t('تُكتب وحدها عند اختيار ملف فيديو.', 'Filled in for you when you choose a video file.')" :error="form.errors.duration" />
                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-ink">
                        {{ lesson?.attachment_name ? t('استبدال ملف الدرس (اختياري)', 'Replace the lesson file (optional)') : t('ملف مع الدرس (اختياري)', 'A file with the lesson (optional)') }}
                        <input type="file" accept=".pdf,.doc,.docx,.ppt,.pptx,.zip" :class="[fileInput, 'mt-1.5 font-normal']" @change="form.attachment_file = $event.target.files?.[0] || null" />
                    </label>
                    <p v-if="lesson?.attachment_name" class="text-xs text-ink-secondary break-words">{{ t('الحالي:', 'Current:') }} {{ lesson.attachment_name }}</p>
                    <p v-if="form.errors.attachment_file" class="text-xs text-danger">{{ form.errors.attachment_file }}</p>
                </div>
            </div>

            <AppTextarea v-model="form.description" :rows="2" :label="t('ملخص الدرس (اختياري)', 'Lesson summary (optional)')" :placeholder="t('مثال: شرح النظام الثنائي والسداسي عشر مع أمثلة', 'e.g. Binary and hexadecimal, with examples')" :error="form.errors.description" />

            <p v-if="uploadError" class="text-xs text-danger font-medium">{{ uploadError }}</p>
            <UploadProgressBar :processing="busy" :label="compressing ? t('جارٍ ضغط الفيديو...', 'Compressing the video...') : ''" :progress="shownProgress" />

            <div class="flex items-center gap-2">
                <AppButton type="submit" class="min-h-[42px]" :disabled="busy">
                    {{ compressing ? t('جارٍ الضغط...', 'Compressing...') : busy && shownProgress ? t(`جارٍ الرفع ${percent}%`, `Uploading ${percent}%`) : t('حفظ الدرس', 'Save lesson') }}
                </AppButton>
                <AppButton variant="secondary" class="min-h-[42px]" @click="cancel">{{ t('إلغاء', 'Cancel') }}</AppButton>
            </div>
        </form>
    </div>
</template>
