<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import ActionBar from '../../Components/UI/ActionBar.vue';
import FormCard from '../../Components/Form/FormCard.vue';
import FormSection from '../../Components/Form/FormSection.vue';
import FormField from '../../Components/Form/FormField.vue';
import FormChoice from '../../Components/Form/FormChoice.vue';
import FormChips from '../../Components/Form/FormChips.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppPagination from '../../Components/UI/AppPagination.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';

const props = defineProps({
    coupons: Object,
    plans: { type: Array, default: () => [] },
});

const { locale, t } = useNames();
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

const adding = ref(!props.coupons.data.length);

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
            adding.value = false;
        },
    });
};

const toggle = (id) => router.patch(`/coupons/${id}/toggle`, {}, { preserveScroll: true });
const remove = (couponOrId) => {
    const id = typeof couponOrId === 'object' ? couponOrId.id : couponOrId;
    const code = typeof couponOrId === 'object' ? couponOrId.code : `#${id}`;
    const msg =
        locale.value === 'ar'
            ? `تحذير: هل تريد حذف كوبون الخصم «${code}» نهائياً؟ لن يتمكن المستخدمون من استخدامه بعد الحذف.`
            : `Warning: Permanently delete coupon "${code}"?`;
    if (confirm(msg)) {
        router.delete(`/coupons/${id}`, { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'كوبونات الخصم' : 'Coupons'" />

    <AppLayout
        :title="locale === 'ar' ? 'كوبونات الخصم' : 'Coupons'"
        :intro="locale === 'ar' ? 'أكواد يكتبها المعلم عند الاشتراك ليحصل على خصم.' : 'Codes teachers enter when subscribing to get a discount.'"
    >
        <template #actions>
            <AppButton data-tour="add" :variant="adding ? 'secondary' : 'primary'" :aria-expanded="adding" @click="adding = !adding">{{ adding ? (locale === 'ar' ? 'إغلاق' : 'Close') : (locale === 'ar' ? '+ إضافة كوبون' : '+ Add coupon') }}</AppButton>
        </template>

        <FormCard
            v-if="adding"
            data-tour="form"
            :title="t('كوبون جديد', 'New coupon')"
            :submit="t('حفظ الكوبون', 'Save coupon')"
            :busy="form.processing"
            @submit="submit"
            @cancel="adding = false"
        >
            <FormSection :title="t('الخصم', 'Discount')">
                <AppInput v-model="form.code" class="wide" dir="ltr" :label="t('الكود', 'Code')" placeholder="SAVE25" :error="form.errors.code" required />
                <FormField :label="t('نوع الخصم', 'Type')" :error="form.errors.type">
                    <FormChoice v-model="form.type" :label="t('نوع الخصم', 'Type')" :options="[['percent', t('نسبة %', 'Percent %')], ['fixed', t('مبلغ ثابت', 'Fixed amount')]]" />
                </FormField>
                <AppInput
                    v-model="form.value"
                    type="number"
                    dir="ltr"
                    placeholder="20"
                    :label="form.type === 'percent' ? t('النسبة (%)', 'Percent (%)') : t('المبلغ (ر.س)', 'Amount (SAR)')"
                    :error="form.errors.value"
                    required
                />
            </FormSection>

            <FormSection :title="t('الحدود', 'Limits')" optional>
                <AppInput v-model="form.max_uses" type="number" dir="ltr" :label="t('عدد مرات الاستخدام', 'Number of uses')" :placeholder="t('بلا حد', 'No limit')" :error="form.errors.max_uses" />
                <AppInput v-model="form.min_amount" type="number" dir="ltr" :label="t('أقل مبلغ للطلب (ر.س)', 'Smallest order (SAR)')" :placeholder="t('بلا حد', 'No limit')" :error="form.errors.min_amount" />
                <AppInput v-model="form.expires_at" type="date" dir="ltr" :label="t('ينتهي في', 'Ends on')" :error="form.errors.expires_at" />
            </FormSection>

            <FormSection v-if="plans.length" :title="t('الباقات', 'Plans')">
                <FormChips v-model="form.allowed_plan_ids" class="wide" :label="t('الباقات', 'Plans')" :all="t('كل الباقات', 'All plans')" :options="plans.map((p) => ({ id: p.id, label: nameOf(p) }))" />
            </FormSection>
        </FormCard>

        <AppCard :title="locale === 'ar' ? 'قائمة الكوبونات' : 'Coupons List'" :padding="false">
            <!-- Mobile Cards -->
            <div class="md:hidden divide-y divide-border-subtle">
                <div v-for="c in coupons.data" data-tour="row" :key="`m-${c.id}`" class="p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono font-bold text-base text-primary-dark" dir="ltr">{{ c.code }}</span>
                        <AppBadge :variant="c.is_active ? 'success' : 'danger'">
                            {{ c.is_active ? (locale === 'ar' ? 'مفعل' : 'Active') : (locale === 'ar' ? 'معطل' : 'Inactive') }}
                        </AppBadge>
                    </div>

                    <dl class="grid grid-cols-2 gap-2.5 text-xs bg-canvas border border-border-subtle rounded-[5px] p-3">
                        <div>
                            <dt class="text-ink-muted">{{ locale === 'ar' ? 'قيمة الخصم' : 'Discount' }}</dt>
                            <dd class="mt-0.5 font-bold text-ink tabular-nums">{{ c.type === 'percent' ? `${c.value}%` : `${c.value} ر.س` }}</dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">{{ locale === 'ar' ? 'مرات الاستخدام' : 'Usage' }}</dt>
                            <dd class="mt-0.5 font-medium text-ink-secondary tabular-nums">{{ c.used_count }} / {{ c.max_uses ?? '∞' }}</dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">{{ locale === 'ar' ? 'تاريخ الانتهاء' : 'Expires' }}</dt>
                            <dd class="mt-0.5 text-ink-secondary">{{ c.expires_at ? new Date(c.expires_at).toLocaleDateString() : (locale === 'ar' ? 'غير محدد' : 'No expiry') }}</dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">{{ locale === 'ar' ? 'الباقات المشمولة' : 'Plans' }}</dt>
                            <dd class="mt-0.5">
                                <AppBadge :variant="c.allowed_plan_ids?.length ? 'accent' : 'primary'">
                                    {{ planNamesFor(c.allowed_plan_ids) }}
                                </AppBadge>
                            </dd>
                        </div>
                    </dl>

                    <ActionBar wide>
                        <AppButton variant="secondary" size="sm" class="min-h-[42px] w-full" @click="toggle(c.id)">
                            {{ c.is_active ? (locale === 'ar' ? 'تعطيل الكوبون' : 'Disable') : (locale === 'ar' ? 'تفعيل الكوبون' : 'Enable') }}
                        </AppButton>
                        <AppButton variant="danger" size="sm" class="min-h-[42px] w-full" @click="remove(c)">
                            {{ locale === 'ar' ? 'حذف نهائياً' : 'Delete' }}
                        </AppButton>
                    </ActionBar>
                </div>
                <p v-if="!coupons.data?.length" class="p-6 text-center text-sm text-ink-secondary">
                    {{ locale === 'ar' ? 'لا توجد كوبونات خصم بعد.' : 'No discount coupons yet.' }}
                </p>
            </div>

            <!-- Desktop Table -->
            <div class="hidden md:block overflow-x-auto">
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
                                {{ c.type === 'percent' ? `${c.value}%` : `${c.value} ر.س` }}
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
                            <td class="px-4 py-3">
                                <ActionBar>
                                    <AppButton variant="secondary" size="sm" @click="toggle(c.id)">
                                        {{ c.is_active ? (locale === 'ar' ? 'تعطيل' : 'Disable') : (locale === 'ar' ? 'تفعيل' : 'Enable') }}
                                    </AppButton>
                                    <AppButton variant="danger" size="sm" @click="remove(c)">
                                        {{ locale === 'ar' ? 'حذف' : 'Delete' }}
                                    </AppButton>
                                </ActionBar>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <AppPagination :paginator="coupons" />
        </AppCard>
    </AppLayout>
</template>
