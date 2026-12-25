<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppSelect from '../../Components/UI/AppSelect.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';

const props = defineProps({
    coupons: Object,
    plans: { type: Array, default: () => [] },
});

const { locale } = useLocale();
const nameOf = (obj) => (obj ? (locale.value === 'ar' ? obj.name_ar : (obj.name_en || obj.name_ar)) : '');

const form = useForm({
    code: '',
    type: 'percent',
    value: 15,
    max_uses: '',
    min_amount: '',
    allowed_plan_ids: [],
    expires_at: '',
});

const togglePlanId = (id) => {
    const num = Number(id);
    const idx = form.allowed_plan_ids.indexOf(num);
    if (idx === -1) form.allowed_plan_ids.push(num);
    else form.allowed_plan_ids.splice(idx, 1);
};

const planNamesFor = (ids) => {
    if (!ids?.length) return locale.value === 'ar' ? 'جميع الباقات' : 'All Plans';
    return props.plans
        .filter((p) => ids.map(Number).includes(Number(p.id)))
        .map((p) => nameOf(p))
        .join(' · ');
};

const submit = () => {
    form.post('/coupons', {
        onSuccess: () => {
            form.reset('code', 'max_uses', 'min_amount', 'expires_at');
            form.allowed_plan_ids = [];
        },
    });
};

const toggle = (id) => router.patch(`/coupons/${id}/toggle`, {}, { preserveScroll: true });
const remove = (id) => {
    if (confirm(locale.value === 'ar' ? 'حذف كوبون الخصم؟' : 'Delete this coupon?')) {
        router.delete(`/coupons/${id}`, { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'كوبونات الخصم' : 'Discount Coupons'" />

    <AppLayout :title="locale === 'ar' ? 'كوبونات الخصم' : 'Discount Coupons'">
        <AppCard :title="locale === 'ar' ? 'إنشاء كوبون خصم جديد' : 'Create Discount Coupon'">
            <form @submit.prevent="submit" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <AppInput v-model="form.code" :label="locale === 'ar' ? 'كود الكوبون' : 'Coupon Code'" placeholder="SAVE25" :error="form.errors.code" required />
                <AppSelect
                    v-model="form.type"
                    :label="locale === 'ar' ? 'نوع الخصم' : 'Discount Type'"
                    :options="[
                        { value: 'percent', label: locale === 'ar' ? 'نسبة مئوية (%)' : 'Percentage (%)' },
                        { value: 'fixed', label: locale === 'ar' ? 'مبلغ ثابت (SAR)' : 'Fixed Amount (SAR)' },
                    ]"
                />
                <AppInput v-model="form.value" type="number" :label="locale === 'ar' ? 'قيمة الخصم' : 'Value'" :error="form.errors.value" required />
                <AppInput v-model="form.max_uses" type="number" :label="locale === 'ar' ? 'الحد الأقصى للاستخدام (اختياري)' : 'Max Uses (optional)'" />
                <AppInput v-model="form.min_amount" type="number" :label="locale === 'ar' ? 'الحد الأدنى للطلب (اختياري)' : 'Min Amount (optional)'" />
                <AppInput v-model="form.expires_at" type="date" :label="locale === 'ar' ? 'تاريخ الانتهاء (اختياري)' : 'Expiry Date (optional)'" />

                <!-- Target Plans Selection -->
                <div v-if="plans.length" class="sm:col-span-2 lg:col-span-3 space-y-2 pt-2 border-t border-border-subtle">
                    <p class="text-xs font-semibold text-ink-secondary">
                        {{ locale === 'ar' ? 'الباقات المشمولة (اتركها فارغة ليعمل الكوبون على جميع الباقات):' : 'Applicable Plans (leave empty for all plans):' }}
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <button
                            type="button"
                            @click="form.allowed_plan_ids = []"
                            :class="[
                                'px-3 py-1.5 rounded-[5px] border text-xs transition cursor-pointer',
                                !form.allowed_plan_ids.length
                                    ? 'bg-primary text-white border-primary font-medium'
                                    : 'bg-surface border-border text-ink-secondary hover:bg-surface-subtle',
                            ]"
                        >
                            {{ locale === 'ar' ? 'جميع الباقات' : 'All Plans' }}
                        </button>
                        <button
                            v-for="plan in plans"
                            :key="plan.id"
                            type="button"
                            @click="togglePlanId(plan.id)"
                            :class="[
                                'px-3 py-1.5 rounded-[5px] border text-xs transition cursor-pointer',
                                form.allowed_plan_ids.includes(Number(plan.id))
                                    ? 'bg-accent text-white border-accent font-medium'
                                    : 'bg-surface border-border text-ink-secondary hover:bg-surface-subtle',
                            ]"
                        >
                            {{ nameOf(plan) }}
                        </button>
                    </div>
                </div>

                <div class="sm:col-span-2 lg:col-span-3">
                    <AppButton type="submit" variant="primary" :disabled="form.processing">
                        {{ locale === 'ar' ? 'إنشاء الكوبون' : 'Create Coupon' }}
                    </AppButton>
                </div>
            </form>
        </AppCard>

        <AppCard :title="locale === 'ar' ? 'قائمة الكوبونات' : 'Coupons List'" :padding="false">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead class="bg-surface-subtle border-b border-border text-ink-secondary">
                        <tr>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الكود' : 'Code' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الخصم' : 'Discount' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الباقات المشمولة' : 'Applicable Plans' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الاستخدام' : 'Usage' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الانتهاء' : 'Expires' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الحالة' : 'Status' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'إجراءات' : 'Actions' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        <tr v-for="c in coupons.data" :key="c.id">
                            <td class="px-4 py-3 font-mono font-semibold text-primary-dark">{{ c.code }}</td>
                            <td class="px-4 py-3 text-ink">
                                {{ c.type === 'percent' ? `${c.value}%` : `${c.value} SAR` }}
                            </td>
                            <td class="px-4 py-3 text-xs text-ink-secondary">
                                <AppBadge :variant="c.allowed_plan_ids?.length ? 'accent' : 'primary'">
                                    {{ planNamesFor(c.allowed_plan_ids) }}
                                </AppBadge>
                            </td>
                            <td class="px-4 py-3 text-ink-secondary">
                                {{ c.used_count }} / {{ c.max_uses ?? '∞' }}
                            </td>
                            <td class="px-4 py-3 text-xs text-ink-muted">
                                {{ c.expires_at ? new Date(c.expires_at).toLocaleDateString() : '-' }}
                            </td>
                            <td class="px-4 py-3">
                                <AppBadge :variant="c.is_active ? 'success' : 'danger'">
                                    {{ c.is_active ? (locale === 'ar' ? 'مفعل' : 'Active') : (locale === 'ar' ? 'معطل' : 'Inactive') }}
                                </AppBadge>
                            </td>
                            <td class="px-4 py-3 flex gap-1.5">
                                <AppButton variant="secondary" size="sm" @click="toggle(c.id)">
                                    {{ c.is_active ? (locale === 'ar' ? 'تعطيل' : 'Disable') : (locale === 'ar' ? 'تفعيل' : 'Enable') }}
                                </AppButton>
                                <AppButton variant="danger" size="sm" @click="remove(c.id)">
                                    {{ locale === 'ar' ? 'حذف' : 'Delete' }}
                                </AppButton>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </AppCard>
    </AppLayout>
</template>
