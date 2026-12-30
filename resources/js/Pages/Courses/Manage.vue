<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppTextarea from '../../Components/UI/AppTextarea.vue';
import ActionBar from '../../Components/UI/ActionBar.vue';
import FormCard from '../../Components/Form/FormCard.vue';
import FormSection from '../../Components/Form/FormSection.vue';
import FormField from '../../Components/Form/FormField.vue';
import FormCheck from '../../Components/Form/FormCheck.vue';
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

const { locale, t } = useNames();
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
            <AppButton data-tour="add" :variant="showAddCourse ? 'secondary' : 'primary'" :aria-expanded="showAddCourse" @click="showAddCourse = !showAddCourse">{{ showAddCourse ? t('إغلاق', 'Close') : t('+ إضافة دورة', '+ Add course') }}</AppButton>
        </template>

        <!-- Add Course Form -->
        <FormCard
            v-if="showAddCourse && !opened"
            data-tour="form"
            :title="t('دورة جديدة', 'New course')"
            :submit="t('حفظ الدورة', 'Save course')"
            :busy="courseForm.processing"
            @submit="submitCourse"
            @cancel="showAddCourse = false"
        >
            <FormSection :title="t('الدورة', 'Course')">
                <AppInput v-model="courseForm.title_ar" :label="t('العنوان', 'Title')" :placeholder="t('مثال: دورة الرخصة المهنية للحاسب', 'e.g. Professional licence course')" :error="courseForm.errors.title_ar" required />
                <AppInput v-model="courseForm.title_en" dir="ltr" :label="t('العنوان بالإنجليزية', 'Title in English')" placeholder="CS Professional Course" :error="courseForm.errors.title_en" />
                <AppInput v-model="courseForm.instructor_name" class="wide" :label="t('المدرب', 'Instructor')" :placeholder="t('مثال: أ. أحمد محمد', 'e.g. Ahmed Mohammed')" :error="courseForm.errors.instructor_name" />
                <AppTextarea v-model="courseForm.description_ar" class="wide" :label="t('نبذة', 'About')" :placeholder="t('مثال: دورة تجهّز معلم الحاسب لاختبار الرخصة المهنية', 'e.g. Prepares computer teachers for the licence exam')" :error="courseForm.errors.description_ar" :rows="3" />
            </FormSection>

            <FormSection v-if="canAddCover" :title="t('الغلاف', 'Cover')" optional>
                <FormField class="wide" :hint="t('الأفضل صورة عرضية، مثل 1280 × 720.', 'A wide image works best, such as 1280 × 720.')" :error="courseForm.errors.cover_file">
                    <div class="flex flex-wrap items-center gap-3">
                        <CourseCover :src="coverPreview || null" small class="w-32 shrink-0 rounded-[5px] border border-border" />
                        <label class="relative inline-flex items-center justify-center min-h-[44px] px-4 text-sm font-medium rounded-[5px] border border-border bg-surface text-ink hover:bg-surface-subtle transition-colors cursor-pointer focus-within:ring-2 focus-within:ring-primary/30">
                            {{ coverPreview ? t('تغيير الصورة', 'Change image') : t('اختيار صورة', 'Choose image') }}
                            <input type="file" :accept="IMAGES" class="sr-only" @change="chooseNewCover" />
                        </label>
                        <AppButton v-if="coverPreview" variant="ghost" class="min-h-[44px]" @click="dropNewCover">{{ t('إزالة', 'Remove') }}</AppButton>
                    </div>
                </FormField>
            </FormSection>

            <FormSection :title="t('الظهور', 'Visibility')">
                <FormCheck v-model="courseForm.is_published" class="wide" :label="t('تظهر للمعلمين فور الحفظ', 'Teachers see it once saved')" />
            </FormSection>
        </FormCard>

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
