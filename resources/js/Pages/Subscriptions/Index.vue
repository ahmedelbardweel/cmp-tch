<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';

const props = defineProps({
    plans: Array,
    activeGateways: Array,
    activeSubscription: Object,
    stages: { type: Array, default: () => [] },
    subjects: { type: Array, default: () => [] },
    contentTypes: { type: Array, default: () => [] },
});

const page = usePage();
const { locale } = useLocale();
const perms = computed(() => page.props.auth?.user?.permissions || []);
const canManagePlans = computed(() => perms.value.includes('subscriptions.manage'));

const nameOf = (obj) => (obj ? (locale.value === 'ar' ? obj.name_ar : (obj.name_en || obj.name_ar)) : '');

const selectedGateway = ref(props.activeGateways?.[0]?.code || '');
const planCoupons = reactive({});
const couponPreview = reactive({});
const couponErrors = reactive({});
const checkingPlanId = ref(null);
const showPlanModal = ref(false);
const editingPlanId = ref(null);

const planForm = useForm({
    name_ar: '',
    name_en: '',
    description_ar: '',
    description_en: '',
    price: 99,
    duration_days: 30,
    max_devices: 2,
    allowed_stage_ids: [],
    allowed_subject_ids: [],
    allowed_content_type_ids: [],
    daily_download_limit: '',
    monthly_download_limit: '',
    allow_weekly_distribution: true,
});

const openCreatePlan = () => {
    editingPlanId.value = null;
    planForm.reset();
    planForm.allowed_stage_ids = [];
    planForm.allowed_subject_ids = [];
    planForm.allowed_content_type_ids = [];
    planForm.allow_weekly_distribution = true;
    showPlanModal.value = true;
};

const openEditPlan = (plan) => {
    editingPlanId.value = plan.id;
    planForm.name_ar = plan.name_ar || '';
    planForm.name_en = plan.name_en || '';
    planForm.description_ar = plan.description_ar || '';
    planForm.description_en = plan.description_en || '';
    planForm.price = plan.price;
    planForm.duration_days = plan.duration_days;
    planForm.max_devices = plan.max_devices;
    planForm.allowed_stage_ids = (plan.allowed_stage_ids || []).map(Number);
    planForm.allowed_subject_ids = (plan.allowed_subject_ids || []).map(Number);
    planForm.allowed_content_type_ids = (plan.allowed_content_type_ids || []).map(Number);
    planForm.daily_download_limit = plan.daily_download_limit ?? '';
    planForm.monthly_download_limit = plan.monthly_download_limit ?? '';
    planForm.allow_weekly_distribution = plan.allow_weekly_distribution !== false;
    showPlanModal.value = true;
};

const toggleIdInList = (list, id) => {
    const num = Number(id);
    const idx = list.indexOf(num);
    if (idx === -1) list.push(num);
    else list.splice(idx, 1);
};

const savePlan = () => {
    if (editingPlanId.value) {
        planForm.put(`/subscriptions/plans/${editingPlanId.value}`, {
            preserveScroll: true,
            onSuccess: () => {
                showPlanModal.value = false;
                editingPlanId.value = null;
            },
        });
    } else {
        planForm.post('/subscriptions/plans', {
            preserveScroll: true,
            onSuccess: () => {
                planForm.reset();
                showPlanModal.value = false;
            },
        });
    }
};

const applyCouponForPlan = async (planId) => {
    const code = (planCoupons[planId] || '').trim();
    couponErrors[planId] = '';
    delete couponPreview[planId];

    if (!code) return;

    checkingPlanId.value = planId;
    try {
        const { data } = await axios.post('/coupons/validate', {
            code,
            plan_id: planId,
        });
        couponPreview[planId] = data;
    } catch (err) {
        couponErrors[planId] =
            err.response?.data?.message || (locale.value === 'ar' ? 'الكوبون غير صالح.' : 'Invalid coupon.');
    } finally {
        checkingPlanId.value = null;
    }
};

const subscribeToPlan = (planId) => {
    if (!selectedGateway.value) return;
    router.post('/subscriptions/checkout', {
        plan_id: planId,
        gateway_code: selectedGateway.value,
        coupon_code: (planCoupons[planId] || '').trim() || null,
    });
};

const cancelSub = (id) => {
    if (confirm(locale.value === 'ar' ? 'هل تريد إلغاء هذا الاشتراك؟' : 'Cancel this subscription?')) {
        router.post(`/subscriptions/${id}/cancel`, {}, { preserveScroll: true });
    }
};

const togglePlan = (id) => router.patch(`/subscriptions/plans/${id}/toggle`, {}, { preserveScroll: true });

const stageLabelsFor = (ids) => {
    if (!ids?.length) return locale.value === 'ar' ? 'جميع المراحل' : 'All stages';
    return props.stages
        .filter((s) => ids.map(Number).includes(Number(s.id)))
        .map((s) => nameOf(s))
        .join(' · ');
};

const contentTypeLabelsFor = (ids) => {
    if (!ids?.length) return locale.value === 'ar' ? 'جميع أنواع المحتوى' : 'All content types';
    return props.contentTypes
        .filter((c) => ids.map(Number).includes(Number(c.id)))
        .map((c) => nameOf(c))
        .join(' · ');
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'الاشتراكات والباقات' : 'Subscriptions & Plans'" />

    <AppLayout :title="locale === 'ar' ? 'الاشتراكات والباقات' : 'Subscriptions & Plans'">
        <template #actions>
            <div class="flex items-center gap-2">
                <Link href="/subscriptions/history">
                    <AppButton variant="secondary" size="sm">
                        {{ locale === 'ar' ? 'سجل الاشتراكات' : 'History' }}
                    </AppButton>
                </Link>
                <AppButton v-if="canManagePlans" variant="primary" size="sm" @click="showPlanModal ? (showPlanModal = false) : openCreatePlan()">
                    {{ showPlanModal ? (locale === 'ar' ? 'إغلاق' : 'Close') : (locale === 'ar' ? '+ إضافة باقة' : '+ Add Plan') }}
                </AppButton>
            </div>
        </template>

        <!-- Admin Create / Edit Plan with Content Scope & Download Quotas -->
        <AppCard
            v-if="showPlanModal && canManagePlans"
            :title="editingPlanId
                ? (locale === 'ar' ? 'تعديل خصائص وصلاحيات الباقة' : 'Edit Plan & Content Access')
                : (locale === 'ar' ? 'إضافة باقة اشتراك مخصصة' : 'Add Custom Subscription Plan')"
        >
            <form @submit.prevent="savePlan" class="space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <AppInput v-model="planForm.name_ar" :label="locale === 'ar' ? 'اسم الباقة (عربي)' : 'Plan Name (AR)'" :error="planForm.errors.name_ar" required />
                    <AppInput v-model="planForm.name_en" :label="locale === 'ar' ? 'اسم الباقة (إنجليزي)' : 'Plan Name (EN)'" :error="planForm.errors.name_en" required />
                    <AppInput v-model="planForm.price" type="number" step="0.01" :label="locale === 'ar' ? 'السعر (SAR)' : 'Price (SAR)'" :error="planForm.errors.price" required />
                    <AppInput v-model="planForm.duration_days" type="number" :label="locale === 'ar' ? 'المدة (بالأيام)' : 'Duration (days)'" required />
                    <AppInput v-model="planForm.max_devices" type="number" :label="locale === 'ar' ? 'الأجهزة المسموحة' : 'Max Devices'" required />
                    <AppInput v-model="planForm.description_ar" :label="locale === 'ar' ? 'الوصف المختصر' : 'Short Description'" />
                    <AppInput
                        v-model="planForm.daily_download_limit"
                        type="number"
                        min="1"
                        :label="locale === 'ar' ? 'الحد اليومي للتحميل (فارغ = غير محدود)' : 'Daily Download Limit (blank = unlimited)'"
                    />
                    <AppInput
                        v-model="planForm.monthly_download_limit"
                        type="number"
                        min="1"
                        :label="locale === 'ar' ? 'الحد الشهري للتحميل (فارغ = غير محدود)' : 'Monthly Download Limit (blank = unlimited)'"
                    />
                    <label class="flex items-center gap-2 text-sm text-ink pt-7 cursor-pointer">
                        <input type="checkbox" v-model="planForm.allow_weekly_distribution" class="rounded-[5px] border-border" />
                        <span>{{ locale === 'ar' ? 'تضمين التوزيع الأسبوعي' : 'Include weekly distribution' }}</span>
                    </label>
                </div>

                <!-- Scope: Stages -->
                <div class="space-y-2 pt-3 border-t border-border-subtle">
                    <p class="text-xs font-semibold text-ink-secondary">
                        {{ locale === 'ar' ? 'المراحل التعليمية المشمولة (اتركها فارغة لشمول جميع المراحل):' : 'Allowed Stages (leave empty for all):' }}
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="s in stages"
                            :key="s.id"
                            type="button"
                            @click="toggleIdInList(planForm.allowed_stage_ids, s.id)"
                            :class="[
                                'px-3 py-1.5 rounded-[5px] border text-xs transition cursor-pointer',
                                planForm.allowed_stage_ids.includes(Number(s.id))
                                    ? 'bg-primary text-white border-primary font-medium'
                                    : 'bg-surface border-border text-ink-secondary hover:bg-surface-subtle',
                            ]"
                        >
                            {{ nameOf(s) }}
                        </button>
                    </div>
                </div>

                <!-- Scope: Content Types -->
                <div class="space-y-2">
                    <p class="text-xs font-semibold text-ink-secondary">
                        {{ locale === 'ar' ? 'أنواع المحتوى المسموح بتحميلها (اتركها فارغة لشمول الكل):' : 'Allowed Content Types (leave empty for all):' }}
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="ct in contentTypes"
                            :key="ct.id"
                            type="button"
                            @click="toggleIdInList(planForm.allowed_content_type_ids, ct.id)"
                            :class="[
                                'px-3 py-1.5 rounded-[5px] border text-xs transition cursor-pointer',
                                planForm.allowed_content_type_ids.includes(Number(ct.id))
                                    ? 'bg-accent text-white border-accent font-medium'
                                    : 'bg-surface border-border text-ink-secondary hover:bg-surface-subtle',
                            ]"
                        >
                            {{ nameOf(ct) }}
                        </button>
                    </div>
                </div>

                <!-- Scope: Subjects -->
                <div v-if="subjects.length" class="space-y-2">
                    <p class="text-xs font-semibold text-ink-secondary">
                        {{ locale === 'ar' ? 'المواد الدراسية المشمولة (اختياري — اتركها فارغة لشمول الكل):' : 'Allowed Subjects (optional — leave empty for all):' }}
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="sub in subjects"
                            :key="sub.id"
                            type="button"
                            @click="toggleIdInList(planForm.allowed_subject_ids, sub.id)"
                            :class="[
                                'px-3 py-1.5 rounded-[5px] border text-xs transition cursor-pointer',
                                planForm.allowed_subject_ids.includes(Number(sub.id))
                                    ? 'bg-primary-soft text-primary-dark border-primary font-medium'
                                    : 'bg-surface border-border text-ink-secondary hover:bg-surface-subtle',
                            ]"
                        >
                            {{ nameOf(sub) }}
                        </button>
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-2">
                    <AppButton type="submit" variant="primary" :loading="planForm.processing">
                        {{ editingPlanId ? (locale === 'ar' ? 'حفظ التعديلات' : 'Update Plan') : (locale === 'ar' ? 'حفظ الباقة' : 'Save Plan') }}
                    </AppButton>
                    <AppButton type="button" variant="secondary" @click="showPlanModal = false">
                        {{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}
                    </AppButton>
                </div>
            </form>
        </AppCard>

        <!-- Active Subscription -->
        <AppCard
            v-if="activeSubscription"
            :title="locale === 'ar' ? 'اشتراكك الحالي' : 'Your Active Subscription'"
        >
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="font-semibold text-ink">
                            {{ locale === 'ar' ? activeSubscription.plan?.name_ar : activeSubscription.plan?.name_en }}
                        </span>
                        <AppBadge variant="success">{{ locale === 'ar' ? 'نشط' : 'Active' }}</AppBadge>
                        <AppBadge v-if="activeSubscription.coupon" variant="accent">
                            {{ activeSubscription.coupon.code }}
                        </AppBadge>
                    </div>
                    <p class="text-xs text-ink-muted">
                        {{ locale === 'ar' ? 'ينتهي في:' : 'Expires:' }}
                        {{ new Date(activeSubscription.ends_at).toLocaleDateString() }}
                        — {{ activeSubscription.final_price }} {{ activeSubscription.currency }}
                    </p>
                </div>

                <AppButton variant="secondary" size="sm" @click="cancelSub(activeSubscription.id)">
                    {{ locale === 'ar' ? 'إلغاء الاشتراك' : 'Cancel Subscription' }}
                </AppButton>
            </div>
        </AppCard>

        <!-- Plans Grid -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <AppCard v-for="plan in plans" :key="plan.id">
                <div class="space-y-4 flex flex-col h-full justify-between">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h3 class="text-base font-bold text-primary-dark">
                                    {{ locale === 'ar' ? plan.name_ar : plan.name_en }}
                                </h3>
                                <p class="text-xs text-ink-muted mt-0.5">
                                    {{ locale === 'ar' ? plan.description_ar : plan.description_en }}
                                </p>
                            </div>
                            <AppBadge v-if="!plan.is_active" variant="danger">
                                {{ locale === 'ar' ? 'معطلة' : 'Inactive' }}
                            </AppBadge>
                        </div>

                        <!-- Price -->
                        <div class="py-2 border-y border-border-subtle">
                            <template v-if="couponPreview[plan.id]">
                                <span class="text-xs line-through text-ink-muted me-2">{{ plan.price }} {{ plan.currency }}</span>
                                <span class="text-2xl font-bold text-accent">{{ couponPreview[plan.id].final_price }}</span>
                                <span class="text-xs text-ink-muted ms-1">{{ plan.currency }}</span>
                            </template>
                            <template v-else>
                                <span class="text-2xl font-bold text-primary-dark">{{ plan.price }}</span>
                                <span class="text-xs text-ink-muted ms-1">{{ plan.currency }}</span>
                            </template>
                            <span class="text-xs text-ink-muted block mt-0.5">
                                {{ locale === 'ar' ? `لمدة ${plan.duration_days} يوماً • حتى ${plan.max_devices} أجهزة` : `${plan.duration_days} days • up to ${plan.max_devices} devices` }}
                            </span>
                        </div>

                        <!-- Dynamic Content Scope & Download Quota Summary -->
                        <div class="space-y-1.5 text-xs text-ink-secondary">
                            <div class="flex items-start gap-1.5">
                                <span class="text-accent">✓</span>
                                <span><strong>{{ locale === 'ar' ? 'المراحل:' : 'Stages:' }}</strong> {{ stageLabelsFor(plan.allowed_stage_ids) }}</span>
                            </div>
                            <div class="flex items-start gap-1.5">
                                <span class="text-accent">✓</span>
                                <span><strong>{{ locale === 'ar' ? 'المحتوى:' : 'Content:' }}</strong> {{ contentTypeLabelsFor(plan.allowed_content_type_ids) }}</span>
                            </div>
                            <div class="flex items-start gap-1.5">
                                <span class="text-accent">✓</span>
                                <span>
                                    <strong>{{ locale === 'ar' ? 'التحميل:' : 'Downloads:' }}</strong>
                                    <template v-if="plan.daily_download_limit || plan.monthly_download_limit">
                                        <span v-if="plan.daily_download_limit">{{ plan.daily_download_limit }}/{{ locale === 'ar' ? 'يوم' : 'day' }}</span>
                                        <span v-if="plan.daily_download_limit && plan.monthly_download_limit"> · </span>
                                        <span v-if="plan.monthly_download_limit">{{ plan.monthly_download_limit }}/{{ locale === 'ar' ? 'شهر' : 'mo' }}</span>
                                    </template>
                                    <template v-else>
                                        {{ locale === 'ar' ? 'غير محدود' : 'Unlimited' }}
                                    </template>
                                </span>
                            </div>
                        </div>

                        <ul v-if="(locale === 'ar' ? plan.features_ar : plan.features_en)?.length" class="space-y-1.5 text-xs text-ink-secondary pt-1 border-t border-border-subtle">
                            <li v-for="feat in (locale === 'ar' ? plan.features_ar : plan.features_en)" :key="feat" class="flex items-center gap-1.5">
                                <span class="text-accent">✓</span>
                                <span>{{ feat }}</span>
                            </li>
                        </ul>
                    </div>

                    <div class="space-y-2.5 pt-2 border-t border-border-subtle">
                        <!-- Per-Card Coupon Input Right Above Subscribe Button -->
                        <div class="space-y-1">
                            <form @submit.prevent="applyCouponForPlan(plan.id)" class="flex items-stretch gap-1.5 min-w-0">
                                <input
                                    v-model="planCoupons[plan.id]"
                                    type="text"
                                    :placeholder="locale === 'ar' ? 'كود الخصم (اختياري)' : 'Coupon code (optional)'"
                                    class="flex-1 min-w-0 rounded-[5px] border border-border bg-canvas px-2.5 py-1.5 text-[16px] text-ink placeholder:text-ink-muted focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
                                />
                                <AppButton
                                    type="submit"
                                    variant="soft"
                                    size="sm"
                                    class="shrink-0"
                                    :disabled="checkingPlanId === plan.id || !(planCoupons[plan.id] || '').trim()"
                                >
                                    {{ locale === 'ar' ? 'تطبيق' : 'Apply' }}
                                </AppButton>
                            </form>
                            <p v-if="couponPreview[plan.id]" class="text-xs text-success">
                                {{ couponPreview[plan.id].message }} (-{{ couponPreview[plan.id].discount_amount }} {{ plan.currency }})
                            </p>
                            <p v-else-if="couponErrors[plan.id]" class="text-xs text-danger">
                                {{ couponErrors[plan.id] }}
                            </p>
                        </div>

                        <AppButton
                            variant="primary"
                            class="w-full"
                            :disabled="!plan.is_active || !selectedGateway"
                            @click="subscribeToPlan(plan.id)"
                        >
                            {{ locale === 'ar' ? 'اشترك وادفع الآن' : 'Subscribe & Pay' }}
                        </AppButton>

                        <div v-if="canManagePlans" class="grid grid-cols-2 gap-1.5">
                            <AppButton variant="secondary" size="sm" @click="openEditPlan(plan)">
                                {{ locale === 'ar' ? 'تعديل الصلاحيات' : 'Edit Scope' }}
                            </AppButton>
                            <AppButton variant="soft" size="sm" @click="togglePlan(plan.id)">
                                {{ plan.is_active ? (locale === 'ar' ? 'تعطيل' : 'Disable') : (locale === 'ar' ? 'تفعيل' : 'Enable') }}
                            </AppButton>
                        </div>
                    </div>
                </div>
            </AppCard>
        </div>
    </AppLayout>
</template>
