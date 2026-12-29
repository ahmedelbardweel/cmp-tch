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
import CourseContents from '../../Components/Courses/CourseContents.vue';
import { shrinkImage } from '../../utils/shrinkImage';

const props = defineProps({
    courses: Array,
    canAddCover: Boolean,
    canUseStandards: Boolean,
});

const { locale } = useLocale();
const nameOf = (obj, arKey = 'title_ar', enKey = 'title_en') =>
    obj ? (locale.value === 'ar' ? obj[arKey] : (obj[enKey] || obj[arKey])) : '';

const showAddCourse = ref(false);
const expandedCourseId = ref(null);

const courseForm = useForm({
    title_ar: '',
    title_en: '',
    instructor_name: '',
    description_ar: '',
    is_published: true,
    cover_file: null,
});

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

const togglePublish = (courseId) => {
    router.patch(`/courses-management/${courseId}/toggle`, {}, { preserveScroll: true });
};

const toggleFree = (courseId) => router.patch(`/courses-management/${courseId}/free`, {}, { preserveScroll: true });

const deleteCourse = (courseId) => {
    if (confirm(locale.value === 'ar' ? 'هل تريد حذف هذه الدورة وكافة دروسها؟' : 'Delete this course and all its lessons?')) {
        router.delete(`/courses-management/${courseId}`, { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'الرخصة المهنية' : 'Professional Licence'" />

    <AppLayout
        :title="locale === 'ar' ? 'الرخصة المهنية' : 'Professional Licence'"
        :intro="locale === 'ar' ? 'أضف دورة، ثم قسّمها إلى معايير، ثم ارفع دروس كل معيار.' : 'Add a course, divide it into standards, then upload the lessons of each one.'"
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
            :subtitle="locale === 'ar' ? 'أدخل بيانات الدورة، ثم أضف معاييرها ودروسها بعد الحفظ.' : 'Enter the course details, then upload video lessons and handouts inside it.'"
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
                        {{ expandedCourseId === course.id ? (locale === 'ar' ? 'إغلاق' : 'Close') : (locale === 'ar' ? 'المعايير والدروس' : 'Standards and lessons') }}
                    </AppButton>
                    <AppButton size="sm" variant="secondary" class="min-h-[40px] sm:min-h-[34px]" @click="togglePublish(course.id)">{{ course.is_published ? (locale === 'ar' ? 'إخفاء عن المعلمين' : 'Unpublish') : (locale === 'ar' ? 'نشر' : 'Publish') }}</AppButton>
                    <AppButton size="sm" variant="secondary" class="min-h-[40px] sm:min-h-[34px]" @click="toggleFree(course.id)">{{ course.is_free ? (locale === 'ar' ? 'اجعلها للمشتركين' : 'Subscribers only') : (locale === 'ar' ? 'اجعلها مجانية' : 'Make free') }}</AppButton>
                    <AppButton v-if="canAddCover" size="sm" variant="secondary" class="min-h-[40px] sm:min-h-[34px]" :disabled="coverBusy === course.id" @click="pickCover(course.id)">{{ coverBusy === course.id ? (locale === 'ar' ? 'جارٍ رفع الصورة...' : 'Uploading...') : course.cover_url ? (locale === 'ar' ? 'تغيير الصورة' : 'Change image') : (locale === 'ar' ? '+ صورة الغلاف' : '+ Cover image') }}</AppButton>
                    <AppButton v-if="canAddCover && course.cover_url" size="sm" variant="secondary" class="min-h-[40px] sm:min-h-[34px]" @click="removeCover(course.id)">{{ locale === 'ar' ? 'حذف الصورة' : 'Remove image' }}</AppButton>
                    <AppButton size="sm" variant="ghost" class="min-h-[40px] sm:min-h-[34px] sm:ms-auto" @click="deleteCourse(course.id)"><span class="text-danger">{{ locale === 'ar' ? 'حذف' : 'Delete' }}</span></AppButton>
                </div>

                <p v-if="coverError[course.id]" class="text-xs text-danger">{{ coverError[course.id] }}</p>

                <CourseContents v-if="expandedCourseId === course.id" :course="course" :can-use-standards="canUseStandards" />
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
