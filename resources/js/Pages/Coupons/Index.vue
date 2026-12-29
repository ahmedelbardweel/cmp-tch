<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppSelect from '../../Components/UI/AppSelect.vue';
import ActionBar from '../../Components/UI/ActionBar.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppPagination from '../../Components/UI/AppPagination.vue';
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

const adding = ref(!props.coupons.data.length);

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

        <AppCard
            v-if="adding"
            data-tour="form"
            :title="locale === 'ar' ? 'إنشاء كوبون خصم جديد' : 'Create Discount Coupon'"
            :subtitle="locale === 'ar' ? 'حدّد كود الخصم وقيمته، ثم خصّص الحدود والباقات المشمولة اختيارياً.' : 'Set the coupon code and value, then optionally configure limits and target plans.'"
        >
            <form @submit.prevent="submit" class="space-y-5">
                <!-- Group 1: Code & Discount Value -->
                <div class="space-y-3">
                    <h3 class="text-sm font-semibold text-primary-dark">
                        {{ locale === 'ar' ? '1. الكود وقيمة الخصم' : '1. Code & Discount Value' }}
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                        <AppInput v-model="form.code" dir="ltr" :label="locale === 'ar' ? 'كود الكوبون' : 'Coupon Code'" placeholder="SAVE25" :error="form.errors.code" required />
                        <AppSelect
                            v-model="form.type"
                            :label="locale === 'ar' ? 'نوع الخصم' : 'Discount Type'"
                            :options="[
                                { value: 'percent', label: locale === 'ar' ? 'نسبة مئوية (%)' : 'Percentage (%)' },
                                { value: 'fixed', label: locale === 'ar' ? 'مبلغ ثابت (SAR)' : 'Fixed Amount (SAR)' },
                            ]"
                        />
                        <AppInput
                            v-model="form.value"
                            type="number"
                            dir="ltr"
                            placeholder="20"
                            :label="form.type === 'percent' ? (locale === 'ar' ? 'قيمة الخصم (%)' : 'Discount Value (%)') : (locale === 'ar' ? 'قيمة الخصم (SAR)' : 'Discount Value (SAR)')"
                            :error="form.errors.value"
                            required
                        />
                    </div>
                </div>

                <!-- Group 2: Limits & Expiry -->
                <div class="space-y-3 pt-4 border-t border-border-subtle">
                    <h3 class="text-sm font-semibold text-primary-dark">
                        {{ locale === 'ar' ? '2. حدود الاستخدام والصلاحية (اختياري)' : '2. Usage Limits & Expiry (Optional)' }}
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                        <AppInput
                            v-model="form.max_uses"
                            type="number"
                            dir="ltr"
                            :label="locale === 'ar' ? 'الحد الأقصى للاستخدام (عدد المرات)' : 'Max Uses (count)'"
                            :placeholder="locale === 'ar' ? 'فارغ = غير محدود' : 'Blank = unlimited'"
                            :error="form.errors.max_uses"
                        />
                        <AppInput
                            v-model="form.min_amount"
                            type="number"
                            dir="ltr"
                            :label="locale === 'ar' ? 'الحد الأدنى للطلب (SAR)' : 'Minimum Order (SAR)'"
                            :placeholder="locale === 'ar' ? 'مثال: 100' : 'e.g. 100'"
                            :error="form.errors.min_amount"
                        />
                        <AppInput
                            v-model="form.expires_at"
                            type="date"
                            dir="ltr"
                            :label="locale === 'ar' ? 'تاريخ الانتهاء' : 'Expiry Date'"
                            :error="form.errors.expires_at"
                        />
                    </div>
                </div>

                <!-- Group 3: Target Plans Selection -->
                <div v-if="plans.length" class="space-y-2.5 pt-4 border-t border-border-subtle">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-sm font-semibold text-primary-dark">
                            {{ locale === 'ar' ? '3. الباقات المشمولة بالكوبون' : '3. Applicable Plans' }}
                        </h3>
                        <span class="text-xs text-ink-secondary">
                            {{ form.allowed_plan_ids.length
                                ? (locale === 'ar' ? `محدد: ${form.allowed_plan_ids.length}` : `Selected: ${form.allowed_plan_ids.length}`)
                                : (locale === 'ar' ? 'جميع الباقات (افتراضي)' : 'All plans (default)') }}
                        </span>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button
                            type="button"
                            :aria-pressed="!form.allowed_plan_ids.length"
                            @click="form.allowed_plan_ids = []"
                            :class="[
                                'min-h-[40px] px-3.5 py-2 rounded-[5px] border text-xs sm:text-sm transition cursor-pointer inline-flex items-center gap-1.5',
                                !form.allowed_plan_ids.length
                                    ? 'bg-primary text-white border-primary font-semibold'
                                    : 'bg-surface border-border text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                            ]"
                        >
                            <span v-if="!form.allowed_plan_ids.length">✓</span>
                            <span>{{ locale === 'ar' ? 'جميع الباقات' : 'All Plans' }}</span>
                        </button>
                        <button
                            v-for="plan in plans"
                            :key="plan.id"
                            type="button"
                            :aria-pressed="form.allowed_plan_ids.includes(Number(plan.id))"
                            @click="togglePlanId(plan.id)"
                            :class="[
                                'min-h-[40px] px-3.5 py-2 rounded-[5px] border text-xs sm:text-sm transition cursor-pointer inline-flex items-center gap-1.5',
                                form.allowed_plan_ids.includes(Number(plan.id))
                                    ? 'bg-accent text-white border-accent font-semibold'
                                    : 'bg-surface border-border text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                            ]"
                        >
                            <span v-if="form.allowed_plan_ids.includes(Number(plan.id))">✓</span>
                            <span>{{ nameOf(plan) }}</span>
                        </button>
                    </div>
                </div>

                <div class="pt-2 border-t border-border-subtle">
                    <AppButton type="submit" variant="primary" :disabled="form.processing" class="w-full sm:w-auto min-h-[44px]">
                        {{ form.processing ? (locale === 'ar' ? 'جاري الإنشاء...' : 'Creating...') : (locale === 'ar' ? 'إنشاء الكوبون' : 'Create Coupon') }}
                    </AppButton>
                </div>
            </form>
        </AppCard>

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
                            <dd class="mt-0.5 font-bold text-ink tabular-nums">{{ c.type === 'percent' ? `${c.value}%` : `${c.value} SAR` }}</dd>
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
