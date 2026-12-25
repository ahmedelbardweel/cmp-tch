<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import AppPagination from '../../Components/UI/AppPagination.vue';

const props = defineProps({
    subscriptions: Object,
    canViewAll: Boolean,
    filters: Object,
});

const { locale } = useLocale();

const filterForm = ref({
    search: props.filters?.search || '',
    status: props.filters?.status || '',
});

const applyFilters = () => {
    router.get('/subscriptions/history', filterForm.value, { preserveState: true, replace: true });
};

const cancelSub = (id) => {
    if (confirm(locale.value === 'ar' ? 'هل تريد إلغاء هذا الاشتراك؟' : 'Cancel this subscription?')) {
        router.post(`/subscriptions/${id}/cancel`, {}, { preserveScroll: true });
    }
};

const statusVariant = (status) => {
    if (status === 'active') return 'success';
    if (status === 'pending') return 'accent';
    return 'neutral';
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'سجل الاشتراكات' : 'Subscriptions History'" />

    <AppLayout :title="locale === 'ar' ? 'سجل الاشتراكات' : 'Subscriptions History'">
        <template #actions>
            <Link href="/subscriptions">
                <AppButton variant="secondary" size="sm">
                    {{ locale === 'ar' ? 'الباقات والاشتراكات' : 'Plans & Pricing' }}
                </AppButton>
            </Link>
        </template>

        <!-- Search & Filter -->
        <AppCard>
            <form @submit.prevent="applyFilters" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                <AppInput
                    v-model="filterForm.search"
                    :label="locale === 'ar' ? 'بحث' : 'Search'"
                    :placeholder="
                        canViewAll
                            ? (locale === 'ar' ? 'اسم المستخدم، البريد، أو الباقة...' : 'User, email, or plan...')
                            : (locale === 'ar' ? 'اسم الباقة...' : 'Plan name...')
                    "
                />
                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-ink">{{ locale === 'ar' ? 'الحالة' : 'Status' }}</label>
                    <select v-model="filterForm.status" class="w-full rounded-[5px] border border-border bg-surface px-3 py-2 text-[16px] text-ink">
                        <option value="">{{ locale === 'ar' ? 'الكل' : 'All' }}</option>
                        <option value="active">{{ locale === 'ar' ? 'نشط' : 'Active' }}</option>
                        <option value="pending">{{ locale === 'ar' ? 'بانتظار الدفع' : 'Pending' }}</option>
                        <option value="cancelled">{{ locale === 'ar' ? 'ملغي' : 'Cancelled' }}</option>
                        <option value="expired">{{ locale === 'ar' ? 'منتهي' : 'Expired' }}</option>
                    </select>
                </div>
                <AppButton type="submit" variant="secondary">{{ locale === 'ar' ? 'تصفية' : 'Filter' }}</AppButton>
            </form>
        </AppCard>

        <!-- Subscriptions Log Table -->
        <AppCard :padding="false">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead class="bg-surface-subtle border-b border-border text-ink-secondary">
                        <tr>
                            <th v-if="canViewAll" class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'المستخدم' : 'User' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الباقة' : 'Plan' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الكوبون' : 'Coupon' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'المبلغ' : 'Amount' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الحالة' : 'Status' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'تاريخ البداية' : 'Starts' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'تاريخ الانتهاء' : 'Ends' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'إجراء' : 'Action' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        <tr v-for="sub in subscriptions.data" :key="sub.id" class="hover:bg-canvas transition">
                            <td v-if="canViewAll" class="px-4 py-3">
                                <Link v-if="sub.user" :href="`/users/${sub.user.id}`" class="font-medium text-primary-dark hover:underline block">
                                    {{ sub.user.name }}
                                </Link>
                                <span class="text-xs text-ink-muted">{{ sub.user?.email }}</span>
                            </td>
                            <td class="px-4 py-3 font-medium text-ink">
                                {{ locale === 'ar' ? sub.plan?.name_ar : sub.plan?.name_en }}
                            </td>
                            <td class="px-4 py-3">
                                <AppBadge v-if="sub.coupon" variant="accent">{{ sub.coupon.code }}</AppBadge>
                                <span v-else class="text-xs text-ink-muted">-</span>
                            </td>
                            <td class="px-4 py-3 text-ink">
                                <span class="font-semibold">{{ sub.final_price }} {{ sub.currency }}</span>
                                <span v-if="Number(sub.discount_amount) > 0" class="block text-xs text-success">
                                    -{{ sub.discount_amount }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <AppBadge :variant="statusVariant(sub.status)">{{ sub.status }}</AppBadge>
                            </td>
                            <td class="px-4 py-3 text-xs text-ink-muted">
                                {{ sub.starts_at ? new Date(sub.starts_at).toLocaleDateString() : '-' }}
                            </td>
                            <td class="px-4 py-3 text-xs text-ink-muted">
                                {{ sub.ends_at ? new Date(sub.ends_at).toLocaleDateString() : '-' }}
                            </td>
                            <td class="px-4 py-3">
                                <AppButton
                                    v-if="sub.status === 'active'"
                                    variant="soft"
                                    size="sm"
                                    @click="cancelSub(sub.id)"
                                >
                                    {{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}
                                </AppButton>
                                <span v-else class="text-xs text-ink-muted">-</span>
                            </td>
                        </tr>
                        <tr v-if="!subscriptions.data.length">
                            <td :colspan="canViewAll ? 8 : 7" class="px-4 py-6 text-center text-ink-muted">
                                {{ locale === 'ar' ? 'لا توجد اشتراكات مسجلة.' : 'No subscriptions found.' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <AppPagination :paginator="subscriptions" />
        </AppCard>
    </AppLayout>
</template>
