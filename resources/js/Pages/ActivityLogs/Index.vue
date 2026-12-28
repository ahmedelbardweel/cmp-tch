<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppPagination from '../../Components/UI/AppPagination.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';

const props = defineProps({
    logs: Object,
    filters: Object,
});

const { locale } = useLocale();
const filterForm = ref({
    search: props.filters?.search || '',
    category: props.filters?.category || '',
});

const applyFilters = () => router.get('/activity-logs', filterForm.value, { preserveState: true, replace: true });
</script>

<template>
    <Head :title="locale === 'ar' ? 'سجل العمليات' : 'Activity Logs'" />

    <AppLayout :title="locale === 'ar' ? 'سجل العمليات' : 'Activity Logs'">
        <AppCard>
            <form @submit.prevent="applyFilters" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                <AppInput v-model="filterForm.search" :label="locale === 'ar' ? 'بحث' : 'Search'" :placeholder="locale === 'ar' ? 'الوصف، الإجراء، IP...' : 'Description, action, IP...'" />
                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-ink">{{ locale === 'ar' ? 'التصنيف' : 'Category' }}</label>
                    <select v-model="filterForm.category" class="w-full rounded-[5px] border border-border bg-surface px-3 py-2 text-[16px] text-ink">
                        <option value="">{{ locale === 'ar' ? 'الكل' : 'All' }}</option>
                        <option value="auth">{{ locale === 'ar' ? 'المصادقة والدخول' : 'Authentication' }}</option>
                        <option value="users">{{ locale === 'ar' ? 'إدارة المستخدمين' : 'Users' }}</option>
                        <option value="permissions">{{ locale === 'ar' ? 'الأدوار والصلاحيات' : 'Permissions' }}</option>
                        <option value="devices">{{ locale === 'ar' ? 'إدارة الأجهزة' : 'Devices' }}</option>
                    </select>
                </div>
                <AppButton type="submit" variant="secondary">{{ locale === 'ar' ? 'تصفية' : 'Filter' }}</AppButton>
            </form>
        </AppCard>

        <AppCard :padding="false">
            <!-- Mobile Cards -->
            <div class="md:hidden divide-y divide-border-subtle">
                <div v-for="log in logs.data" :key="`m-${log.id}`" class="p-4 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <AppBadge :variant="log.action.includes('failed') || log.action.includes('blocked') ? 'danger' : 'primary'">
                            {{ log.category }}
                        </AppBadge>
                        <span class="text-[11px] text-ink-muted">{{ new Date(log.created_at).toLocaleString() }}</span>
                    </div>
                    <p class="text-sm text-ink break-words">{{ log.description }}</p>
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-ink-muted">
                        <span class="truncate" dir="ltr">{{ log.actor?.email || '-' }}</span>
                        <span class="font-mono" dir="ltr">{{ log.ip_address || '-' }}</span>
                    </div>
                </div>
                <p v-if="!logs.data?.length" class="p-6 text-center text-sm text-ink-secondary">
                    {{ locale === 'ar' ? 'لا توجد عمليات مسجلة.' : 'No activity logs found.' }}
                </p>
            </div>

            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead class="bg-surface-subtle border-b border-border text-ink-secondary">
                        <tr>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'التصنيف' : 'Category' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الإجراء' : 'Action' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الوصف' : 'Description' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'المنفذ' : 'Actor' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">IP</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الوقت' : 'Time' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        <tr v-for="log in logs.data" :key="log.id" class="hover:bg-canvas transition">
                            <td class="px-4 py-2.5">
                                <AppBadge :variant="log.action.includes('failed') || log.action.includes('blocked') ? 'danger' : 'primary'">
                                    {{ log.category }}
                                </AppBadge>
                            </td>
                            <td class="px-4 py-2.5 font-mono text-xs text-ink-secondary">{{ log.action }}</td>
                            <td class="px-4 py-2.5 text-ink">{{ log.description }}</td>
                            <td class="px-4 py-2.5 text-xs text-ink-secondary">{{ log.actor?.email || '-' }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs text-ink-muted">{{ log.ip_address || '-' }}</td>
                            <td class="px-4 py-2.5 text-xs text-ink-muted">{{ new Date(log.created_at).toLocaleString() }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <AppPagination :paginator="logs" />
        </AppCard>
    </AppLayout>
</template>
