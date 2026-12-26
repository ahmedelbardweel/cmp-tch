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
            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                <Link href="/subscriptions/history" class="flex-1 sm:flex-initial">
                    <AppButton variant="secondary" size="sm" class="w-full sm:w-auto min-h-[42px] sm:min-h-0">
                        {{ locale === 'ar' ? 'سجل الاشتراكات' : 'History' }}
                    </AppButton>
                </Link>
                <AppButton v-if="canManagePlans" variant="primary" size="sm" class="flex-1 sm:flex-initial min-h-[42px] sm:min-h-0" @click="showPlanModal ? (showPlanModal = false) : openCreatePlan()">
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
            :subtitle="locale === 'ar' ? 'حدّد السعر والمدة ثم خصّص حدود التحميل والمراحل وأنواع المحتوى المشمولة.' : 'Set pricing and duration, then customize download quotas and allowed content scope.'"
        >
            <form @submit.prevent="savePlan" class="space-y-5">
                <!-- Group 1: Basic Info & Pricing -->
                <div class="space-y-3">
                    <h3 class="text-sm font-semibold text-primary-dark">
                        {{ locale === 'ar' ? '1. البيانات الأساسية والسعر والمدة' : '1. Basic Details, Price & Duration' }}
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                        <AppInput v-model="planForm.name_ar" :label="locale === 'ar' ? 'اسم الباقة (عربي)' : 'Plan Name (AR)'" :error="planForm.errors.name_ar" required />
                        <AppInput v-model="planForm.name_en" :label="locale === 'ar' ? 'اسم الباقة (إنجليزي)' : 'Plan Name (EN)'" :error="planForm.errors.name_en" required />
                        <AppInput v-model="planForm.price" type="number" step="0.01" :label="locale === 'ar' ? 'السعر (SAR)' : 'Price (SAR)'" :error="planForm.errors.price" required />
                        <AppInput v-model="planForm.duration_days" type="number" :label="locale === 'ar' ? 'المدة (بالأيام)' : 'Duration (days)'" :error="planForm.errors.duration_days" required />
                        <AppInput v-model="planForm.max_devices" type="number" :label="locale === 'ar' ? 'الأجهزة المسموحة' : 'Max Devices'" :error="planForm.errors.max_devices" required />
                        <AppInput v-model="planForm.description_ar" :label="locale === 'ar' ? 'الوصف المختصر' : 'Short Description'" :error="planForm.errors.description_ar" />
                    </div>
                </div>

                <!-- Group 2: Download Limits & Weekly Plan -->
                <div class="space-y-3 pt-4 border-t border-border-subtle">
                    <h3 class="text-sm font-semibold text-primary-dark">
                        {{ locale === 'ar' ? '2. حدود التحميل والميزات الإضافية' : '2. Download Limits & Extras' }}
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <AppInput
                            v-model="planForm.daily_download_limit"
                            type="number"
                            min="1"
                            :label="locale === 'ar' ? 'الحد اليومي للتحميل (اتركه فارغاً = غير محدود)' : 'Daily Download Limit (blank = unlimited)'"
                            :error="planForm.errors.daily_download_limit"
                        />
                        <AppInput
                            v-model="planForm.monthly_download_limit"
                            type="number"
                            min="1"
                            :label="locale === 'ar' ? 'الحد الشهري للتحميل (اتركه فارغاً = غير محدود)' : 'Monthly Download Limit (blank = unlimited)'"
                            :error="planForm.errors.monthly_download_limit"
                        />
                    </div>
                    <label class="flex items-center gap-3 min-h-[44px] px-3.5 py-2.5 rounded-[5px] border border-border bg-canvas text-sm text-ink cursor-pointer">
                        <input type="checkbox" v-model="planForm.allow_weekly_distribution" class="w-4 h-4 rounded-[5px] border-border shrink-0" />
                        <span>{{ locale === 'ar' ? 'تضمين التوزيع الأسبوعي للمناهج ضمن الباقة' : 'Include weekly curriculum distribution in this plan' }}</span>
                    </label>
                </div>

                <!-- Group 3: Content Access Scope -->
                <div class="space-y-4 pt-4 border-t border-border-subtle">
                    <h3 class="text-sm font-semibold text-primary-dark">
                        {{ locale === 'ar' ? '3. نطاق الصلاحيات والمحتوى المشمول' : '3. Content Access Scope' }}
                    </h3>

                    <!-- Scope: Stages -->
                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-xs sm:text-sm font-medium text-ink">
                                {{ locale === 'ar' ? 'المراحل التعليمية المشمولة' : 'Allowed Stages' }}
                            </p>
                            <span class="text-xs text-ink-secondary">
                                {{ planForm.allowed_stage_ids.length
                                    ? (locale === 'ar' ? `محدد: ${planForm.allowed_stage_ids.length}` : `Selected: ${planForm.allowed_stage_ids.length}`)
                                    : (locale === 'ar' ? 'جميع المراحل (افتراضي)' : 'All stages (default)') }}
                            </span>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="s in stages"
                                :key="s.id"
                                type="button"
                                :aria-pressed="planForm.allowed_stage_ids.includes(Number(s.id))"
                                @click="toggleIdInList(planForm.allowed_stage_ids, s.id)"
                                :class="[
                                    'min-h-[40px] px-3.5 py-2 rounded-[5px] border text-xs sm:text-sm transition cursor-pointer inline-flex items-center gap-1.5',
                                    planForm.allowed_stage_ids.includes(Number(s.id))
                                        ? 'bg-primary text-white border-primary font-semibold'
                                        : 'bg-surface border-border text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                                ]"
                            >
                                <span v-if="planForm.allowed_stage_ids.includes(Number(s.id))">✓</span>
                                <span>{{ nameOf(s) }}</span>
                            </button>
                        </div>
                    </div>

                    <!-- Scope: Content Types -->
                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-xs sm:text-sm font-medium text-ink">
                                {{ locale === 'ar' ? 'أنواع المحتوى المسموح بتحميلها' : 'Allowed Content Types' }}
                            </p>
                            <span class="text-xs text-ink-secondary">
                                {{ planForm.allowed_content_type_ids.length
                                    ? (locale === 'ar' ? `محدد: ${planForm.allowed_content_type_ids.length}` : `Selected: ${planForm.allowed_content_type_ids.length}`)
                                    : (locale === 'ar' ? 'جميع الأنواع (افتراضي)' : 'All types (default)') }}
                            </span>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="ct in contentTypes"
                                :key="ct.id"
                                type="button"
                                :aria-pressed="planForm.allowed_content_type_ids.includes(Number(ct.id))"
                                @click="toggleIdInList(planForm.allowed_content_type_ids, ct.id)"
                                :class="[
                                    'min-h-[40px] px-3.5 py-2 rounded-[5px] border text-xs sm:text-sm transition cursor-pointer inline-flex items-center gap-1.5',
                                    planForm.allowed_content_type_ids.includes(Number(ct.id))
                                        ? 'bg-accent text-white border-accent font-semibold'
                                        : 'bg-surface border-border text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                                ]"
                            >
                                <span v-if="planForm.allowed_content_type_ids.includes(Number(ct.id))">✓</span>
                                <span>{{ nameOf(ct) }}</span>
                            </button>
                        </div>
                    </div>

                    <!-- Scope: Subjects -->
                    <div v-if="subjects.length" class="space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-xs sm:text-sm font-medium text-ink">
                                {{ locale === 'ar' ? 'المواد الدراسية المشمولة (اختياري)' : 'Allowed Subjects (optional)' }}
                            </p>
                            <span class="text-xs text-ink-secondary">
                                {{ planForm.allowed_subject_ids.length
                                    ? (locale === 'ar' ? `محدد: ${planForm.allowed_subject_ids.length}` : `Selected: ${planForm.allowed_subject_ids.length}`)
                                    : (locale === 'ar' ? 'جميع المواد (افتراضي)' : 'All subjects (default)') }}
                            </span>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="sub in subjects"
                                :key="sub.id"
                                type="button"
                                :aria-pressed="planForm.allowed_subject_ids.includes(Number(sub.id))"
                                @click="toggleIdInList(planForm.allowed_subject_ids, sub.id)"
                                :class="[
                                    'min-h-[40px] px-3.5 py-2 rounded-[5px] border text-xs sm:text-sm transition cursor-pointer inline-flex items-center gap-1.5',
                                    planForm.allowed_subject_ids.includes(Number(sub.id))
                                        ? 'bg-primary-soft text-primary-dark border-primary font-semibold'
                                        : 'bg-surface border-border text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                                ]"
                            >
                                <span v-if="planForm.allowed_subject_ids.includes(Number(sub.id))">✓</span>
                                <span>{{ nameOf(sub) }}</span>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center gap-2 pt-2 border-t border-border-subtle">
                    <AppButton type="submit" variant="primary" :disabled="planForm.processing" class="w-full sm:w-auto min-h-[44px]">
                        {{ editingPlanId ? (locale === 'ar' ? 'حفظ التعديلات' : 'Update Plan') : (locale === 'ar' ? 'حفظ الباقة' : 'Save Plan') }}
                    </AppButton>
                    <AppButton type="button" variant="secondary" class="w-full sm:w-auto min-h-[44px]" @click="showPlanModal = false">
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
                            <div class="min-w-0">
                                <h3 class="text-lg font-bold text-primary-dark">
                                    {{ locale === 'ar' ? plan.name_ar : plan.name_en }}
                                </h3>
                                <p v-if="locale === 'ar' ? plan.description_ar : plan.description_en" class="text-sm text-ink-secondary mt-1 leading-relaxed">
                                    {{ locale === 'ar' ? plan.description_ar : plan.description_en }}
                                </p>
                            </div>
                            <AppBadge v-if="!plan.is_active" variant="danger" class="shrink-0">
                                {{ locale === 'ar' ? 'معطلة' : 'Inactive' }}
                            </AppBadge>
                        </div>

                        <!-- Price & Duration -->
                        <div class="py-3 border-y border-border-subtle space-y-2">
                            <div class="flex items-baseline gap-1.5 flex-wrap">
                                <template v-if="couponPreview[plan.id]">
                                    <span class="text-sm line-through text-ink-muted tabular-nums">{{ plan.price }}</span>
                                    <span class="text-2xl sm:text-3xl font-bold text-accent tabular-nums">{{ couponPreview[plan.id].final_price }}</span>
                                    <span class="text-sm font-semibold text-ink-secondary">{{ plan.currency }}</span>
                                </template>
                                <template v-else>
                                    <span class="text-2xl sm:text-3xl font-bold text-primary-dark tabular-nums">{{ plan.price }}</span>
                                    <span class="text-sm font-semibold text-ink-secondary">{{ plan.currency }}</span>
                                </template>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5 text-xs font-medium text-ink-secondary">
                                <span class="px-2.5 py-1 rounded-[5px] bg-surface-subtle border border-border-subtle">
                                    {{ locale === 'ar' ? `المدة: ${plan.duration_days} يوماً` : `Duration: ${plan.duration_days} days` }}
                                </span>
                                <span class="px-2.5 py-1 rounded-[5px] bg-surface-subtle border border-border-subtle">
                                    {{ locale === 'ar' ? `حتى ${plan.max_devices} أجهزة` : `Up to ${plan.max_devices} devices` }}
                                </span>
                            </div>
                        </div>

                        <!-- Dynamic Content Scope & Download Quota Summary -->
                        <div class="space-y-2 text-xs sm:text-sm text-ink-secondary">
                            <div class="flex items-start gap-2">
                                <span class="text-accent font-bold shrink-0">✓</span>
                                <span><strong class="text-ink">{{ locale === 'ar' ? 'المراحل:' : 'Stages:' }}</strong> {{ stageLabelsFor(plan.allowed_stage_ids) }}</span>
                            </div>
                            <div class="flex items-start gap-2">
                                <span class="text-accent font-bold shrink-0">✓</span>
                                <span><strong class="text-ink">{{ locale === 'ar' ? 'المحتوى:' : 'Content:' }}</strong> {{ contentTypeLabelsFor(plan.allowed_content_type_ids) }}</span>
                            </div>
                            <div class="flex items-start gap-2">
                                <span class="text-accent font-bold shrink-0">✓</span>
                                <span>
                                    <strong class="text-ink">{{ locale === 'ar' ? 'التحميل:' : 'Downloads:' }}</strong>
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

                        <ul v-if="(locale === 'ar' ? plan.features_ar : plan.features_en)?.length" class="space-y-2 text-xs sm:text-sm text-ink-secondary pt-2 border-t border-border-subtle">
                            <li v-for="feat in (locale === 'ar' ? plan.features_ar : plan.features_en)" :key="feat" class="flex items-start gap-2">
                                <span class="text-accent font-bold shrink-0">✓</span>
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

                        <div v-if="canManagePlans" class="pt-3 border-t border-dashed border-border space-y-2">
                            <p class="text-[11px] font-semibold text-ink-muted uppercase tracking-wide">
                                {{ locale === 'ar' ? 'إدارة الباقة (للأدمن)' : 'Plan Management (Admin)' }}
                            </p>
                            <div class="grid grid-cols-1 min-[360px]:grid-cols-2 gap-2">
                                <AppButton variant="secondary" size="sm" class="min-h-[40px] sm:min-h-0" @click="openEditPlan(plan)">
                                    {{ locale === 'ar' ? 'تعديل الصلاحيات' : 'Edit Scope' }}
                                </AppButton>
                                <AppButton variant="soft" size="sm" class="min-h-[40px] sm:min-h-0" @click="togglePlan(plan.id)">
                                    {{ plan.is_active ? (locale === 'ar' ? 'تعطيل الباقة' : 'Disable Plan') : (locale === 'ar' ? 'تفعيل الباقة' : 'Enable Plan') }}
                                </AppButton>
                            </div>
                        </div>
                    </div>
                </div>
            </AppCard>
        </div>
    </AppLayout>
</template>
