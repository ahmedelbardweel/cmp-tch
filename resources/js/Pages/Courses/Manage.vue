<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppTextarea from '../../Components/UI/AppTextarea.vue';
import ActionBar from '../../Components/UI/ActionBar.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import CourseCover from '../../Components/Content/CourseCover.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import CourseContents from '../../Components/Courses/CourseContents.vue';
import { Trash2 } from 'lucide-vue-next';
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
// ?course= shows one course with its standards and lessons in place of the cards
const page = usePage();
const opened = computed(() => {
    const id = Number(new URLSearchParams(page.url.split('?')[1]).get('course'));
    return props.courses.find((c) => c.id === id) || null;
});
const lessonsCount = (course) => (locale.value === 'ar' ? `عدد الدروس: ${course.lessons_count || 0}` : `Lessons: ${course.lessons_count || 0}`);
const standardsCount = (course) => (locale.value === 'ar' ? `عدد المعايير: ${course.standards.length}` : `Standards: ${course.standards.length}`);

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
        :title="opened ? nameOf(opened) : (locale === 'ar' ? 'الرخصة المهنية' : 'Professional Licence')"
        :back="opened ? { href: '/courses-management', label: locale === 'ar' ? 'كل الدورات' : 'All courses' } : undefined"
        :intro="opened ? [lessonsCount(opened), opened.instructor_name].filter(Boolean).join(' · ') : locale === 'ar' ? 'أضف دورة، ثم قسّمها إلى معايير، ثم ارفع دروس كل معيار.' : 'Add a course, divide it into standards, then upload the lessons of each one.'"
    >
        <template v-if="!opened" #actions>
            <AppButton data-tour="add" variant="primary" size="sm" class="w-full sm:w-auto min-h-[42px] sm:min-h-0" @click="showAddCourse = !showAddCourse">
                {{ showAddCourse
                    ? (locale === 'ar' ? 'إغلاق نموذج الإضافة' : 'Close Form')
                    : (locale === 'ar' ? '+ إضافة دورة' : '+ Add Course') }}
            </AppButton>
        </template>

        <!-- Add Course Form -->
        <AppCard
            v-if="showAddCourse && !opened"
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
        <section v-if="opened" class="p-4 rounded-[5px] border border-border bg-surface">
            <CourseContents :key="opened.id" :course="opened" :can-use-standards="canUseStandards" />
        </section>

        <div v-else-if="courses.length" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
            <article v-for="course in courses" data-tour="course" :key="course.id" class="rounded-[5px] border border-border bg-surface overflow-hidden flex flex-col">
                <div class="relative border-b border-border-subtle">
                    <Link :href="`/courses-management?course=${course.id}`" class="block" tabindex="-1" aria-hidden="true"><CourseCover :src="course.cover_url" /></Link>
                    <div class="absolute top-2.5 end-2.5 flex flex-wrap justify-end gap-1.5 pointer-events-none">
                        <AppBadge :variant="course.is_published ? 'success' : 'neutral'">{{ course.is_published ? (locale === 'ar' ? 'منشورة' : 'Published') : (locale === 'ar' ? 'مسودة' : 'Draft') }}</AppBadge>
                        <AppBadge :variant="course.is_free ? 'success' : 'accent'">{{ course.is_free ? (locale === 'ar' ? 'مجانية' : 'Free') : (locale === 'ar' ? 'للمشتركين' : 'Subscribers') }}</AppBadge>
                    </div>
                    <ActionBar v-if="canAddCover" class="absolute bottom-2.5 start-2.5">
                        <AppButton size="sm" variant="secondary" :disabled="coverBusy === course.id" @click="pickCover(course.id)">{{ coverBusy === course.id ? (locale === 'ar' ? 'جارٍ رفع الصورة...' : 'Uploading...') : course.cover_url ? (locale === 'ar' ? 'تغيير الصورة' : 'Change image') : (locale === 'ar' ? '+ صورة الغلاف' : '+ Cover image') }}</AppButton>
                        <AppButton v-if="course.cover_url" size="sm" variant="danger" @click="removeCover(course.id)">{{ locale === 'ar' ? 'حذف الصورة' : 'Remove image' }}</AppButton>
                    </ActionBar>
                </div>
                <div class="p-4 flex flex-col flex-1 gap-4">
                    <div class="flex-1 space-y-1.5">
                        <h2 class="text-base font-bold text-ink leading-relaxed">{{ nameOf(course) }}</h2>
                        <p v-if="course.instructor_name" class="text-xs text-ink-secondary">{{ locale === 'ar' ? `المدرب: ${course.instructor_name}` : `Instructor: ${course.instructor_name}` }}</p>
                        <p class="flex flex-wrap gap-x-3 gap-y-1 text-xs text-ink-secondary">
                            <span v-if="course.standards?.length">{{ standardsCount(course) }}</span>
                            <span>{{ lessonsCount(course) }}</span>
                        </p>
                        <p v-if="coverError[course.id]" class="text-xs text-danger">{{ coverError[course.id] }}</p>
                    </div>
                    <div class="pt-3 border-t border-border-subtle space-y-2">
                        <Link :href="`/courses-management?course=${course.id}`" class="block"><AppButton class="w-full">{{ locale === 'ar' ? 'المعايير والدروس' : 'Standards and lessons' }}</AppButton></Link>
                        <ActionBar wide>
                            <AppButton size="sm" variant="secondary" @click="togglePublish(course.id)">{{ course.is_published ? (locale === 'ar' ? 'إخفاء' : 'Unpublish') : (locale === 'ar' ? 'نشر' : 'Publish') }}</AppButton>
                            <AppButton size="sm" variant="secondary" @click="toggleFree(course.id)">{{ course.is_free ? (locale === 'ar' ? 'اجعلها للمشتركين' : 'Subscribers only') : (locale === 'ar' ? 'اجعلها مجانية' : 'Make free') }}</AppButton>
                            <AppButton size="sm" variant="danger" class="is-icon" :aria-label="locale === 'ar' ? 'حذف الدورة' : 'Delete course'" :title="locale === 'ar' ? 'حذف الدورة' : 'Delete course'" @click="deleteCourse(course.id)"><Trash2 class="w-4 h-4" aria-hidden="true" /></AppButton>
                        </ActionBar>
                    </div>
                </div>
            </article>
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
