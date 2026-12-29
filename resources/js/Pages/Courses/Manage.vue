<script setup>
import { onBeforeUnmount, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppTextarea from '../../Components/UI/AppTextarea.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import CourseCover from '../../Components/Content/CourseCover.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import UploadProgressBar from '../../Components/UI/UploadProgressBar.vue';
import { compressVideo } from '../../utils/compressVideo';
import { shrinkImage } from '../../utils/shrinkImage';
import { r2ErrorMessage, uploadDirectToR2 } from '../../utils/r2DirectUpload';

const props = defineProps({
    courses: Array,
    canAddCover: Boolean,
});

const { locale } = useLocale();
const nameOf = (obj, arKey = 'title_ar', enKey = 'title_en') =>
    obj ? (locale.value === 'ar' ? obj[arKey] : (obj[enKey] || obj[arKey])) : '';

const showAddCourse = ref(false);
const expandedCourseId = ref(null);
const addingLessonForCourseId = ref(null);

const courseForm = useForm({
    title_ar: '',
    title_en: '',
    instructor_name: '',
    description_ar: '',
    is_published: true,
    cover_file: null,
});

const lessonForm = useForm({
    title_ar: '',
    title_en: '',
    description: '',
    video_url: '',
    video_file: null,
    attachment_file: null,
    r2_video_key: '',
    r2_attachment_key: '',
    r2_attachment_name: '',
    duration_minutes: '',
    sort_order: '',
});

const r2Uploading = ref(false);
const r2Progress = ref(null);
const r2Error = ref('');
const compressing = ref(false);
const compressedSummary = ref('');
let activeUpload = null;

const formatMb = (bytes) => `${(bytes / (1024 * 1024)).toFixed(1)} MB`;

const stopUpload = () => {
    activeUpload?.abort();
    activeUpload = null;
    compressing.value = false;
    r2Uploading.value = false;
    r2Progress.value = null;
};

const cancelLesson = () => {
    stopUpload();
    lessonForm.cancel();
    addingLessonForCourseId.value = null;
};

onBeforeUnmount(stopUpload);

const submitCourse = () => {
    courseForm.post('/courses-management', {
        preserveScroll: true,
        onSuccess: () => {
            courseForm.reset();
            setPreview(null);
            showAddCourse.value = false;
        },
    });
};

// Cover images: shown at once, made small, then sent
const IMAGES = 'image/jpeg,image/png,image/webp';
const coverPreview = ref('');
const coverInput = ref(null);
const coverFor = ref(null);
const coverError = ref({});
const coverBusy = ref(null);

const setPreview = (file) => {
    if (coverPreview.value) URL.revokeObjectURL(coverPreview.value);
    coverPreview.value = file ? URL.createObjectURL(file) : '';
};
const chooseNewCover = async (event) => {
    const file = event.target.files?.[0];
    event.target.value = '';
    if (!file) return;
    courseForm.cover_file = await shrinkImage(file);
    setPreview(courseForm.cover_file);
};
const dropNewCover = () => {
    courseForm.cover_file = null;
    setPreview(null);
};
onBeforeUnmount(() => setPreview(null));

const pickCover = (courseId) => {
    coverFor.value = courseId;
    coverInput.value.click();
};
const sendCover = async (event) => {
    const file = event.target.files?.[0];
    const id = coverFor.value;
    event.target.value = '';
    if (!file || coverBusy.value) return;
    coverBusy.value = id;
    coverError.value = {};
    router.post(`/courses-management/${id}/cover`, { cover_file: await shrinkImage(file) }, {
        forceFormData: true,
        preserveScroll: true,
        onError: (errors) => { coverError.value = { [id]: errors.cover_file }; },
        onFinish: () => { coverBusy.value = null; },
    });
};
const removeCover = (courseId) => {
    if (confirm(locale.value === 'ar' ? 'هل تريد حذف صورة الغلاف؟' : 'Remove the cover image?')) {
        router.delete(`/courses-management/${courseId}/cover`, { preserveScroll: true });
    }
};

const detectedDurationLabel = ref('');

const onVideoFileSelected = (event) => {
    const file = event.target.files?.[0] || null;
    lessonForm.video_file = file;
    lessonForm.duration_minutes = '';
    detectedDurationLabel.value = '';
    compressedSummary.value = '';

    if (!file) return;

    const objectUrl = URL.createObjectURL(file);
    const probe = document.createElement('video');
    probe.preload = 'metadata';
    probe.onloadedmetadata = () => {
        const secs = probe.duration;
        if (Number.isFinite(secs) && secs > 0) {
            const mins = Math.max(1, Math.round(secs / 60));
            lessonForm.duration_minutes = mins;
            const m = Math.floor(secs / 60);
            const s = Math.floor(secs % 60);
            detectedDurationLabel.value = `${m}:${String(s).padStart(2, '0')}`;
        }
        URL.revokeObjectURL(objectUrl);
    };
    probe.onerror = () => {
        URL.revokeObjectURL(objectUrl);
    };
    probe.src = objectUrl;
};

const openLessonForm = (courseId) => {
    if (addingLessonForCourseId.value === courseId) {
        cancelLesson();
        return;
    }
    stopUpload();
    compressedSummary.value = '';
    lessonForm.reset();
    detectedDurationLabel.value = '';
    addingLessonForCourseId.value = courseId;
    expandedCourseId.value = courseId;
};

const submitLesson = async (courseId) => {
    if (activeUpload || lessonForm.processing) return;
    const upload = new AbortController();
    activeUpload = upload;
    r2Error.value = '';
    r2Progress.value = null;

    let videoFileToSend = lessonForm.video_file;
    let attachmentFileToSend = lessonForm.attachment_file;
    let r2VideoKey = '';
    let r2AttachmentKey = '';
    let r2AttachmentName = '';

    try {
        if (videoFileToSend) {
            const original = videoFileToSend;
            compressing.value = true;
            r2Progress.value = { percentage: 0 };
            videoFileToSend = await compressVideo(original, {
                signal: upload.signal,
                onProgress: (p) => {
                    if (!upload.signal.aborted) r2Progress.value = p;
                },
            });
            compressing.value = false;
            r2Progress.value = null;
            compressedSummary.value =
                videoFileToSend === original ? '' : `${formatMb(original.size)} → ${formatMb(videoFileToSend.size)}`;

            r2Uploading.value = true;
            const res = await uploadDirectToR2(videoFileToSend, 'course-videos', (p) => {
                if (!upload.signal.aborted) r2Progress.value = p;
            });
            if (res.usedR2) {
                r2VideoKey = res.key;
                videoFileToSend = null;
            }
        }

        if (attachmentFileToSend) {
            r2Uploading.value = true;
            const res = await uploadDirectToR2(attachmentFileToSend, 'course-attachments', (p) => {
                if (!upload.signal.aborted) r2Progress.value = p;
            });
            if (res.usedR2) {
                r2AttachmentKey = res.key;
                r2AttachmentName = res.filename;
                attachmentFileToSend = null;
            }
        }
    } catch (err) {
        if (upload.signal.aborted) return;
        r2Progress.value = null;
        r2Error.value = r2ErrorMessage(locale.value);
        return;
    } finally {
        // A cancelled run must not touch the state of a newer one
        if (activeUpload === upload) {
            activeUpload = null;
            compressing.value = false;
            r2Uploading.value = false;
        }
    }
    if (upload.signal.aborted) return;

    lessonForm
        .transform((data) => ({
            ...data,
            video_file: videoFileToSend,
            attachment_file: attachmentFileToSend,
            r2_video_key: r2VideoKey,
            r2_attachment_key: r2AttachmentKey,
            r2_attachment_name: r2AttachmentName,
        }))
        .post(`/courses-management/${courseId}/lessons`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                lessonForm.reset();
                r2Progress.value = null;
                compressedSummary.value = '';
                addingLessonForCourseId.value = null;
            },
        });
};

const togglePublish = (courseId) => {
    router.patch(`/courses-management/${courseId}/toggle`, {}, { preserveScroll: true });
};

const toggleFree = (courseId) => router.patch(`/courses-management/${courseId}/free`, {}, { preserveScroll: true });
const toggleLessonFree = (lessonId) => router.patch(`/courses-management/lessons/${lessonId}/free`, {}, { preserveScroll: true });

const deleteCourse = (courseId) => {
    if (confirm(locale.value === 'ar' ? 'هل تريد حذف هذه الدورة وكافة دروسها؟' : 'Delete this course and all its lessons?')) {
        router.delete(`/courses-management/${courseId}`, { preserveScroll: true });
    }
};

const deleteLesson = (lessonId) => {
    if (confirm(locale.value === 'ar' ? 'هل تريد حذف هذا الدرس؟' : 'Delete this lesson?')) {
        router.delete(`/courses-management/lessons/${lessonId}`, { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'الرخصة المهنية' : 'Professional Licence'" />

    <AppLayout
        :title="locale === 'ar' ? 'الرخصة المهنية' : 'Professional Licence'"
        :intro="locale === 'ar' ? 'أضف دورة، ثم ارفع دروسها، ثم انشرها للمعلمين.' : 'Add a course, upload its lessons, then publish it.'"
    >
        <template #actions>
            <AppButton data-tour="add" variant="primary" size="sm" class="w-full sm:w-auto min-h-[42px] sm:min-h-0" @click="showAddCourse = !showAddCourse">
                {{ showAddCourse
                    ? (locale === 'ar' ? 'إغلاق نموذج الإضافة' : 'Close Form')
                    : (locale === 'ar' ? '+ إضافة دورة' : '+ Add Course') }}
            </AppButton>
        </template>

        <!-- Add Course Form -->
        <AppCard
            v-if="showAddCourse"
            data-tour="form"
            :title="locale === 'ar' ? 'إضافة دورة جديدة' : 'Create Professional Course'"
            :subtitle="locale === 'ar' ? 'أدخل بيانات الدورة الأساسية ثم يمكنك رفع دروس الفيديو والمرفقات بداخلها.' : 'Enter the course details, then upload video lessons and handouts inside it.'"
        >
            <form @submit.prevent="submitCourse" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                    <AppInput
                        v-model="courseForm.title_ar"
                        :label="locale === 'ar' ? 'عنوان الدورة (عربي)' : 'Course Title (AR)'"
                        :placeholder="locale === 'ar' ? 'مثال: دورة الرخصة المهنية للحاسب' : 'Professional License Course'"
                        :error="courseForm.errors.title_ar"
                        required
                    />
                    <AppInput
                        v-model="courseForm.title_en"
                        :label="locale === 'ar' ? 'العنوان (إنجليزي — اختياري)' : 'Title (EN — optional)'"
                        placeholder="CS Professional Course"
                        :error="courseForm.errors.title_en"
                    />
                    <AppInput
                        v-model="courseForm.instructor_name"
                        :label="locale === 'ar' ? 'اسم المدرب (اختياري)' : 'Instructor (optional)'"
                        :placeholder="locale === 'ar' ? 'أ. أحمد محمد' : 'Instructor Name'"
                        :error="courseForm.errors.instructor_name"
                    />
                </div>
                <AppTextarea
                    v-model="courseForm.description_ar"
                    :label="locale === 'ar' ? 'نبذة عن الدورة' : 'Course Description'"
                    :placeholder="locale === 'ar' ? 'مثال: دورة تجهّز معلم الحاسب لاختبار الرخصة المهنية' : 'e.g. Prepares computer teachers for the licence exam'"
                    :error="courseForm.errors.description_ar"
                    :rows="3"
                />
                <div v-if="canAddCover" class="space-y-1.5">
                    <p class="text-sm font-medium text-ink">{{ locale === 'ar' ? 'صورة الغلاف (اختيارية)' : 'Cover image (optional)' }}</p>
                    <div class="flex items-center gap-3">
                        <CourseCover :src="coverPreview || null" small class="w-32 shrink-0 rounded-[5px] border border-border" />
                        <div class="space-y-2">
                            <div class="flex flex-wrap gap-2">
                                <label class="relative inline-flex items-center justify-center min-h-[40px] px-3 text-xs font-medium rounded-[5px] border border-border bg-surface text-ink hover:bg-surface-subtle transition-colors cursor-pointer focus-within:ring-2 focus-within:ring-primary/30">
                                    {{ coverPreview ? (locale === 'ar' ? 'تغيير الصورة' : 'Change image') : (locale === 'ar' ? 'اختيار صورة' : 'Choose image') }}
                                    <input type="file" :accept="IMAGES" class="sr-only" @change="chooseNewCover" />
                                </label>
                                <AppButton v-if="coverPreview" size="sm" variant="ghost" class="min-h-[40px]" @click="dropNewCover">{{ locale === 'ar' ? 'إزالة' : 'Remove' }}</AppButton>
                            </div>
                            <p class="text-xs text-ink-secondary leading-relaxed">{{ locale === 'ar' ? 'الأفضل صورة عرضية، مثل 1280 × 720. بلا صورة يظهر غلاف جاهز.' : 'A wide image works best, such as 1280 × 720. Without one, a ready cover is shown.' }}</p>
                        </div>
                    </div>
                    <p v-if="courseForm.errors.cover_file" class="text-xs text-danger">{{ courseForm.errors.cover_file }}</p>
                </div>
                <label class="flex items-center gap-3 min-h-[44px] px-3.5 py-2.5 rounded-[5px] border border-border bg-canvas text-sm text-ink cursor-pointer">
                    <input type="checkbox" v-model="courseForm.is_published" class="w-4 h-4 rounded-[5px] border-border shrink-0" />
                    <span class="leading-snug">{{ locale === 'ar' ? 'نشر الدورة مباشرة وإظهارها للمعلمين' : 'Publish immediately and make visible to teachers' }}</span>
                </label>
                <div class="flex flex-col sm:flex-row sm:items-center gap-2 pt-1">
                    <AppButton type="submit" variant="primary" :disabled="courseForm.processing" class="w-full sm:w-auto min-h-[44px]">
                        {{ courseForm.processing
                            ? (locale === 'ar' ? 'جاري الحفظ...' : 'Saving...')
                            : (locale === 'ar' ? 'حفظ الدورة' : 'Save Course') }}
                    </AppButton>
                    <AppButton type="button" variant="secondary" class="w-full sm:w-auto min-h-[44px]" @click="showAddCourse = false">
                        {{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}
                    </AppButton>
                </div>
            </form>
        </AppCard>

        <!-- Courses List -->
        <input ref="coverInput" type="file" :accept="IMAGES" class="hidden" @change="sendCover" />
        <div v-if="courses.length" class="space-y-4">
            <section v-for="course in courses" data-tour="course" :key="course.id" class="p-4 space-y-4 rounded-[5px] border border-border bg-surface">
                <div class="flex flex-wrap items-start gap-3">
                    <CourseCover :src="course.cover_url" small class="shrink-0 w-28 rounded-[5px] border border-border" />
                    <div class="flex-1 min-w-0 max-sm:order-last max-sm:basis-full space-y-1.5">
                        <h2 class="text-base font-bold text-ink leading-relaxed">{{ nameOf(course) }}</h2>
                        <div class="flex flex-wrap items-center gap-2 text-xs text-ink-secondary">
                            <span>{{ locale === 'ar' ? `عدد الدروس: ${course.lessons_count || 0}` : `Lessons: ${course.lessons_count || 0}` }}</span>
                            <span v-if="course.instructor_name">{{ course.instructor_name }}</span>
                        </div>
                    </div>
                    <div class="ms-auto flex flex-wrap justify-end gap-1.5">
                        <AppBadge :variant="course.is_published ? 'success' : 'neutral'">{{ course.is_published ? (locale === 'ar' ? 'منشورة' : 'Published') : (locale === 'ar' ? 'مسودة' : 'Draft') }}</AppBadge>
                        <AppBadge :variant="course.is_free ? 'success' : 'accent'">{{ course.is_free ? (locale === 'ar' ? 'مجانية للمعلمين' : 'Free') : (locale === 'ar' ? 'للمشتركين' : 'Subscribers') }}</AppBadge>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <AppButton data-tour="show-lessons" size="sm" class="min-h-[40px] sm:min-h-[34px]" :aria-expanded="expandedCourseId === course.id" @click="expandedCourseId = expandedCourseId === course.id ? null : course.id">
                        {{ expandedCourseId === course.id ? (locale === 'ar' ? 'إخفاء الدروس' : 'Hide lessons') : (locale === 'ar' ? 'عرض الدروس' : 'Show lessons') }}
                    </AppButton>
                    <AppButton size="sm" variant="secondary" class="min-h-[40px] sm:min-h-[34px]" @click="openLessonForm(course.id)">{{ locale === 'ar' ? '+ رفع درس' : '+ Add lesson' }}</AppButton>
                    <AppButton size="sm" variant="secondary" class="min-h-[40px] sm:min-h-[34px]" @click="togglePublish(course.id)">{{ course.is_published ? (locale === 'ar' ? 'إخفاء عن المعلمين' : 'Unpublish') : (locale === 'ar' ? 'نشر' : 'Publish') }}</AppButton>
                    <AppButton size="sm" variant="secondary" class="min-h-[40px] sm:min-h-[34px]" @click="toggleFree(course.id)">{{ course.is_free ? (locale === 'ar' ? 'اجعلها للمشتركين' : 'Subscribers only') : (locale === 'ar' ? 'اجعلها مجانية' : 'Make free') }}</AppButton>
                    <AppButton v-if="canAddCover" size="sm" variant="secondary" class="min-h-[40px] sm:min-h-[34px]" :disabled="coverBusy === course.id" @click="pickCover(course.id)">{{ coverBusy === course.id ? (locale === 'ar' ? 'جارٍ رفع الصورة...' : 'Uploading...') : course.cover_url ? (locale === 'ar' ? 'تغيير الصورة' : 'Change image') : (locale === 'ar' ? '+ صورة الغلاف' : '+ Cover image') }}</AppButton>
                    <AppButton v-if="canAddCover && course.cover_url" size="sm" variant="secondary" class="min-h-[40px] sm:min-h-[34px]" @click="removeCover(course.id)">{{ locale === 'ar' ? 'حذف الصورة' : 'Remove image' }}</AppButton>
                    <AppButton size="sm" variant="ghost" class="min-h-[40px] sm:min-h-[34px] sm:ms-auto" @click="deleteCourse(course.id)"><span class="text-danger">{{ locale === 'ar' ? 'حذف' : 'Delete' }}</span></AppButton>
                </div>

                <p v-if="coverError[course.id]" class="text-xs text-danger">{{ coverError[course.id] }}</p>

                <!-- Add Lesson Form (Inline inside Course) -->
                <div
                    v-if="addingLessonForCourseId === course.id"
                    class="mb-4 p-4 rounded-[5px] border border-border bg-surface-subtle space-y-3"
                >
                    <h4 class="font-semibold text-sm text-primary-dark">
                        {{ locale === 'ar' ? 'رفع درس جديد للدورة' : 'Upload New Lesson' }}
                    </h4>
                    <form @submit.prevent="submitLesson(course.id)" class="space-y-3">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <AppInput
                                v-model="lessonForm.title_ar"
                                :label="locale === 'ar' ? 'عنوان الدرس' : 'Lesson Title'"
                                :placeholder="locale === 'ar' ? 'الدرس الأول: مقدمة في الشبكات' : 'Lesson 1: Intro'"
                                :error="lessonForm.errors.title_ar"
                                required
                            />
                            <AppInput
                                v-model="lessonForm.sort_order"
                                type="number"
                                min="1"
                                :placeholder="locale === 'ar' ? 'مثال: 1' : 'e.g. 1'"
                                :label="locale === 'ar' ? 'ترتيب الدرس (اختياري)' : 'Order'"
                            />
                        </div>

                        <AppInput
                            v-model="lessonForm.video_url"
                            :label="locale === 'ar' ? 'رابط فيديو (YouTube / Vimeo / رابط مباشر — اختياري)' : 'Video URL (YouTube / Vimeo / Direct)'"
                            placeholder="https://youtu.be/..."
                            :error="lessonForm.errors.video_url"
                        />

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div class="space-y-1.5">
                                <label class="block text-sm font-medium text-ink">
                                    {{ locale === 'ar' ? 'أو رفع ملف فيديو (MP4 / WebM)' : 'Or Upload Video File (MP4 / WebM)' }}
                                </label>
                                <input
                                    type="file"
                                    accept=".mp4,.webm,.mov"
                                    @change="onVideoFileSelected"
                                    class="w-full rounded-[5px] border border-border bg-surface px-3 py-2 text-[16px] text-ink file:me-3 file:rounded-[5px] file:border-0 file:bg-primary file:px-3 file:py-1 file:text-xs file:text-white cursor-pointer"
                                />
                                <p v-if="detectedDurationLabel" class="text-xs text-success">
                                    {{ locale === 'ar' ? `المدة المكتشفة تلقائياً: ${detectedDurationLabel}` : `Auto-detected duration: ${detectedDurationLabel}` }}
                                </p>
                                <p class="text-xs text-ink-muted">
                                    {{ locale === 'ar' ? 'يُضغط الفيديو الكبير تلقائيًا إلى 720p قبل الرفع. أبقِ الصفحة مفتوحة حتى ينتهي.' : 'Large videos are compressed to 720p before upload. Keep this page open until it finishes.' }}
                                </p>
                                <p v-if="compressedSummary" class="text-xs text-success">
                                    {{ locale === 'ar' ? 'بعد الضغط:' : 'Compressed:' }} <span dir="ltr">{{ compressedSummary }}</span>
                                </p>
                                <p v-if="lessonForm.errors.video_file" class="text-xs text-danger">{{ lessonForm.errors.video_file }}</p>
                            </div>

                            <div class="space-y-1.5">
                                <label class="block text-sm font-medium text-ink">
                                    {{ locale === 'ar' ? 'ملف مرفق للدرس (PDF / شرائح — اختياري)' : 'Lesson Handout (PDF / Slides — Optional)' }}
                                </label>
                                <input
                                    type="file"
                                    accept=".pdf,.doc,.docx,.ppt,.pptx,.zip"
                                    @change="lessonForm.attachment_file = $event.target.files?.[0] || null"
                                    class="w-full rounded-[5px] border border-border bg-surface px-3 py-2 text-[16px] text-ink file:me-3 file:rounded-[5px] file:border-0 file:bg-accent file:px-3 file:py-1 file:text-xs file:text-white cursor-pointer"
                                />
                                <p v-if="lessonForm.errors.attachment_file" class="text-xs text-danger">{{ lessonForm.errors.attachment_file }}</p>
                            </div>
                        </div>

                        <AppTextarea
                            v-model="lessonForm.description"
                            :placeholder="locale === 'ar' ? 'مثال: شرح مكونات الشبكة مع مثال تطبيقي من المعمل' : 'e.g. Network parts, with a lab example'"
                            :label="locale === 'ar' ? 'وصف أو ملخص الدرس (اختياري)' : 'Lesson Summary'"
                            :rows="2"
                        />

                        <p v-if="r2Error" class="text-xs text-danger font-medium">{{ r2Error }}</p>

                        <UploadProgressBar
                            :processing="compressing || r2Uploading || lessonForm.processing"
                            :label="compressing ? (locale === 'ar' ? 'جاري ضغط الفيديو...' : 'Compressing video...') : ''"
                            :progress="r2Progress || lessonForm.progress"
                        />

                        <div class="flex items-center gap-2">
                            <AppButton type="submit" variant="primary" size="sm" :loading="compressing || r2Uploading || lessonForm.processing">
                                {{
                                    compressing
                                        ? (locale === 'ar' ? 'جاري ضغط الفيديو...' : 'Compressing video...')
                                        : (r2Uploading || lessonForm.processing) && (r2Progress || lessonForm.progress)
                                        ? (locale === 'ar' ? `جاري الرفع ${Math.round((r2Progress || lessonForm.progress).percentage || 0)}%` : `Uploading ${Math.round((r2Progress || lessonForm.progress).percentage || 0)}%`)
                                        : (locale === 'ar' ? 'حفظ ورفع الدرس' : 'Save & Upload Lesson')
                                }}
                            </AppButton>
                            <AppButton type="button" variant="secondary" size="sm" @click="cancelLesson">
                                {{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}
                            </AppButton>
                        </div>
                    </form>
                </div>

                <!-- Lessons List inside Course -->
                <div v-if="expandedCourseId === course.id" data-tour="lessons">
                    <div v-if="course.lessons?.length" class="space-y-2">
                        <div
                            v-for="(lesson, idx) in course.lessons"
                            :key="lesson.id"
                            class="rounded-[5px] border border-border bg-surface-subtle px-3 sm:px-4 py-3 flex items-center justify-between gap-2"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="w-7 h-7 rounded-[5px] bg-primary-soft text-primary-dark text-xs font-bold inline-flex items-center justify-center shrink-0">
                                    {{ idx + 1 }}
                                </span>
                                <div class="min-w-0">
                                    <div class="font-medium text-sm text-ink max-sm:leading-snug sm:truncate">{{ nameOf(lesson) }}</div>
                                    <div class="flex flex-wrap items-center gap-2 text-xs text-ink-muted mt-0.5">
                                        <span v-if="lesson.duration_minutes">{{ lesson.duration_minutes }} {{ locale === 'ar' ? 'دقيقة' : 'min' }}</span>
                                        <span v-if="lesson.video_path">{{ locale === 'ar' ? 'فيديو مرفوع' : 'Uploaded video' }}</span>
                                        <span v-else-if="lesson.video_url">{{ locale === 'ar' ? 'رابط فيديو' : 'Video link' }}</span>
                                        <span v-if="lesson.attachment_name">· {{ lesson.attachment_name }}</span>
                                    </div>
                                </div>
                            </div>
                            <AppButton v-if="!course.is_free" size="sm" :variant="lesson.is_free ? 'primary' : 'secondary'" class="shrink-0 ms-auto" :aria-pressed="Boolean(lesson.is_free)" @click="toggleLessonFree(lesson.id)">
                                {{ lesson.is_free ? (locale === 'ar' ? '✓ مجاني' : '✓ Free') : (locale === 'ar' ? 'اجعله مجانيًا' : 'Make free') }}
                            </AppButton>
                            <AppButton size="sm" variant="danger" class="shrink-0" @click="deleteLesson(lesson.id)">
                                {{ locale === 'ar' ? 'حذف' : 'Delete' }}
                            </AppButton>
                        </div>
                    </div>
                    <p v-else class="text-sm text-ink-muted py-3">
                        {{ locale === 'ar' ? 'لا توجد دروس مرفوعة لهذه الدورة بعد. اضغط «+ رفع درس» بالأعلى.' : 'No lessons uploaded yet.' }}
                    </p>
                </div>
            </section>
        </div>

        <AppCard v-else>
            <div class="py-8 px-4 text-center space-y-3">
                <p class="text-base font-semibold text-ink">
                    {{ locale === 'ar' ? 'لا توجد دورات بعد' : 'No professional courses created yet' }}
                </p>
                <p class="text-xs sm:text-sm text-ink-secondary max-w-md mx-auto leading-relaxed">
                    {{
                        locale === 'ar'
                            ? 'ابدأ بإنشاء أول دورة للمعلمين، وبعد الحفظ ستتمكن من رفع دروس الفيديو والمرفقات ومتابعة نشرها.'
                            : 'Start by creating your first professional course for teachers, then upload video lessons and attachments inside it.'
                    }}
                </p>
                <div class="pt-1">
                    <AppButton v-if="!showAddCourse" variant="primary" class="w-full sm:w-auto min-h-[44px]" @click="showAddCourse = true">
                        {{ locale === 'ar' ? '+ إضافة أول دورة' : '+ Create First Course' }}
                    </AppButton>
                </div>
            </div>
        </AppCard>
    </AppLayout>
</template>
