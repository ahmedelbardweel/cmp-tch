<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ExternalLink } from 'lucide-vue-next';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppTextarea from '../../Components/UI/AppTextarea.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import AppPagination from '../../Components/UI/AppPagination.vue';

const props = defineProps({
    posts: Object,
    filters: Object,
});

const { locale } = useLocale();
const showForm = ref(false);
const editingId = ref(null);
const search = ref(props.filters?.search || '');

const form = useForm({
    title_ar: '',
    title_en: '',
    excerpt_ar: '',
    excerpt_en: '',
    body_ar: '',
    body_en: '',
    image_url: '',
    image_file: null,
    is_published: true,
    is_pinned: false,
});

const openCreate = () => {
    editingId.value = null;
    form.reset();
    form.is_published = true;
    form.is_pinned = false;
    showForm.value = true;
};

const openEdit = (post) => {
    editingId.value = post.id;
    form.title_ar = post.title_ar || '';
    form.title_en = post.title_en || '';
    form.excerpt_ar = post.excerpt_ar || '';
    form.excerpt_en = post.excerpt_en || '';
    form.body_ar = post.body_ar || '';
    form.body_en = post.body_en || '';
    form.image_url = post.image_url || '';
    form.image_file = null;
    form.is_published = Boolean(post.is_published);
    form.is_pinned = Boolean(post.is_pinned);
    showForm.value = true;
};

const submit = () => {
    if (editingId.value) {
        form.transform((data) => ({ ...data, _method: 'put' })).post(`/news-management/${editingId.value}`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                showForm.value = false;
                editingId.value = null;
            },
        });
    } else {
        form.post('/news-management', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                showForm.value = false;
            },
        });
    }
};

const applySearch = () => router.get('/news-management', { search: search.value }, { preserveState: true, replace: true });
const clearSearch = () => {
    search.value = '';
    router.get('/news-management', {}, { preserveState: true, replace: true });
};
const togglePublish = (id) => router.patch(`/news-management/${id}/toggle-publish`, {}, { preserveScroll: true });
const togglePin = (id) => router.patch(`/news-management/${id}/toggle-pin`, {}, { preserveScroll: true });
const remove = (id) => {
    if (confirm(locale.value === 'ar' ? 'هل أنت متأكد من حذف هذا الخبر؟' : 'Delete this news article?')) {
        router.delete(`/news-management/${id}`, { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'أخبار الموقع' : 'Site News'" />

    <AppLayout
        :title="locale === 'ar' ? 'أخبار الموقع' : 'Site News'"
        :intro="locale === 'ar' ? 'الأخبار التي يقرأها الزوار في صفحة الأخبار.' : 'What visitors read on the news page.'"
    >
        <template #actions>
            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                <a href="/news" target="_blank" rel="noopener noreferrer" class="flex-1 sm:flex-initial">
                    <AppButton variant="secondary" size="sm" class="w-full sm:w-auto min-h-[42px] sm:min-h-0">
                        <ExternalLink class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                        <span>{{ locale === 'ar' ? 'عرض صفحة الأخبار' : 'View News Page' }}</span>
                    </AppButton>
                </a>
                <AppButton data-tour="add" variant="primary" size="sm" class="flex-1 sm:flex-initial min-h-[42px] sm:min-h-0" @click="showForm ? (showForm = false) : openCreate()">
                    {{ showForm ? (locale === 'ar' ? 'إغلاق النموذج' : 'Close Form') : (locale === 'ar' ? '+ إضافة خبر' : '+ Add News') }}
                </AppButton>
            </div>
        </template>
        <template #toolbar>
            <form @submit.prevent="applySearch" class="w-full flex flex-col sm:flex-row gap-2.5 [&_label]:sr-only">
                <div class="flex-1 min-w-0">
                    <AppInput v-model="search" :label="locale === 'ar' ? 'بحث في الأخبار' : 'Search News'" :placeholder="locale === 'ar' ? 'ابحث بعنوان الخبر، مثال: بايثون' : 'Search titles, e.g. Python'" />
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <AppButton type="submit" variant="primary" class="flex-1 sm:flex-initial min-h-[42px]">{{ locale === 'ar' ? 'بحث' : 'Search' }}</AppButton>
                    <AppButton v-if="search || filters?.search" type="button" variant="secondary" class="min-h-[42px]" @click="clearSearch">
                        {{ locale === 'ar' ? 'مسح' : 'Clear' }}
                    </AppButton>
                </div>
            </form>
        </template>

        <!-- Create / Edit News Form -->
        <AppCard
            v-if="showForm"
            data-tour="form"
            :title="editingId ? (locale === 'ar' ? 'تعديل الخبر' : 'Edit News Article') : (locale === 'ar' ? 'إضافة خبر جديد' : 'Publish New Article')"
            :subtitle="locale === 'ar' ? 'الحقول المعلّمة بـ (*) مطلوبة، ويمكنك حفظ الخبر كمسودة أو نشره فوراً.' : 'Fields marked with (*) are required. You can save as draft or publish immediately.'"
        >
            <form @submit.prevent="submit" class="space-y-5">
                <!-- Group 1: Arabic Content (Required) -->
                <div class="space-y-3.5">
                    <h3 class="text-sm font-semibold text-primary-dark">
                        {{ locale === 'ar' ? '1. المحتوى باللغة العربية (مطلوب)' : '1. Arabic Content (Required)' }}
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        <AppInput
                            v-model="form.title_ar"
                            dir="rtl"
                            placeholder="مثال: أوراق عمل بايثون جديدة"
                            :label="locale === 'ar' ? 'العنوان (عربي)' : 'Title (AR)'"
                            :error="form.errors.title_ar"
                            required
                        />
                        <AppInput
                            v-model="form.excerpt_ar"
                            dir="rtl"
                            placeholder="مثال: عشر أوراق مع نماذج الإجابة"
                            :label="locale === 'ar' ? 'ملخص قصير (عربي — اختياري)' : 'Short Excerpt (AR — optional)'"
                            :error="form.errors.excerpt_ar"
                        />
                    </div>
                    <AppTextarea
                        v-model="form.body_ar"
                        dir="rtl"
                        :rows="5"
                        placeholder="مثال: أضفنا اليوم أوراق عمل لوحدة البرمجة بلغة بايثون، وتجدها في صفحة موادي"
                        :label="locale === 'ar' ? 'محتوى الخبر (عربي) *' : 'Article Content (AR) *'"
                        :error="form.errors.body_ar"
                    />
                </div>

                <!-- Group 2: English Content (Optional) -->
                <div class="space-y-3.5 pt-4 border-t border-border-subtle">
                    <h3 class="text-sm font-semibold text-primary-dark">
                        {{ locale === 'ar' ? '2. المحتوى باللغة الإنجليزية (اختياري)' : '2. English Content (Optional)' }}
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        <AppInput
                            v-model="form.title_en"
                            dir="ltr"
                            placeholder="e.g. New Python worksheets"
                            :label="locale === 'ar' ? 'العنوان (إنجليزي — اختياري)' : 'Title (EN — optional)'"
                            :error="form.errors.title_en"
                        />
                        <AppInput
                            v-model="form.excerpt_en"
                            dir="ltr"
                            placeholder="e.g. Ten new worksheets"
                            :label="locale === 'ar' ? 'ملخص قصير (إنجليزي — اختياري)' : 'Short Excerpt (EN — optional)'"
                            :error="form.errors.excerpt_en"
                        />
                    </div>
                    <AppTextarea
                        v-model="form.body_en"
                        dir="ltr"
                        :rows="4"
                        placeholder="e.g. Today we added worksheets for the Python unit"
                        :label="locale === 'ar' ? 'محتوى الخبر (إنجليزي — اختياري)' : 'Article Content (EN — optional)'"
                        :error="form.errors.body_en"
                    />
                </div>

                <!-- Group 3: Cover Image & Publishing Options -->
                <div class="space-y-3.5 pt-4 border-t border-border-subtle">
                    <h3 class="text-sm font-semibold text-primary-dark">
                        {{ locale === 'ar' ? '3. صورة الغلاف وخيارات النشر' : '3. Cover Image & Publishing Options' }}
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 items-end">
                        <AppInput
                            v-model="form.image_url"
                            dir="ltr"
                            :label="locale === 'ar' ? 'رابط صورة الغلاف (اختياري)' : 'Cover Image URL (optional)'"
                            placeholder="/images/news/..."
                            :error="form.errors.image_url"
                        />
                        <div class="space-y-1.5">
                            <label class="block text-sm font-medium text-ink">
                                {{ locale === 'ar' ? 'أو رفع صورة غلاف (اختياري)' : 'Or Upload Cover Image (optional)' }}
                            </label>
                            <input
                                type="file"
                                accept="image/*"
                                @change="form.image_file = $event.target.files?.[0] || null"
                                class="w-full min-h-[42px] rounded-[5px] border border-border bg-surface px-3 py-2 text-sm text-ink file:me-3 file:rounded-[5px] file:border-0 file:bg-primary-soft file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-primary-dark"
                            />
                            <p v-if="form.errors.image_file" class="text-xs text-danger">{{ form.errors.image_file }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="flex items-start gap-3 min-h-[52px] p-3 rounded-[5px] border border-border bg-canvas cursor-pointer">
                            <input v-model="form.is_published" type="checkbox" class="w-4 h-4 mt-0.5 rounded-[5px] border-border text-primary shrink-0" />
                            <div class="space-y-0.5">
                                <span class="block text-sm font-medium text-ink">{{ locale === 'ar' ? 'نشر الخبر فوراً' : 'Publish immediately' }}</span>
                                <span class="block text-xs text-ink-secondary">
                                    {{ form.is_published
                                        ? (locale === 'ar' ? 'سيظهر الخبر مباشرة للزوار في الرئيسية وصفحة الأخبار.' : 'Will be visible immediately on homepage & news page.')
                                        : (locale === 'ar' ? 'سيُحفظ كمسودة مخفية ولن يظهر للزوار حتى تنشره.' : 'Will be saved as hidden draft until published.') }}
                                </span>
                            </div>
                        </label>
                        <label class="flex items-start gap-3 min-h-[52px] p-3 rounded-[5px] border border-border bg-canvas cursor-pointer">
                            <input v-model="form.is_pinned" type="checkbox" class="w-4 h-4 mt-0.5 rounded-[5px] border-border text-primary shrink-0" />
                            <div class="space-y-0.5">
                                <span class="block text-sm font-medium text-ink">{{ locale === 'ar' ? 'تثبيت في الأعلى' : 'Pin to top' }}</span>
                                <span class="block text-xs text-ink-secondary">
                                    {{ locale === 'ar' ? 'يعرض الخبر في مقدمة قائمة الأخبار دائماً.' : 'Keeps this article at the top of the news list.' }}
                                </span>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center gap-2 pt-2 border-t border-border-subtle">
                    <AppButton type="submit" variant="primary" :disabled="form.processing" class="w-full sm:w-auto min-h-[44px]">
                        {{ editingId
                            ? (locale === 'ar' ? 'حفظ التعديلات' : 'Save Changes')
                            : form.is_published
                                ? (locale === 'ar' ? 'نشر الخبر الآن' : 'Publish News Now')
                                : (locale === 'ar' ? 'حفظ كمسودة' : 'Save as Draft') }}
                    </AppButton>
                    <AppButton type="button" variant="secondary" class="w-full sm:w-auto min-h-[44px]" @click="showForm = false">
                        {{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}
                    </AppButton>
                </div>
            </form>
        </AppCard>

        <!-- News Mobile Cards + Desktop Table -->
        <AppCard :padding="false">
            <div class="md:hidden divide-y divide-border-subtle">
                <div v-for="post in posts.data" data-tour="row" :key="`m-${post.id}`" class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <Link :href="`/news/${post.slug}`" class="font-semibold text-base text-primary-dark hover:underline break-words">
                            {{ locale === 'en' && post.title_en ? post.title_en : post.title_ar }}
                        </Link>
                        <div class="flex flex-wrap gap-1 shrink-0">
                            <AppBadge v-if="post.is_pinned" variant="accent">{{ locale === 'ar' ? 'مثبت' : 'Pinned' }}</AppBadge>
                            <AppBadge :variant="post.is_published ? 'success' : 'neutral'">
                                {{ post.is_published ? (locale === 'ar' ? 'منشور' : 'Published') : (locale === 'ar' ? 'مسودة' : 'Draft') }}
                            </AppBadge>
                        </div>
                    </div>
                    <div class="flex items-center justify-between text-xs text-ink-secondary">
                        <span>{{ post.author?.name || '—' }}</span>
                        <span>{{ new Date(post.published_at || post.created_at).toLocaleDateString() }}</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 pt-2 border-t border-border-subtle">
                        <AppButton size="sm" variant="secondary" class="min-h-[40px] w-full" @click="openEdit(post)">
                            {{ locale === 'ar' ? 'تعديل' : 'Edit' }}
                        </AppButton>
                        <AppButton size="sm" variant="soft" class="min-h-[40px] w-full" @click="togglePublish(post.id)">
                            {{ post.is_published ? (locale === 'ar' ? 'إخفاء' : 'Unpublish') : (locale === 'ar' ? 'نشر' : 'Publish') }}
                        </AppButton>
                        <AppButton size="sm" variant="soft" class="min-h-[40px] w-full" @click="togglePin(post.id)">
                            {{ post.is_pinned ? (locale === 'ar' ? 'إلغاء التثبيت' : 'Unpin') : (locale === 'ar' ? 'تثبيت' : 'Pin') }}
                        </AppButton>
                        <AppButton size="sm" variant="danger" class="min-h-[40px] w-full" @click="remove(post.id)">
                            {{ locale === 'ar' ? 'حذف' : 'Delete' }}
                        </AppButton>
                    </div>
                </div>
                <div v-if="!posts.data?.length" class="py-8 px-4 text-center space-y-2.5">
                    <p class="text-sm font-semibold text-ink">
                        {{ locale === 'ar' ? 'لا توجد أخبار مسجلة حالياً' : 'No news articles yet' }}
                    </p>
                    <p class="text-xs text-ink-secondary max-w-sm mx-auto leading-relaxed">
                        {{ locale === 'ar' ? 'أضف إعلانات المنصة والتحديثات الجديدة لتظهر للمعلمين والزوار في الرئيسية وصفحة الأخبار.' : 'Add platform announcements and updates to display on the homepage and news page.' }}
                    </p>
                    <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                        <AppButton v-if="!showForm" size="sm" variant="primary" @click="openCreate">
                            {{ locale === 'ar' ? '+ إضافة أول خبر' : '+ Add First Article' }}
                        </AppButton>
                        <AppButton v-if="filters?.search" size="sm" variant="secondary" @click="clearSearch">
                            {{ locale === 'ar' ? 'مسح البحث' : 'Clear Search' }}
                        </AppButton>
                    </div>
                </div>
            </div>

            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead class="bg-surface-subtle border-b border-border text-ink-secondary">
                        <tr>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الخبر' : 'Article' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الحالة' : 'Status' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'التاريخ' : 'Date' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'إجراءات' : 'Actions' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        <tr v-for="post in posts.data" :key="post.id" class="hover:bg-canvas transition">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <Link :href="`/news/${post.slug}`" class="font-medium text-primary-dark hover:underline">
                                        {{ locale === 'en' && post.title_en ? post.title_en : post.title_ar }}
                                    </Link>
                                    <AppBadge v-if="post.is_pinned" variant="accent">{{ locale === 'ar' ? 'مثبت' : 'Pinned' }}</AppBadge>
                                </div>
                                <span class="text-xs text-ink-muted">{{ post.author?.name || '-' }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <AppBadge :variant="post.is_published ? 'success' : 'neutral'">
                                    {{ post.is_published ? (locale === 'ar' ? 'منشور' : 'Published') : (locale === 'ar' ? 'مسودة' : 'Draft') }}
                                </AppBadge>
                            </td>
                            <td class="px-4 py-3 text-xs text-ink-muted">
                                {{ new Date(post.published_at || post.created_at).toLocaleDateString() }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1.5">
                                    <AppButton variant="secondary" size="sm" @click="openEdit(post)">
                                        {{ locale === 'ar' ? 'تعديل' : 'Edit' }}
                                    </AppButton>
                                    <AppButton variant="soft" size="sm" @click="togglePublish(post.id)">
                                        {{ post.is_published ? (locale === 'ar' ? 'إخفاء' : 'Unpublish') : (locale === 'ar' ? 'نشر' : 'Publish') }}
                                    </AppButton>
                                    <AppButton variant="soft" size="sm" @click="togglePin(post.id)">
                                        {{ post.is_pinned ? (locale === 'ar' ? 'إلغاء التثبيت' : 'Unpin') : (locale === 'ar' ? 'تثبيت' : 'Pin') }}
                                    </AppButton>
                                    <AppButton variant="danger" size="sm" @click="remove(post.id)">
                                        {{ locale === 'ar' ? 'حذف' : 'Delete' }}
                                    </AppButton>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!posts.data.length">
                            <td colspan="4" class="px-4 py-6 text-center text-ink-muted">
                                {{ locale === 'ar' ? 'لا توجد أخبار بعد. اضغط "+ إضافة خبر" للبدء.' : 'No news articles yet.' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <AppPagination :paginator="posts" />
        </AppCard>
    </AppLayout>
</template>
