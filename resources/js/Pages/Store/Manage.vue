<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ExternalLink, Eye, EyeOff, FolderPlus, Pencil, Plus, ShoppingBag, Trash2, Upload, Link2 } from 'lucide-vue-next';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppAlert from '../../Components/UI/AppAlert.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppSelect from '../../Components/UI/AppSelect.vue';
import AppTextarea from '../../Components/UI/AppTextarea.vue';
import UploadProgressBar from '../../Components/UI/UploadProgressBar.vue';
import { uploadDirectToR2 } from '../../utils/r2DirectUpload';

const props = defineProps({
    categories: { type: Array, default: () => [] },
    products: { type: Array, default: () => [] },
    hasCloudStorage: Boolean,
});

const { locale } = useLocale();

const showProductForm = ref(false);
const editingProductId = ref(null);

const categoryForm = useForm({
    name_ar: '',
    name_en: '',
    sort_order: 0,
});

const addCategory = () => {
    categoryForm.post('/store-management/categories', {
        preserveScroll: true,
        onSuccess: () => categoryForm.reset(),
    });
};

const deleteCategory = (cat) => {
    const msg = locale.value === 'ar'
        ? `هل تريد حذف التصنيف «${cat.name_ar}»؟ ستبقى المنتجات بدون تصنيف.`
        : `Delete category "${cat.name_en || cat.name_ar}"?`;
    if (window.confirm(msg)) {
        router.delete(`/store-management/categories/${cat.id}`, { preserveScroll: true });
    }
};

const productForm = useForm({
    category_id: '',
    title_ar: '',
    title_en: '',
    summary_ar: '',
    summary_en: '',
    description_ar: '',
    description_en: '',
    price: 49,
    compare_at_price: '',
    cover_image_url: '',
    preview_url: '',
    file_source: 'external',
    file_url: '',
    file_upload: null,
    r2_file_key: '',
    r2_file_name: '',
    file_format: 'PPTX',
    max_downloads: 5,
    is_active: true,
    is_featured: false,
    sort_order: 0,
});

const r2Uploading = ref(false);
const r2Progress = ref(null);
const r2Error = ref('');

const openCreateProduct = () => {
    editingProductId.value = null;
    productForm.reset();
    productForm.file_source = 'external';
    productForm.file_format = 'PPTX';
    productForm.max_downloads = 5;
    productForm.is_active = true;
    productForm.is_featured = false;
    showProductForm.value = true;
};

const openEditProduct = (p) => {
    editingProductId.value = p.id;
    productForm.category_id = p.category_id ? String(p.category_id) : '';
    productForm.title_ar = p.title_ar || '';
    productForm.title_en = p.title_en || '';
    productForm.summary_ar = p.summary_ar || '';
    productForm.summary_en = p.summary_en || '';
    productForm.description_ar = p.description_ar || '';
    productForm.description_en = p.description_en || '';
    productForm.price = p.price;
    productForm.compare_at_price = p.compare_at_price || '';
    productForm.cover_image_url = p.cover_image_url || '';
    productForm.preview_url = p.preview_url || '';
    productForm.file_source = p.file_source || 'external';
    productForm.file_url = p.file_url || '';
    productForm.file_upload = null;
    productForm.file_format = p.file_format || 'PPTX';
    productForm.max_downloads = p.max_downloads || 5;
    productForm.is_active = Boolean(p.is_active);
    productForm.is_featured = Boolean(p.is_featured);
    productForm.sort_order = p.sort_order || 0;
    showProductForm.value = true;
};

const saveProduct = async () => {
    r2Error.value = '';
    r2Progress.value = null;

    let fileToSend = productForm.file_upload;
    let r2Key = '';
    let r2Name = '';

    if (productForm.file_source === 'upload' && fileToSend) {
        try {
            r2Uploading.value = true;
            const res = await uploadDirectToR2(fileToSend, 'store-products', (p) => {
                r2Progress.value = p;
            });
            if (res.usedR2) {
                r2Key = res.key;
                r2Name = res.filename;
                fileToSend = null;
            }
        } catch {
            r2Uploading.value = false;
            r2Progress.value = null;
            r2Error.value =
                locale.value === 'ar'
                    ? 'تعذر الرفع المباشر إلى Cloudflare R2. تأكد من إضافة سياسة CORS في إعدادات الباكت ثم أعد المحاولة.'
                    : 'Direct upload to Cloudflare R2 failed. Please verify the bucket CORS policy and try again.';
            return;
        } finally {
            r2Uploading.value = false;
        }
    }

    if (editingProductId.value) {
        productForm
            .transform((data) => ({
                ...data,
                file_upload: fileToSend,
                r2_file_key: r2Key,
                r2_file_name: r2Name,
                _method: 'put',
            }))
            .post(`/store-management/products/${editingProductId.value}`, {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    showProductForm.value = false;
                    editingProductId.value = null;
                    r2Progress.value = null;
                },
            });
    } else {
        productForm
            .transform((data) => ({
                ...data,
                file_upload: fileToSend,
                r2_file_key: r2Key,
                r2_file_name: r2Name,
            }))
            .post('/store-management/products', {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    productForm.reset();
                    showProductForm.value = false;
                    r2Progress.value = null;
                },
            });
    }
};

const toggleProduct = (p) => {
    router.patch(`/store-management/products/${p.id}/toggle`, {}, { preserveScroll: true });
};

const deleteProduct = (p) => {
    const msg = locale.value === 'ar'
        ? `هل أنت متأكد من حذف المنتج «${p.title_ar}» نهائياً؟`
        : `Permanently delete "${p.title_en || p.title_ar}"?`;
    if (window.confirm(msg)) {
        router.delete(`/store-management/products/${p.id}`, { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'منتجات المتجر' : 'Store Products'" />

    <AppLayout
        :title="locale === 'ar' ? 'منتجات المتجر' : 'Store Products'"
        :intro="locale === 'ar' ? 'ما يُباع منفردًا دون اشتراك.' : 'What is sold on its own, without a plan.'"
    >
        <template #actions>
            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                <a href="/store" target="_blank" rel="noopener noreferrer" class="flex-1 sm:flex-initial">
                    <AppButton variant="secondary" size="sm" class="w-full sm:w-auto min-h-[42px] sm:min-h-0">
                        <ExternalLink class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                        <span>{{ locale === 'ar' ? 'عرض المتجر' : 'View Store' }}</span>
                    </AppButton>
                </a>
                <Link href="/store-orders" class="flex-1 sm:flex-initial">
                    <AppButton variant="secondary" size="sm" class="w-full sm:w-auto min-h-[42px] sm:min-h-0">
                        <span>{{ locale === 'ar' ? 'طلبات المتجر' : 'Orders' }}</span>
                    </AppButton>
                </Link>
                <AppButton data-tour="add" variant="primary" size="sm" class="w-full sm:w-auto min-h-[42px] sm:min-h-0" @click="openCreateProduct">
                    <Plus class="w-3.5 h-3.5 shrink-0" :stroke-width="2" />
                    <span>{{ locale === 'ar' ? 'إضافة منتج جديد' : 'Add Product' }}</span>
                </AppButton>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Categories Card -->
            <AppCard data-tour="categories" :title="locale === 'ar' ? 'تصنيفات المتجر' : 'Store Categories'">
                <div class="space-y-4">
                    <form class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end" @submit.prevent="addCategory">
                        <div class="sm:col-span-5">
                            <AppInput v-model="categoryForm.name_ar" dir="rtl" placeholder="مثال: عروض تقديمية" :label="locale === 'ar' ? 'اسم التصنيف (عربي)' : 'Category Name (AR)'" :error="categoryForm.errors.name_ar" required />
                        </div>
                        <div class="sm:col-span-5">
                            <AppInput v-model="categoryForm.name_en" dir="ltr" placeholder="e.g. Presentations" :label="locale === 'ar' ? 'اسم التصنيف (إنجليزي)' : 'Category Name (EN)'" :error="categoryForm.errors.name_en" />
                        </div>
                        <div class="sm:col-span-2">
                            <AppButton type="submit" variant="primary" class="w-full min-h-[44px]" :disabled="categoryForm.processing">
                                <FolderPlus class="w-4 h-4 shrink-0" :stroke-width="1.75" />
                                <span>{{ locale === 'ar' ? 'إضافة' : 'Add' }}</span>
                            </AppButton>
                        </div>
                    </form>

                    <div v-if="categories.length" class="flex flex-wrap gap-2 pt-2 border-t border-border-subtle">
                        <div
                            v-for="cat in categories"
                            :key="cat.id"
                            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-[5px] bg-canvas border border-border text-sm"
                        >
                            <span class="font-medium text-ink">{{ locale === 'ar' ? cat.name_ar : (cat.name_en || cat.name_ar) }}</span>
                            <span class="text-xs text-ink-muted tabular-nums">({{ cat.products_count ?? 0 }})</span>
                            <button
                                type="button"
                                @click="deleteCategory(cat)"
                                class="text-danger hover:opacity-80 cursor-pointer p-0.5 max-sm:w-9 max-sm:h-9 max-sm:-my-1 max-sm:-me-2.5 inline-flex items-center justify-center"
                                :title="locale === 'ar' ? 'حذف التصنيف' : 'Delete'"
                            >
                                <Trash2 class="w-3.5 h-3.5" :stroke-width="1.75" />
                            </button>
                        </div>
                    </div>
                </div>
            </AppCard>

            <!-- Add / Edit Product Form -->
            <AppCard
                v-if="showProductForm"
                data-tour="form"
                :title="editingProductId ? (locale === 'ar' ? 'تعديل منتج' : 'Edit Product') : (locale === 'ar' ? 'إضافة منتج جديد للمتجر' : 'Add New Store Product')"
            >
                <form class="space-y-4" @submit.prevent="saveProduct">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <AppInput v-model="productForm.title_ar" dir="rtl" placeholder="مثال: حقيبة بايثون للمبتدئين" :label="locale === 'ar' ? 'اسم المنتج (عربي) *' : 'Title (AR) *'" :error="productForm.errors.title_ar" required />
                        <AppInput v-model="productForm.title_en" dir="ltr" placeholder="e.g. Python starter pack" :label="locale === 'ar' ? 'اسم المنتج (إنجليزي)' : 'Title (EN)'" :error="productForm.errors.title_en" />

                        <AppSelect
                            v-model="productForm.category_id"
                            add="category"
                            :label="locale === 'ar' ? 'التصنيف' : 'Category'"
                            :options="[
                                { value: '', label: locale === 'ar' ? '— بدون تصنيف —' : '— No Category —' },
                                ...categories.map((c) => ({ value: String(c.id), label: locale === 'ar' ? c.name_ar : (c.name_en || c.name_ar) })),
                            ]"
                            :error="productForm.errors.category_id"
                        />

                        <AppInput v-model="productForm.file_format" dir="ltr" :label="locale === 'ar' ? 'صيغة الملف (مثال: PPTX / PDF / ZIP)' : 'File Format (PPTX / PDF / ZIP)'" placeholder="PPTX" :error="productForm.errors.file_format" />

                        <AppInput v-model="productForm.price" type="number" step="0.01" dir="ltr" placeholder="49" :label="locale === 'ar' ? 'السعر (ريال سعودي) *' : 'Price (SAR) *'" :error="productForm.errors.price" required />
                        <AppInput v-model="productForm.compare_at_price" type="number" step="0.01" dir="ltr" placeholder="79" :label="locale === 'ar' ? 'السعر قبل الخصم (اختياري)' : 'Compare-at Price (optional)'" :error="productForm.errors.compare_at_price" />

                        <AppInput v-model="productForm.summary_ar" dir="rtl" placeholder="مثال: عروض وأوراق عمل لوحدة البرمجة" :label="locale === 'ar' ? 'وصف مختصر (عربي)' : 'Short Summary (AR)'" :error="productForm.errors.summary_ar" />
                        <AppInput v-model="productForm.summary_en" dir="ltr" placeholder="e.g. Slides and worksheets" :label="locale === 'ar' ? 'وصف مختصر (إنجليزي)' : 'Short Summary (EN)'" :error="productForm.errors.summary_en" />

                        <AppTextarea v-model="productForm.description_ar" dir="rtl" :rows="4" placeholder="مثال: 5 عروض تقديمية و10 أوراق عمل واختبار مع نموذج الإجابة" :label="locale === 'ar' ? 'التفاصيل والمحتويات (عربي)' : 'Full Description (AR)'" :error="productForm.errors.description_ar" />
                        <AppTextarea v-model="productForm.description_en" dir="ltr" :rows="4" placeholder="e.g. 5 presentations, 10 worksheets and an exam with its key" :label="locale === 'ar' ? 'التفاصيل والمحتويات (إنجليزي)' : 'Full Description (EN)'" :error="productForm.errors.description_en" />

                        <AppInput v-model="productForm.cover_image_url" type="url" dir="ltr" :label="locale === 'ar' ? 'رابط صورة الغلاف (اختياري)' : 'Cover Image URL (optional)'" placeholder="https://..." :error="productForm.errors.cover_image_url" />
                        <AppInput v-model="productForm.preview_url" type="url" dir="ltr" :label="locale === 'ar' ? 'رابط معاينة عينة مجانية (اختياري)' : 'Free Preview URL (optional)'" placeholder="https://..." :error="productForm.errors.preview_url" />
                    </div>

                    <!-- Dual File Source: External URL OR Direct Upload -->
                    <div class="p-4 rounded-[5px] bg-canvas border border-border space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-sm font-semibold text-primary-dark">
                                {{ locale === 'ar' ? 'طريقة تسليم الملف الرقمي للمشتري بعد الدفع' : 'Digital File Delivery Method' }}
                            </span>
                            <AppBadge :variant="hasCloudStorage ? 'success' : 'accent'">
                                {{ hasCloudStorage ? (locale === 'ar' ? 'التخزين السحابي R2/S3 متصل' : 'R2/S3 Connected') : (locale === 'ar' ? 'وضع الرابط الخارجي / المحلي' : 'External / Local Mode') }}
                            </AppBadge>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <button
                                type="button"
                                @click="productForm.file_source = 'external'"
                                :class="[
                                    'min-h-[46px] px-4 rounded-[5px] border text-sm font-medium inline-flex items-center justify-center gap-2 transition cursor-pointer',
                                    productForm.file_source === 'external'
                                        ? 'bg-primary text-white border-primary'
                                        : 'bg-surface text-ink-secondary border-border hover:bg-surface-subtle',
                                ]"
                            >
                                <Link2 class="w-4 h-4 shrink-0" :stroke-width="1.8" />
                                <span>{{ locale === 'ar' ? 'رابط ملف خارجي آمن (Drive / R2)' : 'External File URL' }}</span>
                            </button>

                            <button
                                type="button"
                                @click="productForm.file_source = 'upload'"
                                :class="[
                                    'min-h-[46px] px-4 rounded-[5px] border text-sm font-medium inline-flex items-center justify-center gap-2 transition cursor-pointer',
                                    productForm.file_source === 'upload'
                                        ? 'bg-primary text-white border-primary'
                                        : 'bg-surface text-ink-secondary border-border hover:bg-surface-subtle',
                                ]"
                            >
                                <Upload class="w-4 h-4 shrink-0" :stroke-width="1.8" />
                                <span>{{ locale === 'ar' ? 'رفع ملف مباشر (PPTX / PDF / ZIP)' : 'Direct File Upload' }}</span>
                            </button>
                        </div>

                        <div v-if="productForm.file_source === 'external'">
                            <AppInput
                                v-model="productForm.file_url"
                                type="url"
                                dir="ltr"
                                :label="locale === 'ar' ? 'رابط تحميل الملف (مخفي عن الزوار ويُسلَّم فقط بعد الدفع) *' : 'Protected File URL *'"
                                placeholder="https://..."
                                :error="productForm.errors.file_url"
                            />
                        </div>

                        <div v-else class="space-y-2">
                            <AppAlert v-if="!hasCloudStorage" variant="warning">
                                {{
                                    locale === 'ar'
                                        ? 'ملاحظة لاستضافة Vercel: لحفظ الملفات المرفوعة بشكل دائم على السيرفر المباشر، أضف متغيرات Cloudflare R2 / S3 في إعدادات Vercel، أو استخدم «رابط ملف خارجي» حالياً.'
                                        : 'Vercel note: configure Cloudflare R2 / S3 environment variables for permanent direct uploads, or use External File URL.'
                                }}
                            </AppAlert>
                            <label class="block text-sm font-medium text-ink">
                                {{ locale === 'ar' ? 'اختر ملف العرض (حتى 50MB: PPTX, PDF, ZIP, DOCX)' : 'Upload Presentation File (up to 50MB)' }}
                            </label>
                            <input
                                type="file"
                                accept=".pptx,.ppt,.pdf,.zip,.rar,.docx,.doc,.xlsx,.xls"
                                @change="productForm.file_upload = $event.target.files?.[0] || null"
                                class="w-full min-h-[44px] rounded-[5px] border border-border bg-surface px-3 py-2 text-sm text-ink file:me-3 file:rounded-[5px] file:border-0 file:bg-primary-soft file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-primary-dark"
                            />
                            <p v-if="productForm.errors.file_upload" class="text-xs text-danger">{{ productForm.errors.file_upload }}</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-border-subtle items-end">
                            <AppInput v-model="productForm.max_downloads" type="number" min="1" max="100" dir="ltr" placeholder="5" :label="locale === 'ar' ? 'الحد الأقصى للتحميلات لكل طلب' : 'Max Downloads / Order'" :error="productForm.errors.max_downloads" />

                            <label class="flex items-center gap-2.5 min-h-[44px] px-3 rounded-[5px] border border-border bg-surface text-sm cursor-pointer">
                                <input v-model="productForm.is_active" type="checkbox" class="w-4 h-4 rounded-[4px] border-border text-primary" />
                                <span>{{ locale === 'ar' ? 'ظاهر في المتجر' : 'Visible in Store' }}</span>
                            </label>

                            <label class="flex items-center gap-2.5 min-h-[44px] px-3 rounded-[5px] border border-border bg-surface text-sm cursor-pointer">
                                <input v-model="productForm.is_featured" type="checkbox" class="w-4 h-4 rounded-[4px] border-border text-primary" />
                                <span>{{ locale === 'ar' ? 'تمييز العرض' : 'Featured' }}</span>
                            </label>
                        </div>
                    </div>

                    <p v-if="r2Error" class="text-xs text-danger font-medium">{{ r2Error }}</p>

                    <UploadProgressBar
                        :processing="r2Uploading || productForm.processing"
                        :progress="r2Progress || productForm.progress"
                    />

                    <div class="flex flex-wrap items-center gap-2.5 pt-2">
                        <AppButton type="submit" variant="primary" class="min-h-[44px]" :disabled="r2Uploading || productForm.processing">
                            {{
                                (r2Uploading || productForm.processing) && (r2Progress || productForm.progress)
                                    ? (locale === 'ar' ? `جاري الرفع ${Math.round((r2Progress || productForm.progress).percentage || 0)}%` : `Uploading ${Math.round((r2Progress || productForm.progress).percentage || 0)}%`)
                                    : (productForm.processing ? (locale === 'ar' ? 'جاري الحفظ...' : 'Saving...') : (locale === 'ar' ? 'حفظ المنتج' : 'Save Product'))
                            }}
                        </AppButton>
                        <AppButton type="button" variant="secondary" class="min-h-[44px]" @click="showProductForm = false">
                            {{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}
                        </AppButton>
                    </div>
                </form>
            </AppCard>

            <!-- Products List -->
            <div v-if="products.length" class="space-y-3">
                <div
                    v-for="p in products" data-tour="row"
                    :key="p.id"
                    class="bg-surface border border-border rounded-[5px] p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4"
                >
                    <div class="space-y-1.5 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-base font-bold text-primary-dark">{{ locale === 'ar' ? p.title_ar : (p.title_en || p.title_ar) }}</h3>
                            <AppBadge :variant="p.is_active ? 'success' : 'neutral'">
                                {{ p.is_active ? (locale === 'ar' ? 'ظاهر' : 'Active') : (locale === 'ar' ? 'مخفي' : 'Hidden') }}
                            </AppBadge>
                            <AppBadge v-if="p.category" variant="primary">
                                {{ locale === 'ar' ? p.category.name_ar : (p.category.name_en || p.category.name_ar) }}
                            </AppBadge>
                            <AppBadge variant="accent">
                                {{ p.file_source === 'upload' ? (locale === 'ar' ? 'ملف مرفوع' : 'Uploaded') : (locale === 'ar' ? 'رابط خارجي' : 'External URL') }}
                            </AppBadge>
                        </div>

                        <p class="text-xs sm:text-sm text-ink-secondary">
                            <span class="font-bold text-ink tabular-nums">{{ p.price }} {{ p.currency }}</span>
                            <span class="mx-2 text-ink-muted">•</span>
                            <span>{{ locale === 'ar' ? `المبيعات: ${p.sales_count}` : `Sales: ${p.sales_count}` }}</span>
                            <span class="mx-2 text-ink-muted">•</span>
                            <span>{{ locale === 'ar' ? `حد التحميل: ${p.max_downloads}` : `Max downloads: ${p.max_downloads}` }}</span>
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <a :href="`/store/${p.slug}`" target="_blank" rel="noopener noreferrer">
                            <AppButton variant="secondary" size="sm" class="min-h-[40px]">
                                <ExternalLink class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                                <span>{{ locale === 'ar' ? 'معاينة' : 'View' }}</span>
                            </AppButton>
                        </a>
                        <AppButton variant="secondary" size="sm" class="min-h-[40px]" @click="openEditProduct(p)">
                            <Pencil class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                            <span>{{ locale === 'ar' ? 'تعديل' : 'Edit' }}</span>
                        </AppButton>
                        <AppButton variant="soft" size="sm" class="min-h-[40px]" @click="toggleProduct(p)">
                            <EyeOff v-if="p.is_active" class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                            <Eye v-else class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                            <span>{{ p.is_active ? (locale === 'ar' ? 'إخفاء' : 'Hide') : (locale === 'ar' ? 'إظهار' : 'Show') }}</span>
                        </AppButton>
                        <AppButton variant="danger" size="sm" class="min-h-[40px]" @click="deleteProduct(p)">
                            <Trash2 class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                            <span>{{ locale === 'ar' ? 'حذف' : 'Delete' }}</span>
                        </AppButton>
                    </div>
                </div>
            </div>

            <div v-else class="bg-surface border border-border rounded-[5px] p-10 text-center space-y-3">
                <ShoppingBag class="w-8 h-8 text-ink-muted mx-auto" :stroke-width="1.5" />
                <p class="text-sm font-medium text-ink">
                    {{ locale === 'ar' ? 'لا توجد منتجات في المتجر بعد.' : 'No products in the store yet.' }}
                </p>
                <AppButton variant="primary" @click="openCreateProduct">
                    <Plus class="w-4 h-4 shrink-0" :stroke-width="2" />
                    <span>{{ locale === 'ar' ? 'إضافة أول منتج' : 'Add First Product' }}</span>
                </AppButton>
            </div>
        </div>
    </AppLayout>
</template>
