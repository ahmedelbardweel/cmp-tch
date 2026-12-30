<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { useNames } from '../../composables/useNames';
import { groupTypes } from '../../utils/fileTypeGroups';
import { wantsAdd } from '../../utils/quickAdd';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import ActionBar from '../../Components/UI/ActionBar.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import ActiveSubscriptions from '../../Components/Content/ActiveSubscriptions.vue';
import SubjectPicks from '../../Components/Content/SubjectPicks.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import AppIcon from '../../Components/UI/AppIcon.vue';

const props = defineProps({
    plans: Array,
    activeGateways: Array,
    activeSubscriptions: { type: Array, default: () => [] },
    available: { type: Array, default: () => [] },
    courses: { type: Array, default: () => [] },
    stages: { type: Array, default: () => [] },
    subjects: { type: Array, default: () => [] },
    contentTypes: { type: Array, default: () => [] },
    partlyFree: { type: Array, default: () => [] },
});

const page = usePage();
const { locale, you } = useNames();
const perms = computed(() => page.props.auth?.user?.permissions || []);
const canManagePlans = computed(() => perms.value.includes('subscriptions.manage'));

const nameOf = (obj) => (obj ? (locale.value === 'ar' ? obj.name_ar : (obj.name_en || obj.name_ar)) : '');

const grades = computed(() => props.stages.flatMap((s) => s.grades || []));
const scopeChip = (on) => [
    'min-h-[40px] px-3.5 py-2 rounded-[5px] border text-xs sm:text-sm transition cursor-pointer',
    on ? 'bg-primary text-white border-primary font-semibold' : 'bg-surface border-border text-ink-secondary hover:bg-surface-subtle hover:text-ink',
];

const planSubjects = reactive({});
const needsSubjects = (plan) => Boolean(plan.subjects_limit && plan.covers_content !== false);
const pickingPlanId = ref(null);
const couponPlanId = ref(null);

const pageTitle = computed(() => (canManagePlans.value
    ? (locale.value === 'ar' ? 'الباقات' : 'Plans')
    : (locale.value === 'ar' ? 'اشتراكي' : 'My Subscription')));
const pageIntro = computed(() => {
    const ar = locale.value === 'ar';
    if (canManagePlans.value) return ar ? 'أضف باقات الاشتراك وحدد سعر كل باقة وما تفتحه للمعلم.' : 'Add plans and set the price and what each one opens.';
    if (props.activeSubscriptions.length) return you('هنا ما اشتركت فيه ومتى ينتهي، ويمكنك التجديد أو إضافة باقة.', 'هنا ما اشتركتِ فيه ومتى ينتهي، ويمكنكِ التجديد أو إضافة باقة.', 'What you are subscribed to and when it ends. Renew or add a plan here.');
    return you('قارن بين المجاني والاشتراك، ثم اختر الباقة المناسبة لك وادفع.', 'قارني بين المجاني والاشتراك، ثم اختاري الباقة المناسبة لكِ وادفعي.', 'Compare free and paid, then choose the plan that suits you.');
});

// Follows the rules the admin set for free content
const comparison = computed(() => {
    const ar = locale.value === 'ar';
    const yes = ar ? 'نعم' : 'Yes';
    const groups = groupTypes(props.contentTypes, locale.value).map((group) => ({
        ...group,
        rows: group.types.map((type) => ({
            name: nameOf(type),
            free: (ar && type.free_note_ar) || (type.free_scope === 'all' ? yes : props.partlyFree.includes(type.id) ? (ar ? 'بعض الملفات' : 'Some files') : '—'),
            paid: (ar && type.paid_note_ar) || yes,
        })),
    }));
    if (props.courses.length) {
        groups.push({ key: 'courses', name: ar ? 'الرخصة المهنية' : 'Professional licence', rows: [{ name: ar ? 'الدورات' : 'Courses', free: ar ? 'دروس تجريبية' : 'Sample lessons', paid: ar ? 'حسب الباقة' : 'Depends on the plan' }] });
    }
    return groups;
});

const openGroups = ref(new Set(['lesson']));
const toggleGroup = (key) => {
    const next = new Set(openGroups.value);
    next.has(key) ? next.delete(key) : next.add(key);
    openGroups.value = next;
};

const selectedGateway = ref(props.activeGateways?.[0]?.code || '');
const planCoupons = reactive({});
const couponPreview = reactive({});
const couponErrors = reactive({});
const checkingPlanId = ref(null);
const showPlanModal = ref(wantsAdd(page.url));
const editingPlanId = ref(null);

const planForm = useForm({
    name_ar: '',
    name_en: '',
    description_ar: '',
    description_en: '',
    price: 99,
    duration_days: 30,
    max_devices: 2,
    covers_content: true,
    subjects_limit: '',
    allowed_grade_ids: [],
    includes_courses: true,
    allowed_course_ids: [],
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
    planForm.allowed_grade_ids = [];
    planForm.allowed_course_ids = [];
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
    planForm.covers_content = plan.covers_content !== false;
    planForm.subjects_limit = plan.subjects_limit ?? '';
    planForm.allowed_grade_ids = (plan.allowed_grade_ids || []).map(Number);
    planForm.includes_courses = plan.includes_courses !== false;
    planForm.allowed_course_ids = (plan.allowed_course_ids || []).map(Number);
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

const subscribeToPlan = (plan) => {
    const planId = plan.id;
    if (!selectedGateway.value) return;
    if (needsSubjects(plan) && !planSubjects[planId]?.length) {
        pickingPlanId.value = planId;
        return;
    }
    router.post('/subscriptions/checkout', {
        plan_id: planId,
        gateway_code: selectedGateway.value,
        subjects: needsSubjects(plan) ? planSubjects[planId] : [],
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

const gradeLabelsFor = (plan) => (plan.allowed_grade_ids?.length
    ? grades.value.filter((g) => plan.allowed_grade_ids.map(Number).includes(g.id)).map(nameOf).join(' · ')
    : stageLabelsFor(plan.allowed_stage_ids));

const courseLabelsFor = (plan) => {
    if (!plan.allowed_course_ids?.length) return locale.value === 'ar' ? 'جميع الدورات' : 'All courses';
    return props.courses.filter((c) => plan.allowed_course_ids.map(Number).includes(c.id)).map((c) => (locale.value === 'ar' ? c.title_ar : (c.title_en || c.title_ar))).join(' · ');
};

const contentTypeLabelsFor = (ids) => {
    if (!ids?.length) return locale.value === 'ar' ? 'جميع الخدمات' : 'All services';
    return props.contentTypes
        .filter((c) => ids.map(Number).includes(Number(c.id)))
        .map((c) => nameOf(c))
        .join(' · ');
};
</script>

<template>
    <Head :title="pageTitle" />

    <AppLayout :title="pageTitle" :intro="pageIntro">
        <template #actions>
            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                <Link href="/subscriptions/history" class="flex-1 sm:flex-initial">
                    <AppButton variant="secondary" size="sm" class="w-full sm:w-auto min-h-[42px] sm:min-h-0">
                        {{ canManagePlans ? (locale === 'ar' ? 'المشتركون' : 'Subscribers') : (locale === 'ar' ? 'اشتراكاتي السابقة' : 'Past subscriptions') }}
                    </AppButton>
                </Link>
                <AppButton v-if="canManagePlans" data-tour="add" variant="primary" size="sm" class="flex-1 sm:flex-initial min-h-[42px] sm:min-h-0" @click="showPlanModal ? (showPlanModal = false) : openCreatePlan()">
                    {{ showPlanModal ? (locale === 'ar' ? 'إغلاق' : 'Close') : (locale === 'ar' ? '+ إضافة باقة' : '+ Add Plan') }}
                </AppButton>
            </div>
        </template>

        <!-- Admin Create / Edit Plan with Content Scope & Download Quotas -->
        <AppCard
            v-if="showPlanModal && canManagePlans"
            data-tour="form"
            :title="editingPlanId
                ? (locale === 'ar' ? 'تعديل خصائص وصلاحيات الباقة' : 'Edit Plan & Content Access')
                : (locale === 'ar' ? 'إضافة باقة اشتراك مخصصة' : 'Add Custom Subscription Plan')"
            :subtitle="locale === 'ar' ? 'حدّد السعر والمدة ثم خصّص حدود التحميل والمراحل والخدمات المشمولة.' : 'Set pricing and duration, then customize download quotas and allowed content scope.'"
        >
            <form @submit.prevent="savePlan" class="space-y-5">
                <!-- Group 1: Basic Info & Pricing -->
                <div class="space-y-3">
                    <h3 class="text-sm font-semibold text-primary-dark">
                        {{ locale === 'ar' ? '1. البيانات الأساسية والسعر والمدة' : '1. Basic Details, Price & Duration' }}
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                        <AppInput v-model="planForm.name_ar" placeholder="مثال: باقة المهارات الرقمية" :label="locale === 'ar' ? 'اسم الباقة (عربي)' : 'Plan Name (AR)'" :error="planForm.errors.name_ar" required />
                        <AppInput v-model="planForm.name_en" placeholder="e.g. Digital Skills plan" :label="locale === 'ar' ? 'اسم الباقة (إنجليزي)' : 'Plan Name (EN)'" :error="planForm.errors.name_en" required />
                        <AppInput v-model="planForm.price" type="number" step="0.01" :placeholder="locale === 'ar' ? 'مثال: 99' : 'e.g. 99'" :label="locale === 'ar' ? 'السعر (SAR)' : 'Price (SAR)'" :error="planForm.errors.price" required />
                        <AppInput v-model="planForm.duration_days" type="number" :placeholder="locale === 'ar' ? 'مثال: 120' : 'e.g. 120'" :label="locale === 'ar' ? 'المدة (بالأيام)' : 'Duration (days)'" :error="planForm.errors.duration_days" required />
                        <AppInput v-model="planForm.max_devices" type="number" :placeholder="locale === 'ar' ? 'مثال: 2' : 'e.g. 2'" :label="locale === 'ar' ? 'الأجهزة المسموحة' : 'Max Devices'" :error="planForm.errors.max_devices" required />
                        <AppInput v-model="planForm.description_ar" placeholder="مثال: ملفات مقرر واحد لفصل دراسي كامل" :label="locale === 'ar' ? 'الوصف المختصر' : 'Short Description'" :error="planForm.errors.description_ar" />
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
                            :placeholder="locale === 'ar' ? 'مثال: 20' : 'e.g. 20'"
                            :label="locale === 'ar' ? 'الحد اليومي للتحميل (اتركه فارغاً = غير محدود)' : 'Daily Download Limit (blank = unlimited)'"
                            :error="planForm.errors.daily_download_limit"
                        />
                        <AppInput
                            v-model="planForm.monthly_download_limit"
                            type="number"
                            min="1"
                            :placeholder="locale === 'ar' ? 'مثال: 200' : 'e.g. 200'"
                            :label="locale === 'ar' ? 'الحد الشهري للتحميل (اتركه فارغاً = غير محدود)' : 'Monthly Download Limit (blank = unlimited)'"
                            :error="planForm.errors.monthly_download_limit"
                        />
                    </div>
                    <label class="flex items-center gap-3 min-h-[44px] px-3.5 py-2.5 rounded-[5px] border border-border bg-canvas text-sm text-ink cursor-pointer">
                        <input type="checkbox" v-model="planForm.allow_weekly_distribution" class="w-4 h-4 rounded-[5px] border-border shrink-0" />
                        <span>{{ locale === 'ar' ? 'تضمين توزيع المنهج ضمن الباقة' : 'Include weekly curriculum distribution in this plan' }}</span>
                    </label>
                </div>

                <!-- Group 3: Content Access Scope -->
                <div class="space-y-4 pt-4 border-t border-border-subtle">
                    <h3 class="text-sm font-semibold text-primary-dark">
                        {{ locale === 'ar' ? '3. ما تشمله الباقة' : '3. What the plan includes' }}
                    </h3>

                    <!-- What the plan sells -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="flex items-center gap-3 min-h-[44px] px-3.5 py-2.5 rounded-[5px] border border-border bg-canvas text-sm text-ink cursor-pointer">
                            <input v-model="planForm.covers_content" type="checkbox" class="w-4 h-4 shrink-0" />
                            <span>{{ locale === 'ar' ? 'تشمل ملفات المواد' : 'Includes subject files' }}</span>
                        </label>
                        <label class="flex items-center gap-3 min-h-[44px] px-3.5 py-2.5 rounded-[5px] border border-border bg-canvas text-sm text-ink cursor-pointer">
                            <input v-model="planForm.includes_courses" type="checkbox" class="w-4 h-4 shrink-0" />
                            <span>{{ locale === 'ar' ? 'تشمل الرخصة المهنية' : 'Includes the professional licence' }}</span>
                        </label>
                    </div>
                    <p class="text-xs text-ink-secondary">
                        {{ locale === 'ar'
                            ? 'لبيع الدورة لوحدها ألغِ «ملفات المواد». ولفصلها عن المشتركين الجدد ألغِ «الرخصة المهنية»، ويحتفظ بها من اشترك قبل ذلك.'
                            : 'To sell a course alone, untick subject files. Unticking the licence affects new subscribers only.' }}
                    </p>
                    <p v-if="planForm.errors.covers_content" class="text-xs text-danger">{{ planForm.errors.covers_content }}</p>

                    <div v-if="planForm.includes_courses && courses.length" class="space-y-2">
                        <p class="text-xs sm:text-sm font-medium text-ink">
                            {{ locale === 'ar' ? 'الدورات المشمولة (بدون اختيار = جميع الدورات)' : 'Included courses (none selected = all)' }}
                        </p>
                        <div class="flex flex-wrap gap-2">
                            <button v-for="c in courses" :key="c.id" type="button" :aria-pressed="planForm.allowed_course_ids.includes(c.id)" :class="scopeChip(planForm.allowed_course_ids.includes(c.id))" @click="toggleIdInList(planForm.allowed_course_ids, c.id)">
                                {{ planForm.allowed_course_ids.includes(c.id) ? '✓ ' : '' }}{{ locale === 'ar' ? c.title_ar : (c.title_en || c.title_ar) }}
                            </button>
                        </div>
                    </div>

                    <template v-if="planForm.covers_content">
                    <div class="sm:max-w-md">
                        <AppInput v-model="planForm.subjects_limit" type="number" min="1" :placeholder="locale === 'ar' ? 'مثال: 1' : 'e.g. 1'" :label="locale === 'ar' ? 'عدد المقررات التي يختارها المعلم (فارغ = جميع المقررات المشمولة)' : 'Subjects the teacher picks (blank = everything included)'" :error="planForm.errors.subjects_limit" />
                    </div>

                    <div class="space-y-2">
                        <p class="text-xs sm:text-sm font-medium text-ink">
                            {{ locale === 'ar' ? 'الصفوف المشمولة (بدون اختيار = جميع الصفوف)' : 'Included grades (none selected = all)' }}
                        </p>
                        <div class="flex flex-wrap gap-2">
                            <button v-for="g in grades" :key="g.id" type="button" :aria-pressed="planForm.allowed_grade_ids.includes(g.id)" :class="scopeChip(planForm.allowed_grade_ids.includes(g.id))" @click="toggleIdInList(planForm.allowed_grade_ids, g.id)">
                                {{ planForm.allowed_grade_ids.includes(g.id) ? '✓ ' : '' }}{{ nameOf(g) }}
                            </button>
                        </div>
                    </div>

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
                                {{ locale === 'ar' ? 'الخدمات المشمولة' : 'Included services' }}
                            </p>
                            <span class="text-xs text-ink-secondary">
                                {{ planForm.allowed_content_type_ids.length
                                    ? (locale === 'ar' ? `محدد: ${planForm.allowed_content_type_ids.length}` : `Selected: ${planForm.allowed_content_type_ids.length}`)
                                    : (locale === 'ar' ? 'جميع الخدمات (افتراضي)' : 'All services (default)') }}
                            </span>
                        </div>
                        <div v-for="group in groupTypes(contentTypes, locale)" :key="group.key" class="space-y-1.5">
                            <p class="text-xs text-ink-secondary">{{ group.name }}</p>
                            <div class="flex flex-wrap gap-2">
                                <button
                                    v-for="ct in group.types"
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
                    </template>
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

        <AppCard data-tour="status" v-if="activeSubscriptions.length" :title="locale === 'ar' ? 'اشتراكاتك الحالية' : 'Your active subscriptions'">
            <ActiveSubscriptions :subscriptions="activeSubscriptions" :stages="stages" :available="available" @cancel="cancelSub" />
            <p class="text-xs text-ink-secondary mt-3">{{ locale === 'ar' ? 'يمكنك إضافة اشتراك آخر دون أن يتأثر الحالي، وتجديد الباقة نفسها يضيف مدتها بعد انتهاء الحالية.' : 'Adding another subscription keeps the current one. Renewing the same plan adds its days at the end.' }}</p>
        </AppCard>

        <!-- Where a teacher without a subscription stands, and what one adds -->
        <AppCard
            v-else-if="!canManagePlans"
            data-tour="status"
            :title="locale === 'ar' ? 'وضعك الآن: حساب مجاني' : 'You are on a free account'"
            :subtitle="you('هذا ما تحمّله الآن في كل مادة، وما يفتحه لك الاشتراك.', 'هذا ما تحمّلينه الآن في كل مادة، وما يفتحه لكِ الاشتراك.', 'What you can download now in each subject, and what a subscription opens.')"
            :padding="false"
        >
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-xs text-ink-secondary border-b border-border-subtle">
                        <th scope="col" class="px-4 sm:px-5 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'المحتوى' : 'Content' }}</th>
                        <th scope="col" class="px-2 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'المجاني' : 'Free' }}</th>
                        <th scope="col" class="px-4 sm:px-5 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'المشترك' : 'Subscriber' }}</th>
                    </tr>
                </thead>
                <tbody v-for="group in comparison" :key="group.key" class="divide-y divide-border-subtle border-b border-border-subtle">
                    <tr>
                        <th colspan="3" scope="colgroup" class="p-0">
                            <button type="button" :aria-expanded="openGroups.has(group.key)" class="w-full min-h-[48px] px-4 sm:px-5 flex items-center gap-2.5 text-start font-bold text-ink cursor-pointer" @click="toggleGroup(group.key)">
                                <AppIcon name="chevronDown" size="w-4 h-4" :class="['shrink-0 text-ink-muted transition-transform', openGroups.has(group.key) ? 'rotate-180' : '']" />
                                <span class="flex-1">{{ group.name }}</span>
                                <span class="text-xs font-normal text-ink-muted tabular-nums">{{ group.rows.length }}</span>
                            </button>
                        </th>
                    </tr>
                    <template v-if="openGroups.has(group.key)">
                        <tr v-for="row in group.rows" :key="row.name" class="bg-surface-subtle">
                            <th scope="row" class="px-4 sm:px-5 py-2.5 text-start font-medium text-ink">{{ row.name }}</th>
                            <td class="px-2 py-2.5 text-ink-secondary">{{ row.free }}</td>
                            <td class="px-4 sm:px-5 py-2.5 font-medium text-success">{{ row.paid }}</td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </AppCard>

        <!-- Plans Grid -->
        <h2 v-if="!canManagePlans && plans.length" class="text-base font-bold text-ink">{{ activeSubscriptions.length ? (you('أضف باقة أو جدّد', 'أضيفي باقة أو جدّدي', 'Add a plan or renew')) : (you('اختر باقتك', 'اختاري باقتك', 'Choose your plan')) }}</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <AppCard v-for="plan in plans" data-tour="plan" :key="plan.id" class="flex flex-col [&>div]:flex-1 [&>div]:flex [&>div]:flex-col">
                <div class="space-y-4 flex flex-col flex-1 justify-between">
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
                            <div v-if="plan.includes_courses !== false" class="flex items-start gap-2">
                                <span class="text-accent font-bold shrink-0">✓</span>
                                <span><strong class="text-ink">{{ locale === 'ar' ? 'الرخصة المهنية:' : 'Professional licence:' }}</strong> {{ courseLabelsFor(plan) }}</span>
                            </div>
                            <template v-if="plan.covers_content !== false">
                            <div class="flex items-start gap-2">
                                <span class="text-accent font-bold shrink-0">✓</span>
                                <span v-if="plan.subjects_limit"><strong class="text-ink">{{ locale === 'ar' ? 'المقررات:' : 'Subjects:' }}</strong> {{ locale === 'ar' ? `تختار حتى ${plan.subjects_limit}` : `you pick up to ${plan.subjects_limit}` }} — {{ gradeLabelsFor(plan) }}</span>
                                <span v-else-if="plan.allowed_grade_ids?.length"><strong class="text-ink">{{ locale === 'ar' ? 'الصفوف:' : 'Grades:' }}</strong> {{ gradeLabelsFor(plan) }}</span>
                                <span v-else><strong class="text-ink">{{ locale === 'ar' ? 'المراحل:' : 'Stages:' }}</strong> {{ stageLabelsFor(plan.allowed_stage_ids) }}</span>
                            </div>
                            <div class="flex items-start gap-2">
                                <span class="text-accent font-bold shrink-0">✓</span>
                                <span><strong class="text-ink">{{ locale === 'ar' ? 'الملفات:' : 'Files:' }}</strong> {{ contentTypeLabelsFor(plan.allowed_content_type_ids) }}</span>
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
                            </template>
                        </div>

                        <ul v-if="(locale === 'ar' ? plan.features_ar : plan.features_en)?.length" class="space-y-2 text-xs sm:text-sm text-ink-secondary pt-2 border-t border-border-subtle">
                            <li v-for="feat in (locale === 'ar' ? plan.features_ar : plan.features_en)" :key="feat" class="flex items-start gap-2">
                                <span class="text-accent font-bold shrink-0">✓</span>
                                <span>{{ feat }}</span>
                            </li>
                        </ul>
                    </div>

                    <div class="space-y-2.5 pt-2 border-t border-border-subtle">
                        <SubjectPicks v-if="pickingPlanId === plan.id" :model-value="planSubjects[plan.id] || []" :plan="plan" :stages="stages" :available="available" @update:model-value="planSubjects[plan.id] = $event" />

                        <!-- Per-Card Coupon Input Right Above Subscribe Button -->
                        <button v-if="couponPlanId !== plan.id && !couponPreview[plan.id]" type="button" class="max-sm:min-h-10 text-xs text-ink-secondary underline underline-offset-4 hover:text-ink cursor-pointer" @click="couponPlanId = plan.id">{{ locale === 'ar' ? 'لديك كود خصم؟' : 'Have a discount code?' }}</button>
                        <div v-else class="space-y-1">
                            <form @submit.prevent="applyCouponForPlan(plan.id)" class="flex items-stretch gap-1.5 min-w-0">
                                <input
                                    v-model="planCoupons[plan.id]"
                                    type="text"
                                    :placeholder="locale === 'ar' ? 'كود خصم مثل SAVE25' : 'Coupon, e.g. SAVE25'"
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
                            :disabled="!plan.is_active || !selectedGateway || (pickingPlanId === plan.id && !planSubjects[plan.id]?.length)"
                            @click="subscribeToPlan(plan)"
                        >
                            {{ needsSubjects(plan) && !planSubjects[plan.id]?.length
                                ? (you('اختر مقرراتك واشترك', 'اختاري مقرراتك واشتركي', 'Choose subjects & subscribe'))
                                : (you('اشترك وادفع الآن', 'اشتركي وادفعي الآن', 'Subscribe & Pay')) }}
                        </AppButton>

                        <div v-if="canManagePlans" class="pt-3 border-t border-dashed border-border space-y-2">
                            <p class="text-[11px] font-semibold text-ink-muted uppercase tracking-wide">
                                {{ locale === 'ar' ? 'إدارة الباقة (للأدمن)' : 'Plan Management (Admin)' }}
                            </p>
                            <ActionBar wide>
                                <AppButton variant="secondary" size="sm" class="min-h-[40px] sm:min-h-0" @click="openEditPlan(plan)">
                                    {{ locale === 'ar' ? 'تعديل الصلاحيات' : 'Edit Scope' }}
                                </AppButton>
                                <AppButton variant="soft" size="sm" class="min-h-[40px] sm:min-h-0" @click="togglePlan(plan.id)">
                                    {{ plan.is_active ? (locale === 'ar' ? 'تعطيل الباقة' : 'Disable Plan') : (locale === 'ar' ? 'تفعيل الباقة' : 'Enable Plan') }}
                                </AppButton>
                            </ActionBar>
                        </div>
                    </div>
                </div>
            </AppCard>
        </div>
    </AppLayout>
</template>
