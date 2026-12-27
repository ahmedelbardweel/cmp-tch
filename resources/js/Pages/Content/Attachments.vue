<script setup>
import { computed, reactive } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Download, ExternalLink, FileText, Trash2 } from 'lucide-vue-next';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import AppPagination from '../../Components/UI/AppPagination.vue';

const props = defineProps({
    attachments: Object,
    filters: Object,
});

const page = usePage();
const { locale } = useLocale();
const canDelete = computed(() => (page.props.auth?.user?.permissions || []).includes('content.delete'));
const hasActiveFilters = computed(() => Boolean((props.filters?.search || '').trim() || props.filters?.ext));

const filterForm = reactive({
    search: props.filters?.search || '',
    ext: props.filters?.ext || '',
});

const applyFilters = () => {
    router.get('/content/attachments', filterForm, { preserveState: true, replace: true });
};

const clearFilters = () => {
    filterForm.search = '';
    filterForm.ext = '';
    router.get('/content/attachments', {}, { preserveState: true, replace: true });
};

const destroy = (att) => {
    const id = typeof att === 'object' ? att.id : att;
    const name = typeof att === 'object' ? att.original_name : `#${id}`;
    const msg =
        locale.value === 'ar'
            ? `تحذير: هل تريد حذف المرفق «${name}» نهائياً؟`
            : `Warning: Permanently delete attachment "${name}"?`;
    if (confirm(msg)) {
        router.delete(`/content/attachments/${id}`, { preserveScroll: true });
    }
};

const formatSize = (bytes) => {
    if (!bytes) return '0 KB';
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'مكتبة المرفقات' : 'Attachments Library'" />

    <AppLayout :title="locale === 'ar' ? 'مكتبة المرفقات' : 'Attachments Library'">
        <AppCard>
            <form @submit.prevent="applyFilters" class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 items-end">
                <div class="space-y-1.5">
                    <label for="attachments-search" class="block text-sm font-medium text-ink">
                        {{ locale === 'ar' ? 'البحث باسم الملف' : 'Search by Filename' }}
                    </label>
                    <input
                        id="attachments-search"
                        v-model="filterForm.search"
                        type="text"
                        :placeholder="locale === 'ar' ? 'مثال: ورقة عمل الكسور...' : 'e.g. worksheet.pdf...'"
                        class="w-full min-h-[42px] rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink placeholder:text-ink-muted focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/15"
                    />
                </div>

                <div class="space-y-1.5">
                    <label for="attachments-ext" class="block text-sm font-medium text-ink">
                        {{ locale === 'ar' ? 'صيغة الملف' : 'File Format' }}
                    </label>
                    <select
                        id="attachments-ext"
                        v-model="filterForm.ext"
                        class="w-full min-h-[42px] rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/15"
                    >
                        <option value="">{{ locale === 'ar' ? 'كل الصيغ' : 'All Formats' }}</option>
                        <option value="pdf">PDF</option>
                        <option value="docx">Word (DOCX)</option>
                        <option value="pptx">PowerPoint (PPTX)</option>
                        <option value="xlsx">Excel (XLSX)</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <AppButton type="submit" variant="primary" class="flex-1 min-h-[42px]">
                        {{ locale === 'ar' ? 'بحث' : 'Search' }}
                    </AppButton>
                    <AppButton v-if="filterForm.search || filterForm.ext" type="button" variant="secondary" class="min-h-[42px]" @click="clearFilters">
                        {{ locale === 'ar' ? 'مسح' : 'Clear' }}
                    </AppButton>
                </div>
            </form>
        </AppCard>

        <AppCard>
            <template v-if="attachments.data?.length">
                <!-- Mobile Card View -->
                <div class="space-y-3 md:hidden">
                    <div
                        v-for="att in attachments.data"
                        :key="`m-${att.id}`"
                        class="rounded-[5px] border border-border bg-canvas p-4 space-y-3"
                    >
                        <div class="flex items-start gap-3">
                            <div class="w-9 h-9 rounded-[5px] bg-surface border border-border flex items-center justify-center text-accent shrink-0 mt-0.5">
                                <FileText class="w-4 h-4" :stroke-width="1.75" />
                            </div>
                            <div class="min-w-0 flex-1 space-y-1">
                                <p
                                    class="font-semibold text-sm text-ink break-words [overflow-wrap:anywhere] line-clamp-2"
                                    :title="att.original_name"
                                >
                                    {{ att.original_name }}
                                </p>
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <AppBadge variant="accent">{{ (att.extension || 'FILE').toUpperCase() }}</AppBadge>
                                    <span class="text-ink-secondary tabular-nums">{{ formatSize(att.file_size) }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="text-xs text-ink-secondary bg-surface border border-border-subtle rounded-[5px] px-3 py-2">
                            <span class="text-ink-muted">{{ locale === 'ar' ? 'المحتوى المرتبط:' : 'Linked Content:' }}</span>
                            <span class="font-medium text-ink ms-1 break-words">{{ att.content_item?.title || '—' }}</span>
                        </div>

                        <div class="grid grid-cols-2 gap-2 pt-1">
                            <a :href="`/content/attachments/${att.id}/file`" target="_blank" rel="noopener noreferrer" class="w-full">
                                <AppButton size="sm" variant="secondary" class="w-full min-h-[42px]">
                                    <ExternalLink class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                                    <span>{{ locale === 'ar' ? 'فتح' : 'Open' }}</span>
                                </AppButton>
                            </a>
                            <a :href="`/content/attachments/${att.id}/file?download=1`" class="w-full">
                                <AppButton size="sm" variant="primary" class="w-full min-h-[42px]">
                                    <Download class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                                    <span>{{ locale === 'ar' ? 'تنزيل' : 'Download' }}</span>
                                </AppButton>
                            </a>
                        </div>

                        <div v-if="canDelete" class="pt-2 border-t border-border-subtle">
                            <AppButton size="sm" variant="danger" class="w-full min-h-[42px]" @click="destroy(att)">
                                <Trash2 class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                                <span>{{ locale === 'ar' ? 'حذف المرفق نهائياً' : 'Delete Attachment' }}</span>
                            </AppButton>
                        </div>
                    </div>
                </div>

                <!-- Desktop Table View -->
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-sm text-start">
                        <thead>
                            <tr class="border-b border-border text-ink-muted">
                                <th class="py-2.5 px-3 text-start">{{ locale === 'ar' ? 'اسم الملف' : 'File Name' }}</th>
                                <th class="py-2.5 px-3 text-start">{{ locale === 'ar' ? 'الصيغة والحجم' : 'Type & Size' }}</th>
                                <th class="py-2.5 px-3 text-start">{{ locale === 'ar' ? 'المحتوى المرتبط' : 'Linked Content' }}</th>
                                <th class="py-2.5 px-3 text-end">{{ locale === 'ar' ? 'إجراءات' : 'Actions' }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle">
                            <tr v-for="att in attachments.data" :key="att.id">
                                <td class="py-2.5 px-3 font-medium text-ink max-w-xs break-words [overflow-wrap:anywhere]" :title="att.original_name">
                                    {{ att.original_name }}
                                </td>
                                <td class="py-2.5 px-3">
                                    <div class="flex items-center gap-2">
                                        <AppBadge variant="accent">{{ (att.extension || 'FILE').toUpperCase() }}</AppBadge>
                                        <span class="text-xs text-ink-secondary tabular-nums">{{ formatSize(att.file_size) }}</span>
                                    </div>
                                </td>
                                <td class="py-2.5 px-3 text-ink-secondary">
                                    {{ att.content_item?.title || '—' }}
                                </td>
                                <td class="py-2.5 px-3 text-end">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a :href="`/content/attachments/${att.id}/file`" target="_blank" rel="noopener noreferrer">
                                            <AppButton size="sm" variant="secondary">
                                                {{ locale === 'ar' ? 'فتح' : 'Open' }}
                                            </AppButton>
                                        </a>
                                        <a :href="`/content/attachments/${att.id}/file?download=1`">
                                            <AppButton size="sm" variant="primary">
                                                {{ locale === 'ar' ? 'تنزيل' : 'Download' }}
                                            </AppButton>
                                        </a>
                                        <AppButton v-if="canDelete" size="sm" variant="danger" @click="destroy(att)">
                                            {{ locale === 'ar' ? 'حذف' : 'Delete' }}
                                        </AppButton>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </template>

            <!-- Clear Empty / No Results State -->
            <div v-else class="py-8 px-4 text-center space-y-3">
                <div class="w-11 h-11 rounded-[5px] bg-surface-subtle border border-border mx-auto flex items-center justify-center text-ink-muted">
                    <FileText class="w-5 h-5" :stroke-width="1.75" />
                </div>
                <p class="text-base font-semibold text-ink">
                    {{
                        hasActiveFilters
                            ? (locale === 'ar' ? 'لا توجد مرفقات مطابقة للبحث' : 'No attachments match your search')
                            : (locale === 'ar' ? 'لا توجد مرفقات مرفوعة بعد' : 'No attachments uploaded yet')
                    }}
                </p>
                <p class="text-xs sm:text-sm text-ink-secondary max-w-md mx-auto leading-relaxed">
                    {{
                        hasActiveFilters
                            ? (locale === 'ar' ? 'جرّب تعديل كلمة البحث أو اختيار «كل الصيغ» لعرض كافة الملفات المتاحة.' : 'Try adjusting your search term or selecting "All Formats" to view available files.')
                            : (locale === 'ar' ? 'عند إضافة ملفات PDF أو Word أو PowerPoint داخل المحتوى التعليمي ستظهر تلقائياً هنا لسهولة إدارتها.' : 'PDF, Word, PowerPoint, and Excel files uploaded inside educational content will appear here automatically.')
                    }}
                </p>
                <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                    <AppButton v-if="hasActiveFilters" variant="secondary" class="min-h-[42px]" @click="clearFilters">
                        {{ locale === 'ar' ? 'إعادة ضبط البحث' : 'Reset Search' }}
                    </AppButton>
                    <Link href="/content">
                        <AppButton variant="primary" class="min-h-[42px]">
                            {{ locale === 'ar' ? 'الانتقال لإدارة المحتوى' : 'Go to Content Management' }}
                        </AppButton>
                    </Link>
                </div>
            </div>

            <AppPagination v-if="attachments.links?.length > 3" :links="attachments.links" class="mt-4" />
        </AppCard>
    </AppLayout>
</template>
