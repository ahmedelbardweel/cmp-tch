<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';

const props = defineProps({
    devices: Object,
    filters: Object,
});

const { locale } = useLocale();
const filterForm = ref({
    search: props.filters?.search || '',
    status: props.filters?.status || '',
});

const applyFilters = () => router.get('/devices', filterForm.value, { preserveState: true, replace: true });
const act = (id, action) => router.post(`/devices/${id}/${action}`, {}, { preserveScroll: true });
</script>

<template>
    <Head :title="locale === 'ar' ? 'إدارة الأجهزة' : 'Device Management'" />

    <AppLayout :title="locale === 'ar' ? 'إدارة الأجهزة' : 'Device Management'">
        <AppCard>
            <form @submit.prevent="applyFilters" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                <AppInput v-model="filterForm.search" :label="locale === 'ar' ? 'بحث' : 'Search'" :placeholder="locale === 'ar' ? 'الجهاز، IP، أو المستخدم...' : 'Device, IP, or user...'" />
                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-ink">{{ locale === 'ar' ? 'الحالة' : 'Status' }}</label>
                    <select v-model="filterForm.status" class="w-full rounded-[5px] border border-border bg-surface px-3 py-2 text-[16px] text-ink">
                        <option value="">{{ locale === 'ar' ? 'الكل' : 'All' }}</option>
                        <option value="pending">{{ locale === 'ar' ? 'بانتظار الاعتماد' : 'Pending' }}</option>
                        <option value="approved">{{ locale === 'ar' ? 'معتمد' : 'Approved' }}</option>
                        <option value="rejected">{{ locale === 'ar' ? 'مرفوض' : 'Rejected' }}</option>
                        <option value="blocked">{{ locale === 'ar' ? 'محظور' : 'Blocked' }}</option>
                    </select>
                </div>
                <AppButton type="submit" variant="secondary">{{ locale === 'ar' ? 'تصفية' : 'Filter' }}</AppButton>
            </form>
        </AppCard>

        <AppCard :padding="false">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead class="bg-surface-subtle border-b border-border text-ink-secondary">
                        <tr>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'المستخدم' : 'User' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الجهاز' : 'Device' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">IP</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الحالة' : 'Status' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'إجراءات' : 'Actions' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        <tr v-for="dev in devices.data" :key="dev.id" class="hover:bg-canvas transition">
                            <td class="px-4 py-3">
                                <Link v-if="dev.user" :href="`/users/${dev.user.id}`" class="font-medium text-primary-dark hover:underline block">
                                    {{ dev.user.name }}
                                </Link>
                                <span class="text-xs text-ink-muted">{{ dev.user?.email }}</span>
                            </td>
                            <td class="px-4 py-3 text-ink">{{ dev.device_name }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-ink-muted">{{ dev.ip_address }}</td>
                            <td class="px-4 py-3">
                                <AppBadge :variant="dev.status === 'approved' ? 'success' : dev.status === 'pending' ? 'accent' : 'danger'">
                                    {{ dev.status }}
                                </AppBadge>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1.5">
                                    <AppButton v-if="dev.status !== 'approved'" variant="primary" size="sm" @click="act(dev.id, 'approve')">
                                        {{ locale === 'ar' ? 'اعتماد' : 'Approve' }}
                                    </AppButton>
                                    <AppButton v-if="dev.status === 'pending'" variant="secondary" size="sm" @click="act(dev.id, 'reject')">
                                        {{ locale === 'ar' ? 'رفض' : 'Reject' }}
                                    </AppButton>
                                    <AppButton v-if="dev.status === 'approved'" variant="secondary" size="sm" @click="act(dev.id, 'revoke')">
                                        {{ locale === 'ar' ? 'إلغاء اعتماد' : 'Revoke' }}
                                    </AppButton>
                                    <AppButton v-if="dev.status !== 'blocked'" variant="danger" size="sm" @click="act(dev.id, 'block')">
                                        {{ locale === 'ar' ? 'حظر' : 'Block' }}
                                    </AppButton>
                                    <AppButton variant="ghost" size="sm" @click="act(dev.id, 'logout')">
                                        {{ locale === 'ar' ? 'خروج عن بُعد' : 'Logout' }}
                                    </AppButton>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!devices.data.length">
                            <td colspan="5" class="px-4 py-6 text-center text-ink-muted">
                                {{ locale === 'ar' ? 'لا توجد أجهزة مسجلة.' : 'No registered devices.' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </AppCard>
    </AppLayout>
</template>
