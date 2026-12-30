<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ExternalLink, Eye, EyeOff, Pencil, Plus, ShoppingBag, Trash2 } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppAlert from '../../Components/UI/AppAlert.vue';
import ActionBar from '../../Components/UI/ActionBar.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import FormCard from '../../Components/Form/FormCard.vue';
import FormSection from '../../Components/Form/FormSection.vue';
import FormField from '../../Components/Form/FormField.vue';
import FormCheck from '../../Components/Form/FormCheck.vue';
import FormChoice from '../../Components/Form/FormChoice.vue';
import FormFile from '../../Components/Form/FormFile.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppSelect from '../../Components/UI/AppSelect.vue';
import AppTextarea from '../../Components/UI/AppTextarea.vue';
import UploadProgressBar from '../../Components/UI/UploadProgressBar.vue';
import { uploadDirectToR2 } from '../../utils/r2DirectUpload';
import { formatName } from '../../utils/fileFormats';

const props = defineProps({
    categories: { type: Array, default: () => [] },
    products: { type: Array, default: () => [] },
    hasCloudStorage: Boolean,
    // False until the database is updated from the site
    canAddSecondCopy: Boolean,
});

const { locale, t } = useNames();

const showProductForm = ref(false);
const editingProductId = ref(null);
// Names of the files already saved
const savedFiles = ref(['', '']);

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
    file_format: 'PPTX',
    has_second: false,
    second_source: 'external',
    second_url: '',
    second_upload: null,
    second_format: 'PDF',
    max_downloads: 5,
    is_active: true,
    is_featured: false,
    sort_order: 0,
});

const r2Uploading = ref(false);
const r2Progress = ref(null);
const r2Error = ref('');
const saving = computed(() => r2Uploading.value || productForm.processing);
const sent = computed(() => r2Progress.value || productForm.progress);

const openCreateProduct = () => {
    editingProductId.value = null;
    productForm.reset();
    savedFiles.value = ['', ''];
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
    const second = p.second_file;
    productForm.has_second = Boolean(second);
    productForm.second_source = second?.path ? 'upload' : 'external';
    productForm.second_url = second?.url || '';
    productForm.second_upload = null;
    productForm.second_format = second?.format || 'PDF';
    savedFiles.value = [(p.file_path && p.file_name) || '', second?.name || ''];
    productForm.max_downloads = p.max_downloads || 5;
    productForm.is_active = Boolean(p.is_active);
    productForm.is_featured = Boolean(p.is_featured);
    productForm.sort_order = p.sort_order || 0;
    showProductForm.value = true;
};

// Sends a chosen file straight to the cloud, or leaves it in the form where there is none
const sendFile = async (file) => {
    if (!file) return { file: null, key: '', name: '' };
    const res = await uploadDirectToR2(file, 'store-products', (p) => {
        r2Progress.value = p;
    });
    return res.usedR2 ? { file: null, key: res.key, name: res.filename } : { file, key: '', name: '' };
};

const saveProduct = async () => {
    r2Error.value = '';
    r2Progress.value = null;
    let first;
    let second;
    try {
        r2Uploading.value = true;
        first = await sendFile(productForm.file_source === 'upload' && productForm.file_upload);
        second = await sendFile(productForm.has_second && productForm.second_source === 'upload' && productForm.second_upload);
    } catch {
        r2Progress.value = null;
        r2Error.value = t('تعذّر رفع الملف. حاول مرة أخرى، أو استخدم رابطًا.', 'The file could not be uploaded. Try again, or use a link.');
        return;
    } finally {
        r2Uploading.value = false;
    }

    const id = editingProductId.value;
    productForm
        .transform((data) => ({
            ...data,
            file_upload: first.file,
            r2_file_key: first.key,
            r2_file_name: first.name,
            second_upload: second.file,
            second_r2_key: second.key,
            second_r2_name: second.name,
            ...(id ? { _method: 'put' } : {}),
        }))
        .post(id ? `/store-management/products/${id}` : '/store-management/products', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                productForm.reset();
                showProductForm.value = false;
                editingProductId.value = null;
                r2Progress.value = null;
            },
        });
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
                    <AppButton variant="secondary" class="w-full sm:w-auto">
                        <ExternalLink class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                        <span>{{ locale === 'ar' ? 'عرض المتجر' : 'View Store' }}</span>
                    </AppButton>
                </a>
                <Link href="/store-orders" class="flex-1 sm:flex-initial">
                    <AppButton variant="secondary" class="w-full sm:w-auto">
                        <span>{{ locale === 'ar' ? 'طلبات المتجر' : 'Orders' }}</span>
                    </AppButton>
                </Link>
                <AppButton data-tour="add" :variant="showProductForm ? 'secondary' : 'primary'" :aria-expanded="showProductForm" @click="showProductForm ? (showProductForm = false) : openCreateProduct()">{{ showProductForm ? t('إغلاق', 'Close') : t('+ إضافة منتج', '+ Add product') }}</AppButton>
            </div>
        </template>

        <div class="space-y-6">
            <FormCard data-tour="categories" :title="t('التصنيفات', 'Categories')" :submit="t('إضافة التصنيف', 'Add category')" :busy="categoryForm.processing" @submit="addCategory">
                <FormSection v-if="categories.length">
                    <div class="wide flex flex-wrap gap-2">
                        <div v-for="cat in categories" :key="cat.id" class="inline-flex items-center gap-2 min-h-[40px] ps-3 rounded-[5px] bg-surface-subtle border border-border text-sm">
                            <span class="font-medium text-ink">{{ locale === 'ar' ? cat.name_ar : (cat.name_en || cat.name_ar) }}</span>
                            <span class="text-xs text-ink-muted tabular-nums">{{ cat.products_count ?? 0 }}</span>
                            <button type="button" class="w-10 h-10 inline-flex items-center justify-center text-danger hover:opacity-80 cursor-pointer" :aria-label="t(`حذف ${cat.name_ar}`, `Delete ${cat.name_en || cat.name_ar}`)" @click="deleteCategory(cat)">
                                <Trash2 class="w-3.5 h-3.5" :stroke-width="1.75" />
                            </button>
                        </div>
                    </div>
                </FormSection>
                <FormSection>
                    <AppInput v-model="categoryForm.name_ar" class="wide" dir="rtl" :label="t('تصنيف جديد', 'New category')" placeholder="مثال: عروض تقديمية" :error="categoryForm.errors.name_ar" required />
                </FormSection>
            </FormCard>

            <!-- Add / Edit Product Form -->
            <FormCard
                v-if="showProductForm"
                :key="editingProductId || 'new'"
                data-tour="form"
                :title="editingProductId ? t('تعديل المنتج', 'Edit product') : t('منتج جديد', 'New product')"
                :submit="t('حفظ المنتج', 'Save product')"
                :busy="saving"
                :busy-text="sent ? t(`جارٍ الرفع ${Math.round(sent.percentage || 0)}%`, `Uploading ${Math.round(sent.percentage || 0)}%`) : ''"
                :error="r2Error"
                @submit="saveProduct"
                @cancel="showProductForm = false"
            >
                <FormSection :title="t('المنتج', 'Product')">
                    <AppInput v-model="productForm.title_ar" class="wide" dir="rtl" :label="t('الاسم', 'Name')" placeholder="مثال: حقيبة بايثون للمبتدئين" :error="productForm.errors.title_ar" required />
                    <AppInput v-model="productForm.summary_ar" class="wide" dir="rtl" :label="t('وصف مختصر', 'Short description')" placeholder="مثال: عروض وأوراق عمل لوحدة البرمجة" :error="productForm.errors.summary_ar" />
                    <AppTextarea v-model="productForm.description_ar" class="wide" dir="rtl" :rows="3" :label="t('ماذا يحتوي؟', 'What is inside?')" placeholder="مثال: 5 عروض تقديمية و10 أوراق عمل واختبار مع نموذج الإجابة" :error="productForm.errors.description_ar" />
                    <AppSelect
                        v-model="productForm.category_id"
                        add="category"
                        :label="t('التصنيف', 'Category')"
                        :options="[
                            { value: '', label: t('بلا تصنيف', 'No category') },
                            ...categories.map((c) => ({ value: String(c.id), label: locale === 'ar' ? c.name_ar : (c.name_en || c.name_ar) })),
                        ]"
                        class="wide"
                        :error="productForm.errors.category_id"
                    />
                </FormSection>

                <FormSection :title="t('السعر', 'Price')">
                    <AppInput v-model="productForm.price" type="number" step="0.01" min="0" dir="ltr" placeholder="49" :label="t('السعر (ر.س)', 'Price (SAR)')" :error="productForm.errors.price" required />
                    <AppInput v-model="productForm.compare_at_price" type="number" step="0.01" min="0" dir="ltr" placeholder="79" :label="t('قبل الخصم (ر.س)', 'Before discount (SAR)')" :error="productForm.errors.compare_at_price" />
                </FormSection>

                <FormSection :title="t('الملف', 'File')" :note="t('لا يصل إلا لمن دفع.', 'Only buyers get it.')">
                    <FormField class="wide" :error="productForm.errors.file_source">
                        <FormChoice v-model="productForm.file_source" :label="t('الملف', 'File')" :options="[['upload', t('رفع ملف', 'Upload')], ['external', t('رابط', 'Link')]]" />
                    </FormField>
                    <template v-if="productForm.file_source === 'external'">
                        <AppInput v-model="productForm.file_url" class="wide" type="url" dir="ltr" :label="t('رابط الملف', 'File link')" placeholder="https://..." :error="productForm.errors.file_url" />
                        <AppInput v-model="productForm.file_format" dir="ltr" :label="t('نوع الملف', 'File type')" placeholder="PPTX" :error="productForm.errors.file_format" />
                    </template>
                    <template v-else>
                        <AppAlert v-if="!hasCloudStorage" class="wide" variant="warning">{{ t('حفظ الملفات المرفوعة غير مفعّل على الموقع بعد. استخدم الرابط الآن.', 'Uploads are not kept on this site yet. Use a link for now.') }}</AppAlert>
                        <FormFile class="wide" :label="t('الملف', 'File')" accept=".pptx,.ppt,.pdf,.zip,.rar,.docx,.doc,.xlsx,.xls" :current="savedFiles[0]" :hint="t('PowerPoint أو PDF أو Word أو Excel أو ZIP، حتى 50 ميجابايت.', 'PowerPoint, PDF, Word, Excel or ZIP, up to 50 MB.')" :error="productForm.errors.file_upload" @choose="productForm.file_upload = $event" />
                    </template>
                    <AppInput v-model="productForm.max_downloads" type="number" min="1" max="100" dir="ltr" placeholder="5" :label="t('مرات التحميل لكل طلب', 'Downloads per order')" :hint="productForm.has_second ? t('تُحسب النسختان معًا.', 'Both copies count.') : ''" :error="productForm.errors.max_downloads" />
                </FormSection>

                <FormSection v-if="canAddSecondCopy" :title="t('نسخة ثانية', 'Second copy')" optional>
                    <FormCheck v-model="productForm.has_second" class="wide" :label="t('أضف نسخة ثانية من الملف', 'Add a second copy')" :hint="t('مثل: PowerPoint للتعديل وPDF للطباعة. يحمّلهما المشتري بالسعر نفسه.', 'Such as PowerPoint to edit and PDF to print. The buyer gets both for the same price.')" />
                    <template v-if="productForm.has_second">
                        <FormField class="wide" :error="productForm.errors.second_source">
                            <FormChoice v-model="productForm.second_source" :label="t('النسخة الثانية', 'Second copy')" :options="[['upload', t('رفع ملف', 'Upload')], ['external', t('رابط', 'Link')]]" />
                        </FormField>
                        <template v-if="productForm.second_source === 'external'">
                            <AppInput v-model="productForm.second_url" class="wide" type="url" dir="ltr" :label="t('رابط النسخة الثانية', 'Second copy link')" placeholder="https://..." :error="productForm.errors.second_url" />
                            <AppInput v-model="productForm.second_format" dir="ltr" :label="t('نوع النسخة الثانية', 'Second copy type')" placeholder="PDF" :error="productForm.errors.second_format" />
                        </template>
                        <FormFile v-else class="wide" :label="t('ملف النسخة الثانية', 'Second copy file')" accept=".pptx,.ppt,.pdf,.zip,.rar,.docx,.doc,.xlsx,.xls" :current="savedFiles[1]" :hint="t('PowerPoint أو PDF أو Word أو Excel أو ZIP، حتى 50 ميجابايت.', 'PowerPoint, PDF, Word, Excel or ZIP, up to 50 MB.')" :error="productForm.errors.second_upload" @choose="productForm.second_upload = $event" />
                    </template>
                </FormSection>

                <FormSection :title="t('الصور والمعاينة', 'Images')" optional>
                    <AppInput v-model="productForm.cover_image_url" type="url" dir="ltr" :label="t('رابط صورة الغلاف', 'Cover image link')" placeholder="https://..." :error="productForm.errors.cover_image_url" />
                    <AppInput v-model="productForm.preview_url" type="url" dir="ltr" :label="t('رابط عينة مجانية', 'Free sample link')" placeholder="https://..." :error="productForm.errors.preview_url" />
                </FormSection>

                <FormSection :title="t('الظهور', 'Visibility')">
                    <FormCheck v-model="productForm.is_active" :label="t('ظاهر في المتجر', 'Shown in the store')" />
                    <FormCheck v-model="productForm.is_featured" :label="t('منتج مميز', 'Featured')" />
                </FormSection>

                <template #status>
                    <UploadProgressBar :processing="saving" :progress="sent" />
                </template>
            </FormCard>

            <!-- Products List -->
            <div v-if="products.length" class="space-y-3">
                <div
                    v-for="p in products" data-tour="row"
                    :key="p.id"
                    class="bg-surface border border-border rounded-[5px] p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4"
                >
                    <div class="flex-1 space-y-1.5 min-w-0">
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="text-base font-bold text-primary-dark">{{ locale === 'ar' ? p.title_ar : (p.title_en || p.title_ar) }}</h3>
                            <AppBadge class="shrink-0" :variant="p.is_active ? 'success' : 'neutral'">
                                {{ p.is_active ? (locale === 'ar' ? 'ظاهر' : 'Active') : (locale === 'ar' ? 'مخفي' : 'Hidden') }}
                            </AppBadge>
                        </div>
                        <p class="text-xs text-ink-secondary">{{ [p.category && (locale === 'ar' ? p.category.name_ar : (p.category.name_en || p.category.name_ar)), p.file_source === 'upload' ? (locale === 'ar' ? 'ملف مرفوع' : 'Uploaded') : (locale === 'ar' ? 'رابط خارجي' : 'External URL'), p.formats.map(formatName).join(' + ')].filter(Boolean).join(' · ') }}</p>

                        <p class="text-xs sm:text-sm text-ink-secondary">
                            <span class="font-bold text-ink tabular-nums">{{ p.price }} ر.س</span>
                            <span class="mx-2 text-ink-muted">•</span>
                            <span>{{ locale === 'ar' ? `المبيعات: ${p.sales_count}` : `Sales: ${p.sales_count}` }}</span>
                            <span class="mx-2 text-ink-muted">•</span>
                            <span>{{ locale === 'ar' ? `حد التحميل: ${p.max_downloads}` : `Max downloads: ${p.max_downloads}` }}</span>
                        </p>
                    </div>

                    <ActionBar class="shrink-0">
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
                    </ActionBar>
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
