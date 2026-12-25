<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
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
const togglePublish = (id) => router.patch(`/news-management/${id}/toggle-publish`, {}, { preserveScroll: true });
const togglePin = (id) => router.patch(`/news-management/${id}/toggle-pin`, {}, { preserveScroll: true });
const remove = (id) => {
    if (confirm(locale.value === 'ar' ? 'هل أنت متأكد من حذف هذا الخبر؟' : 'Delete this news article?')) {
        router.delete(`/news-management/${id}`, { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'إدارة أخبار الموقع' : 'Manage Site News'" />

    <AppLayout :title="locale === 'ar' ? 'إدارة أخبار الموقع' : 'Manage Site News'">
        <template #actions>
            <div class="flex items-center gap-2">
                <a href="/news" target="_blank">
                    <AppButton variant="secondary" size="sm">
                        {{ locale === 'ar' ? 'عرض صفحة الأخبار' : 'View News Page' }}
                    </AppButton>
                </a>
                <AppButton variant="primary" size="sm" @click="showForm ? (showForm = false) : openCreate()">
                    {{ showForm ? (locale === 'ar' ? 'إغلاق' : 'Close') : (locale === 'ar' ? '+ إضافة خبر' : '+ Add News') }}
                </AppButton>
            </div>
        </template>

        <!-- Create / Edit News Form -->
        <AppCard
            v-if="showForm"
            :title="editingId ? (locale === 'ar' ? 'تعديل الخبر' : 'Edit News Article') : (locale === 'ar' ? 'إضافة خبر جديد' : 'Publish New Article')"
        >
            <form @submit.prevent="submit" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <AppInput v-model="form.title_ar" :label="locale === 'ar' ? 'العنوان (عربي)' : 'Title (AR)'" :error="form.errors.title_ar" required />
                    <AppInput v-model="form.title_en" :label="locale === 'ar' ? 'العنوان (إنجليزي - اختياري)' : 'Title (EN - optional)'" />
                    <AppInput v-model="form.excerpt_ar" :label="locale === 'ar' ? 'ملخص قصير (عربي)' : 'Short Excerpt (AR)'" />
                    <AppInput v-model="form.excerpt_en" :label="locale === 'ar' ? 'ملخص قصير (إنجليزي)' : 'Short Excerpt (EN)'" />
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <AppTextarea v-model="form.body_ar" :rows="5" :label="locale === 'ar' ? 'محتوى الخبر (عربي)' : 'Article Content (AR)'" :error="form.errors.body_ar" required />
                    <AppTextarea v-model="form.body_en" :rows="5" :label="locale === 'ar' ? 'محتوى الخبر (إنجليزي - اختياري)' : 'Article Content (EN - optional)'" />
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-end">
                    <AppInput v-model="form.image_url" :label="locale === 'ar' ? 'رابط صورة الغلاف (اختياري)' : 'Cover Image URL (optional)'" placeholder="/images/news/..." />
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-ink">
                            {{ locale === 'ar' ? 'أو رفع صورة غلاف' : 'Or Upload Cover Image' }}
                        </label>
                        <input
                            type="file"
                            accept="image/*"
                            @change="form.image_file = $event.target.files?.[0] || null"
                            class="w-full rounded-[5px] border border-border bg-surface px-3 py-1.5 text-sm text-ink file:me-3 file:rounded-[5px] file:border-0 file:bg-primary-soft file:px-3 file:py-1 file:text-xs file:font-medium file:text-primary-dark"
                        />
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-5 text-sm">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input v-model="form.is_published" type="checkbox" class="rounded-[5px] border-border text-primary" />
                        <span>{{ locale === 'ar' ? 'نشر الخبر فوراً' : 'Publish immediately' }}</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input v-model="form.is_pinned" type="checkbox" class="rounded-[5px] border-border text-primary" />
                        <span>{{ locale === 'ar' ? 'تثبيت في الأعلى' : 'Pin to top' }}</span>
                    </label>
                </div>

                <AppButton type="submit" variant="primary" :disabled="form.processing">
                    {{ editingId ? (locale === 'ar' ? 'حفظ التعديلات' : 'Save Changes') : (locale === 'ar' ? 'نشر الخبر' : 'Publish News') }}
                </AppButton>
            </form>
        </AppCard>

        <!-- Search -->
        <AppCard>
            <form @submit.prevent="applySearch" class="flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[200px]">
                    <AppInput v-model="search" :label="locale === 'ar' ? 'بحث في الأخبار' : 'Search News'" :placeholder="locale === 'ar' ? 'عنوان الخبر...' : 'Article title...'" />
                </div>
                <AppButton type="submit" variant="secondary">{{ locale === 'ar' ? 'بحث' : 'Search' }}</AppButton>
            </form>
        </AppCard>

        <!-- News Table -->
        <AppCard :padding="false">
            <div class="overflow-x-auto">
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
