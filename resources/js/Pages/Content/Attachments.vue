<script setup>
import { computed, reactive } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Download, ExternalLink, FileText, Trash2 } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import AppLayout from '../../Layouts/AppLayout.vue';
import FileTypeIcon from '../../Components/Content/FileTypeIcon.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import ActionBar from '../../Components/UI/ActionBar.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import SearchBox from '../../Components/UI/SearchBox.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import AppPagination from '../../Components/UI/AppPagination.vue';

const props = defineProps({
    attachments: Object,
    grades: { type: Array, default: () => [] },
    // Extensions the browser can show; the rest are only downloaded
    viewable: { type: Array, default: () => [] },
    filters: Object,
});

const page = usePage();
const { locale, t, nameOf } = useNames();
const canDelete = computed(() => (page.props.auth?.user?.permissions || []).includes('content.delete'));
const hasActiveFilters = computed(() => Boolean((props.filters?.search || '').trim() || props.filters?.ext || props.filters?.grade));

const filterForm = reactive({
    search: props.filters?.search || '',
    ext: props.filters?.ext || '',
    grade: props.filters?.grade || '',
});

const applyFilters = () => {
    router.get('/content/attachments', filterForm, { preserveState: true, replace: true });
};

const clearFilters = () => {
    filterForm.search = '';
    filterForm.ext = '';
    filterForm.grade = '';
    router.get('/content/attachments', {}, { preserveState: true, replace: true });
};

const destroy = (att) => {
    const id = typeof att === 'object' ? att.id : att;
    const name = typeof att === 'object' ? att.original_name : `#${id}`;
    const msg =
        locale.value === 'ar'
            ? `تحذير: هل تريد حذف الملف «${name}» نهائياً؟`
            : `Warning: Permanently delete attachment "${name}"?`;
    if (confirm(msg)) {
        router.delete(`/content/attachments/${id}`, { preserveScroll: true });
    }
};

// Where the file is, after its grade: subject, semester, service
const place = (item) => [item?.subject, item?.semester, item?.content_type].map(nameOf).filter(Boolean).join(' · ');

const formatSize = (bytes) => {
    if (!bytes) return '0 KB';
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'كل الملفات' : 'All Files'" />

    <AppLayout
        :title="locale === 'ar' ? 'كل الملفات' : 'All Files'"
        :intro="locale === 'ar' ? 'كل ملف مرفوع في الموقع وأين يظهر.' : 'Every uploaded file and where it appears.'"
    >
        <template #toolbar>
            <SearchBox v-model="filterForm.search" class="w-full" :label="t('ابحث في الملفات', 'Search files')" :placeholder="t('اسم الملف، مثال: بايثون', 'File name, e.g. Python')" @search="applyFilters" />
            <form @submit.prevent="applyFilters" class="w-full flex flex-col sm:flex-row gap-2.5 [&_label]:sr-only sm:[&>*]:min-w-44">
                <div class="space-y-1.5">
                    <label for="attachments-grade" class="block text-sm font-medium text-ink">{{ t('الصف', 'Grade') }}</label>
                    <select id="attachments-grade" v-model="filterForm.grade" class="w-full min-h-[42px] rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/15" @change="applyFilters">
                        <option value="">{{ t('كل الصفوف', 'All grades') }}</option>
                        <option v-for="grade in grades" :key="grade.id" :value="String(grade.id)">{{ nameOf(grade) }}</option>
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label for="attachments-ext" class="block text-sm font-medium text-ink">
                        {{ locale === 'ar' ? 'صيغة الملف' : 'File Format' }}
                    </label>
                    <select
                        id="attachments-ext"
                        v-model="filterForm.ext"
                        @change="applyFilters"
                        class="w-full min-h-[42px] rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/15"
                    >
                        <option value="">{{ locale === 'ar' ? 'كل الصيغ' : 'All Formats' }}</option>
                        <option value="pdf">PDF</option>
                        <option value="docx">Word (DOCX)</option>
                        <option value="pptx">PowerPoint (PPTX)</option>
                        <option value="xlsx">Excel (XLSX)</option>
                    </select>
                </div>

            </form>
        </template>

        <div v-if="attachments.data?.length" class="space-y-3">
            <article v-for="att in attachments.data" :key="att.id" class="p-3 sm:p-3.5 flex flex-col lg:flex-row lg:items-center justify-between gap-3 rounded-[5px] border border-border bg-surface">
                <div class="min-w-0 flex items-start sm:items-center gap-3">
                    <FileTypeIcon :slug="att.content_item?.content_type?.slug" />
                    <div class="min-w-0 space-y-1">
                        <p class="font-semibold text-sm text-ink break-words">{{ att.content_item?.title || att.original_name }}</p>
                        <p v-if="att.content_item" class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-ink-secondary">
                            <AppBadge v-if="att.content_item.grade" variant="primary">{{ nameOf(att.content_item.grade) }}</AppBadge>
                            {{ place(att.content_item) }}
                        </p>
                        <p class="text-xs text-ink-muted [overflow-wrap:anywhere]"><bdi>{{ att.original_name }}</bdi> · <span dir="ltr" class="tabular-nums">{{ formatSize(att.file_size) }}</span></p>
                    </div>
                </div>
                <ActionBar class="self-start lg:self-auto shrink-0">
                    <a v-if="viewable.includes(att.extension?.toLowerCase())" :href="`/content/attachments/${att.id}/file`" target="_blank" rel="noopener noreferrer" ><ExternalLink class="w-3.5 h-3.5" :stroke-width="1.75" aria-hidden="true" /> {{ locale === 'ar' ? 'فتح' : 'Open' }}</a>
                    <a :href="`/content/attachments/${att.id}/file?download=1`" ><Download class="w-3.5 h-3.5" :stroke-width="1.75" aria-hidden="true" /> {{ locale === 'ar' ? 'تنزيل' : 'Download' }}</a>
                    <button v-if="canDelete" type="button" :aria-label="locale === 'ar' ? 'حذف' : 'Delete'" :title="locale === 'ar' ? 'حذف' : 'Delete'" class="is-icon is-danger cursor-pointer" @click="destroy(att)"><Trash2 class="w-3.5 h-3.5 text-danger" :stroke-width="1.75" aria-hidden="true" /></button>
                </ActionBar>
            </article>
        </div>

        <AppCard v-else>
            <!-- Clear Empty / No Results State -->
            <div class="py-8 px-4 text-center space-y-3">
                <div class="w-11 h-11 rounded-[5px] bg-surface-subtle border border-border mx-auto flex items-center justify-center text-ink-muted">
                    <FileText class="w-5 h-5" :stroke-width="1.75" />
                </div>
                <p class="text-base font-semibold text-ink">
                    {{
                        hasActiveFilters
                            ? (locale === 'ar' ? 'لا توجد ملفات مطابقة للبحث' : 'No attachments match your search')
                            : (locale === 'ar' ? 'لا توجد ملفات مرفوعة بعد' : 'No attachments uploaded yet')
                    }}
                </p>
                <p class="text-xs sm:text-sm text-ink-secondary max-w-md mx-auto leading-relaxed">
                    {{
                        hasActiveFilters
                            ? (locale === 'ar' ? 'جرّب تعديل كلمة البحث أو اختيار «كل الصيغ» لعرض كافة الملفات المتاحة.' : 'Try adjusting your search term or selecting "All Formats" to view available files.')
                            : (locale === 'ar' ? 'أي ملف تضيفه إلى مادة يظهر هنا تلقائيًا.' : 'PDF, Word, PowerPoint, and Excel files uploaded inside educational content will appear here automatically.')
                    }}
                </p>
                <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                    <AppButton v-if="hasActiveFilters" variant="secondary" class="min-h-[42px]" @click="clearFilters">
                        {{ locale === 'ar' ? 'إعادة ضبط البحث' : 'Reset Search' }}
                    </AppButton>
                    <Link href="/content">
                        <AppButton variant="primary" class="min-h-[42px]">
                            {{ locale === 'ar' ? 'فتح المواد' : 'Open subjects' }}
                        </AppButton>
                    </Link>
                </div>
            </div>
        </AppCard>

        <AppPagination :paginator="attachments" />
    </AppLayout>
</template>
