<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import { useActivityFormatter } from '../../composables/useActivityFormatter';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppPagination from '../../Components/UI/AppPagination.vue';

const props = defineProps({
    logs: Object,
    filters: Object,
});

const { locale } = useLocale();
const { categoryMeta, formatDescription } = useActivityFormatter();
const filterForm = ref({
    search: props.filters?.search || '',
    category: props.filters?.category || '',
});

const applyFilters = () => router.get('/activity-logs', filterForm.value, { preserveState: true, replace: true });
</script>

<template>
    <Head :title="locale === 'ar' ? 'سجل العمليات' : 'Activity Log'" />

    <AppLayout
        :title="locale === 'ar' ? 'سجل العمليات' : 'Activity Log'"
        :intro="locale === 'ar' ? 'من فعل ماذا ومتى. للمراجعة فقط.' : 'Who did what, and when. Read only.'"
    >
        <template #toolbar>
            <form @submit.prevent="applyFilters" class="w-full flex flex-col sm:flex-row gap-2.5 [&_label]:sr-only sm:[&>*:first-child]:flex-1 sm:[&>*:not(:first-child)]:min-w-36">
                <AppInput v-model="filterForm.search" :label="locale === 'ar' ? 'بحث' : 'Search'" :placeholder="locale === 'ar' ? 'مثال: تسجيل دخول أو 192.168.1.5' : 'e.g. login or 192.168.1.5'" />
                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-ink">{{ locale === 'ar' ? 'التصنيف' : 'Category' }}</label>
                    <select v-model="filterForm.category" class="w-full rounded-[5px] border border-border bg-surface px-3 py-2 text-[16px] text-ink">
                        <option value="">{{ locale === 'ar' ? 'كل العمليات' : 'All activity' }}</option>
                        <option value="auth">{{ locale === 'ar' ? 'المصادقة والدخول' : 'Authentication' }}</option>
                        <option value="users">{{ locale === 'ar' ? 'إدارة المستخدمين' : 'Users' }}</option>
                        <option value="permissions">{{ locale === 'ar' ? 'الأدوار والصلاحيات' : 'Permissions' }}</option>
                        <option value="devices">{{ locale === 'ar' ? 'إدارة الأجهزة' : 'Devices' }}</option>
                    </select>
                </div>
                <AppButton type="submit" variant="secondary">{{ locale === 'ar' ? 'تصفية' : 'Filter' }}</AppButton>
            </form>
        </template>

        <AppCard data-tour="list" :padding="false">
            <ul class="divide-y divide-border-subtle">
                <li v-for="log in logs.data" :key="log.id" class="px-4 sm:px-5 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-1 sm:gap-4">
                    <div class="min-w-0">
                        <p :class="['text-sm leading-relaxed break-words', /failed|blocked/.test(log.action) ? 'text-danger' : 'text-ink']">{{ formatDescription(log, locale) }}</p>
                        <p class="text-xs text-ink-secondary">{{ [categoryMeta(log.category, locale).label, log.actor?.name].filter(Boolean).join(' · ') }}</p>
                    </div>
                    <div class="flex sm:flex-col sm:items-end gap-x-3 text-xs text-ink-secondary shrink-0">
                        <time :datetime="log.created_at">{{ new Date(log.created_at).toLocaleString(locale === 'ar' ? 'ar-SA-u-ca-gregory-nu-latn' : 'en-US', { dateStyle: 'medium', timeStyle: 'short' }) }}</time>
                        <span v-if="log.ip_address" class="font-mono" dir="ltr">{{ log.ip_address }}</span>
                    </div>
                </li>
            </ul>
            <p v-if="!logs.data?.length" class="p-6 text-center text-sm text-ink-secondary">{{ locale === 'ar' ? 'لا توجد عمليات مطابقة.' : 'No matching activity.' }}</p>
            <AppPagination :paginator="logs" />
        </AppCard>
    </AppLayout>
</template>
