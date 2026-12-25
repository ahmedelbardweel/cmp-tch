<script setup>
import { computed, reactive } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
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

const filterForm = reactive({
    search: props.filters?.search || '',
    ext: props.filters?.ext || '',
});

const applyFilters = () => {
    router.get('/content/attachments', filterForm, { preserveState: true, replace: true });
};

const destroy = (id) => {
    if (confirm(locale.value === 'ar' ? 'حذف هذا المرفق نهائياً؟' : 'Permanently delete this attachment?')) {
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
            <form @submit.prevent="applyFilters" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                <input
                    v-model="filterForm.search"
                    type="text"
                    :placeholder="locale === 'ar' ? 'ابحث باسم الملف...' : 'Search by filename...'"
                    class="w-full rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                />
                <select
                    v-model="filterForm.ext"
                    class="w-full rounded-[5px] border border-border bg-surface px-3 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                >
                    <option value="">{{ locale === 'ar' ? 'كل الصيغ' : 'All Formats' }}</option>
                    <option value="pdf">PDF</option>
                    <option value="docx">Word (DOCX)</option>
                    <option value="pptx">PowerPoint (PPTX)</option>
                    <option value="xlsx">Excel (XLSX)</option>
                </select>
                <AppButton type="submit" variant="primary">
                    {{ locale === 'ar' ? 'بحث' : 'Search' }}
                </AppButton>
            </form>
        </AppCard>

        <AppCard>
            <div v-if="attachments.data?.length" class="overflow-x-auto">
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
                            <td class="py-2.5 px-3 font-medium text-ink">{{ att.original_name }}</td>
                            <td class="py-2.5 px-3">
                                <div class="flex items-center gap-2">
                                    <AppBadge variant="accent">{{ att.extension?.toUpperCase() }}</AppBadge>
                                    <span class="text-xs text-ink-muted">{{ formatSize(att.file_size) }}</span>
                                </div>
                            </td>
                            <td class="py-2.5 px-3 text-ink-secondary">
                                {{ att.content_item?.title || '—' }}
                            </td>
                            <td class="py-2.5 px-3 text-end">
                                <div class="inline-flex items-center gap-1.5">
                                    <a :href="att.file_path" target="_blank" download>
                                        <AppButton size="sm" variant="secondary">
                                            {{ locale === 'ar' ? 'تحميل' : 'Download' }}
                                        </AppButton>
                                    </a>
                                    <AppButton v-if="canDelete" size="sm" variant="danger" @click="destroy(att.id)">
                                        {{ locale === 'ar' ? 'حذف' : 'Delete' }}
                                    </AppButton>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-else class="text-sm text-ink-muted py-4 text-center">
                {{ locale === 'ar' ? 'لا توجد مرفقات مرفوعة بعد.' : 'No attachments uploaded yet.' }}
            </p>

            <AppPagination v-if="attachments.links?.length > 3" :links="attachments.links" class="mt-4" />
        </AppCard>
    </AppLayout>
</template>
