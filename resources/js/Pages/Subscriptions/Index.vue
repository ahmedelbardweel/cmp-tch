<script setup>
import AppNumber from '../../Components/UI/AppNumber.vue';
import { Check } from 'lucide-vue-next';
import { computed, reactive, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import http from '../../utils/http';
import { useNames } from '../../composables/useNames';
import { groupTypes } from '../../utils/fileTypeGroups';
import { wantsAdd } from '../../utils/quickAdd';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import ActionBar from '../../Components/UI/ActionBar.vue';
import FormCard from '../../Components/Form/FormCard.vue';
import FormSection from '../../Components/Form/FormSection.vue';
import FormField from '../../Components/Form/FormField.vue';
import FormChoice from '../../Components/Form/FormChoice.vue';
import FormFold from '../../Components/Form/FormFold.vue';
import FormCheck from '../../Components/Form/FormCheck.vue';
import FormChips from '../../Components/Form/FormChips.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import ActiveSubscriptions from '../../Components/Content/ActiveSubscriptions.vue';
import SubjectPicks from '../../Components/Content/SubjectPicks.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import AppIcon from '../../Components/UI/AppIcon.vue';
import { askConfirm } from '../../utils/confirm';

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
const { locale, t, you } = useNames();
const perms = computed(() => page.props.auth?.user?.permissions || []);
const canManagePlans = computed(() => perms.value.includes('subscriptions.manage'));

const nameOf = (obj) => (obj ? (locale.value === 'ar' ? obj.name_ar : (obj.name_en || obj.name_ar)) : '');

const grades = computed(() => props.stages.flatMap((s) => s.grades || []));
const typeChoices = computed(() => groupTypes(props.contentTypes, locale.value).map((group) => ({ ...group, options: group.types.map((type) => ({ id: type.id, label: nameOf(type) })) })));
const choicesOf = (list) => list.map((row) => ({ id: row.id, label: nameOf(row) }));

const planSubjects = reactive({});
const needsSubjects = (plan) => Boolean(plan.subjects_limit && plan.covers_content !== false);
const pickingPlanId = ref(null);
const couponPlanId = ref(null);

const pageTitle = computed(() => (canManagePlans.value
    ? (locale.value === 'ar' ? 'الباقات' : 'Plans')
    : (locale.value === 'ar' ? 'اشتراكي' : 'My Subscription')));

// Shown as a check mark in the table
const yes = computed(() => (locale.value === 'ar' ? 'نعم' : 'Yes'));
// Follows the rules the admin set for free content
const comparison = computed(() => {
    const ar = locale.value === 'ar';
    const groups = groupTypes(props.contentTypes, locale.value).map((group) => ({
        ...group,
        rows: group.types.map((type) => ({
            name: nameOf(type),
            free: (ar && type.free_note_ar) || (type.free_scope === 'all' ? yes.value : props.partlyFree.includes(type.id) ? (ar ? 'بعض الملفات' : 'Some files') : '—'),
            paid: (ar && type.paid_note_ar) || yes.value,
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

// ---- The form, made short: a ready plan, the length by name, and the rare options folded
const LENGTHS = [30, 120, 365];
const otherLength = ref(false);
const lengthChoice = computed(() => (!otherLength.value && LENGTHS.includes(Number(planForm.duration_days)) ? Number(planForm.duration_days) : 0));
const chooseLength = (days) => {
    otherLength.value = days === 0;
    if (days) planForm.duration_days = days;
};
const ready = [
    { name: 'باقة شهرية', about: 'كل المواد والخدمات لمدة شهر', days: 30, files: true },
    { name: 'باقة الفصل الدراسي', about: 'كل المواد والخدمات لفصل دراسي كامل', days: 120, files: true },
    { name: 'باقة السنة', about: 'كل المواد والخدمات لسنة كاملة', days: 365, files: true },
    { name: 'الرخصة المهنية فقط', about: 'دورات الرخصة المهنية دون ملفات المواد', days: 365, files: false },
];
const useReady = (row) => {
    planForm.name_ar = row.name;
    planForm.description_ar = row.about;
    planForm.covers_content = row.files;
    planForm.includes_courses = true;
    planForm.allow_weekly_distribution = row.files;
    chooseLength(row.days);
};
const RARE = ['daily_download_limit', 'monthly_download_limit', 'allowed_stage_ids', 'allowed_grade_ids', 'allowed_subject_ids', 'allowed_content_type_ids'];
const moreOpen = ref(false);
const moreErrors = computed(() => Object.keys(planForm.errors).some((key) => RARE.includes(key.split('.')[0])));
// One sentence that says what is about to be sold
const summary = computed(() => {
    const f = planForm;
    const limited = ['allowed_stage_ids', 'allowed_grade_ids', 'allowed_subject_ids', 'allowed_content_type_ids'].some((key) => f[key].length);
    const what = [
        f.covers_content && (f.subjects_limit ? t(`مواد يختارها (حتى ${f.subjects_limit})`, `subjects they pick (up to ${f.subjects_limit})`) : limited ? t('المواد المحددة', 'the chosen subjects') : t('كل المواد', 'all subjects')),
        f.includes_courses && t('الرخصة المهنية', 'the licence'),
    ].filter(Boolean).join(' + ') || t('لا شيء بعد', 'nothing yet');
    return [what, t(`المدة: ${f.duration_days || '—'} يومًا`, `${f.duration_days || '—'} days`), t(`الأجهزة: ${f.max_devices || '—'}`, `${f.max_devices || '—'} devices`), t(`السعر: ${f.price === '' ? '—' : f.price} ر.س`, `${f.price} SAR`)].join(' · ');
});

const openCreatePlan = () => {
    otherLength.value = false;
    moreOpen.value = false;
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
    planForm.clearErrors();
    otherLength.value = false;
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
    moreOpen.value = RARE.some((key) => (Array.isArray(planForm[key]) ? planForm[key].length : planForm[key]));
    showPlanModal.value = true;
};

// A new plan that starts from this one, saved apart from it
const copyPlan = (plan) => {
    openEditPlan(plan);
    editingPlanId.value = null;
    planForm.name_ar = `${plan.name_ar} (نسخة)`;
    planForm.name_en = '';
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
        const { data } = await http.post('/coupons/validate', {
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

const cancelSub = async (id) => {
    if (await askConfirm(locale.value === 'ar' ? 'إلغاء هذا الاشتراك؟' : 'Cancel this subscription?', 'cancel')) {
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

    <AppLayout :title="pageTitle">
        <template #actions>
            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                <Link href="/subscriptions/history" class="flex-1 sm:flex-initial">
                    <AppButton action="view" class="w-full sm:w-auto">
                        {{ canManagePlans ? (locale === 'ar' ? 'المشتركون' : 'Subscribers') : (locale === 'ar' ? 'اشتراكاتي السابقة' : 'Past subscriptions') }}
                    </AppButton>
                </Link>
                <AppButton :action="showPlanModal ? 'cancel' : 'add'" v-if="canManagePlans" class="flex-1 sm:flex-initial" data-tour="add" :aria-expanded="showPlanModal" @click="showPlanModal ? (showPlanModal = false) : openCreatePlan()">{{ showPlanModal ? t('إغلاق', 'Close') : t('إضافة باقة', 'Add plan') }}</AppButton>
            </div>
        </template>

        <!-- Admin Create / Edit Plan with Content Scope & Download Quotas -->
        <FormCard
            v-if="showPlanModal && canManagePlans"
            :key="editingPlanId || 'new'"
            data-tour="form"
            :title="editingPlanId ? t('تعديل الباقة', 'Edit plan') : t('باقة جديدة', 'New plan')"
            :submit="t('حفظ الباقة', 'Save plan')"
            :busy="planForm.processing"
            @submit="savePlan"
            @cancel="showPlanModal = false"
        >
            <FormSection v-if="!editingPlanId" :title="t('ابدأ من باقة جاهزة', 'Start from a ready plan')" optional>
                <div class="wide flex flex-wrap gap-2">
                    <button v-for="row in ready" :key="row.name" type="button" :aria-pressed="planForm.name_ar === row.name" :class="['min-h-[40px] px-4 rounded-full border text-sm transition-colors cursor-pointer', planForm.name_ar === row.name ? 'bg-primary text-white border-primary font-medium' : 'bg-surface border-border text-ink-secondary hover:border-primary hover:text-ink']" @click="useReady(row)">{{ row.name }}</button>
                </div>
            </FormSection>

            <FormSection :title="t('الباقة', 'Plan')">
                <AppInput v-model="planForm.name_ar" class="wide" :label="t('الاسم', 'Name')" placeholder="مثال: باقة المهارات الرقمية" :error="planForm.errors.name_ar" required />
                <AppInput v-model="planForm.description_ar" class="wide" :label="t('وصف مختصر', 'Short description')" placeholder="مثال: ملفات مقرر واحد لفصل دراسي كامل" :error="planForm.errors.description_ar" />
                <AppInput v-model="planForm.price" type="number" step="0.01" min="0" dir="ltr" placeholder="99" :label="t('السعر (ر.س)', 'Price (SAR)')" :error="planForm.errors.price" required />
                <FormField class="wide" :label="t('المدة', 'Length')" :error="lengthChoice === 0 ? '' : planForm.errors.duration_days">
                    <FormChoice :model-value="lengthChoice" :label="t('المدة', 'Length')" :options="[[30, t('شهر', 'Month')], [120, t('فصل', 'Semester')], [365, t('سنة', 'Year')], [0, t('أخرى', 'Other')]]" @update:model-value="chooseLength" />
                </FormField>
                <AppInput v-if="lengthChoice === 0" v-model="planForm.duration_days" type="number" min="1" dir="ltr" placeholder="120" :label="t('المدة (بالأيام)', 'Length (days)')" :error="planForm.errors.duration_days" required />
                <AppInput v-model="planForm.max_devices" type="number" min="1" dir="ltr" placeholder="2" :label="t('عدد الأجهزة', 'Devices')" :error="planForm.errors.max_devices" required />
            </FormSection>

            <FormSection :title="t('ما تشمله', 'Includes')" :note="t('لبيع الدورة وحدها ألغِ «ملفات المواد».', 'To sell a course alone, untick subject files.')">
                <FormCheck v-model="planForm.covers_content" :label="t('ملفات المواد', 'Subject files')" />
                <FormCheck v-model="planForm.includes_courses" :label="t('الرخصة المهنية', 'Professional licence')" />
                <FormCheck v-model="planForm.allow_weekly_distribution" :label="t('توزيع المنهج', 'Weekly plan')" />
                <p v-if="planForm.errors.covers_content" class="wide text-xs text-danger">{{ planForm.errors.covers_content }}</p>
                <FormField v-if="planForm.includes_courses && courses.length" class="wide" :label="t('الدورات', 'Courses')" :error="planForm.errors.allowed_course_ids">
                    <FormChips v-model="planForm.allowed_course_ids" :label="t('الدورات', 'Courses')" :all="t('كل الدورات', 'All courses')" :options="courses.map((c) => ({ id: c.id, label: locale === 'ar' ? c.title_ar : (c.title_en || c.title_ar) }))" />
                </FormField>
                <AppInput v-model="planForm.subjects_limit" v-if="planForm.covers_content" class="wide" type="number" min="1" dir="ltr" :label="t('كم مادة يختار المعلم؟', 'How many subjects can they pick?')" :placeholder="t('كل المواد', 'All of them')" :error="planForm.errors.subjects_limit" />
            </FormSection>

            <div class="py-5 sm:py-6">
                <FormFold v-model:open="moreOpen" :title="t('خيارات إضافية', 'More options')" :note="t('حد للتحميل، أو صفوف ومواد وخدمات محددة. معظم الباقات لا تحتاجها.', 'A download limit, or only some grades, subjects and services. Most plans need none.')" :error="moreErrors">
                <FormSection :title="t('حدود التحميل', 'Download limits')" optional>
                    <AppInput v-model="planForm.daily_download_limit" type="number" min="1" dir="ltr" :label="t('ملفات في اليوم', 'Files a day')" :placeholder="t('بلا حد', 'No limit')" :error="planForm.errors.daily_download_limit" />
                    <AppInput v-model="planForm.monthly_download_limit" type="number" min="1" dir="ltr" :label="t('ملفات في الشهر', 'Files a month')" :placeholder="t('بلا حد', 'No limit')" :error="planForm.errors.monthly_download_limit" />
                </FormSection>

                <FormSection v-if="planForm.covers_content" :title="t('مواد محددة', 'Only some subjects')" :note="t('اتركها كما هي لتشمل الباقة كل شيء.', 'Leave them as they are to include everything.')">
                    <FormField class="wide" :label="t('المراحل', 'Stages')" :error="planForm.errors.allowed_stage_ids">
                        <FormChips v-model="planForm.allowed_stage_ids" :label="t('المراحل', 'Stages')" :all="t('كل المراحل', 'All stages')" :options="choicesOf(stages)" />
                    </FormField>
                    <FormField class="wide" :label="t('الصفوف', 'Grades')" :error="planForm.errors.allowed_grade_ids">
                        <FormChips v-model="planForm.allowed_grade_ids" :label="t('الصفوف', 'Grades')" :all="t('كل الصفوف', 'All grades')" :options="choicesOf(grades)" />
                    </FormField>
                    <FormField v-if="subjects.length" class="wide" :label="t('المواد', 'Subjects')" :error="planForm.errors.allowed_subject_ids">
                        <FormChips v-model="planForm.allowed_subject_ids" :label="t('المواد', 'Subjects')" :all="t('كل المواد', 'All subjects')" :options="choicesOf(subjects)" />
                    </FormField>
                    <FormField class="wide" :label="t('الخدمات', 'Services')" :error="planForm.errors.allowed_content_type_ids">
                        <FormChips v-model="planForm.allowed_content_type_ids" :label="t('الخدمات', 'Services')" :all="t('كل الخدمات', 'All services')" :groups="typeChoices" />
                    </FormField>
                </FormSection>
                </FormFold>
            </div>

            <template #status>
                <p class="text-sm text-ink-secondary leading-relaxed" data-tour="summary"><strong class="text-ink">{{ t('المعلم يشتري:', 'The teacher buys:') }}</strong> {{ summary }}</p>
            </template>
        </FormCard>

        <AppCard data-tour="status" v-if="activeSubscriptions.length" :title="locale === 'ar' ? 'اشتراكاتك الحالية' : 'Your active subscriptions'">
            <ActiveSubscriptions :subscriptions="activeSubscriptions" :stages="stages" :available="available" @cancel="cancelSub" />
        </AppCard>

        <!-- Where a teacher without a subscription stands, and what one adds -->
        <AppCard
            v-else-if="!canManagePlans"
            data-tour="status"
            :title="locale === 'ar' ? 'وضعك الآن: حساب مجاني' : 'You are on a free account'"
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
                            <button type="button" :aria-expanded="openGroups.has(group.key)" class="w-full min-h-[48px] px-4 sm:px-5 flex items-center gap-3 text-start font-bold text-ink cursor-pointer" @click="toggleGroup(group.key)">
                                <AppIcon name="chevronDown" size="w-4 h-4" :class="['shrink-0 text-ink-muted transition-transform', openGroups.has(group.key) ? 'rotate-180' : '']" />
                                <span class="flex-1">{{ group.name }}</span>
                                <span class="text-xs font-normal text-ink-muted tabular-nums">{{ group.rows.length }}</span>
                            </button>
                        </th>
                    </tr>
                    <template v-if="openGroups.has(group.key)">
                        <tr v-for="row in group.rows" :key="row.name" class="bg-surface-subtle">
                            <th scope="row" class="px-4 sm:px-5 py-2.5 text-start font-medium text-ink">{{ row.name }}</th>
                            <td class="px-2 py-2.5 text-ink-secondary"><Check v-if="row.free === yes" class="w-4 h-4 text-success" :stroke-width="2" :aria-label="yes" /><template v-else>{{ row.free }}</template></td>
                            <td class="px-4 sm:px-5 py-2.5 font-medium text-success"><Check v-if="row.paid === yes" class="w-4 h-4" :stroke-width="2" :aria-label="yes" /><template v-else>{{ row.paid }}</template></td>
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
                                    <span class="text-2xl sm:text-3xl font-bold text-accent tabular-nums"><AppNumber :value="Number(couponPreview[plan.id].final_price).toFixed(2)" :from="plan.price" /></span>
                                    <span class="text-sm font-semibold text-ink-secondary">ر.س</span>
                                </template>
                                <template v-else>
                                    <span class="text-2xl sm:text-3xl font-bold text-primary-dark tabular-nums">{{ plan.price }}</span>
                                    <span class="text-sm font-semibold text-ink-secondary">ر.س</span>
                                </template>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5 text-xs font-medium text-ink-secondary">
                                <span class="px-2.5 py-1 rounded-ctl bg-surface-subtle border border-border-subtle">
                                    {{ locale === 'ar' ? `المدة: ${plan.duration_days} يوماً` : `Duration: ${plan.duration_days} days` }}
                                </span>
                                <span class="px-2.5 py-1 rounded-ctl bg-surface-subtle border border-border-subtle">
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
                                    <strong class="text-ink">{{ locale === 'ar' ? 'التحميل:' : 'Downloads:' }}</strong>{{ ' ' }}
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

                    <div class="space-y-3 pt-2 border-t border-border-subtle">
                        <SubjectPicks v-if="pickingPlanId === plan.id" :model-value="planSubjects[plan.id] || []" :plan="plan" :stages="stages" :available="available" @update:model-value="planSubjects[plan.id] = $event" />

                        <!-- Per-Card Coupon Input Right Above Subscribe Button -->
                        <button v-if="couponPlanId !== plan.id && !couponPreview[plan.id]" type="button" class="max-sm:min-h-10 text-xs text-ink-secondary underline underline-offset-4 hover:text-ink cursor-pointer" @click="couponPlanId = plan.id">{{ locale === 'ar' ? 'لديك كود خصم؟' : 'Have a discount code?' }}</button>
                        <div v-else class="space-y-1">
                            <form @submit.prevent="applyCouponForPlan(plan.id)" class="flex items-stretch gap-1.5 min-w-0">
                                <input
                                    v-model="planCoupons[plan.id]"
                                    type="text"
                                    :placeholder="locale === 'ar' ? 'كود خصم مثل SAVE25' : 'Coupon, e.g. SAVE25'"
                                    class="field flex-1 min-w-0"
                                />
                                <AppButton action="save"
                                    type="submit"
                                    size="sm"
                                    class="shrink-0"
                                    :disabled="checkingPlanId === plan.id || !(planCoupons[plan.id] || '').trim()"
                                >
                                    {{ locale === 'ar' ? 'تطبيق' : 'Apply' }}
                                </AppButton>
                            </form>
                            <p v-if="couponPreview[plan.id]" class="text-xs text-success">
                                {{ couponPreview[plan.id].message }} (-{{ couponPreview[plan.id].discount_amount }} ر.س)
                            </p>
                            <p v-else-if="couponErrors[plan.id]" class="text-xs text-danger">
                                {{ couponErrors[plan.id] }}
                            </p>
                        </div>

                        <AppButton action="subscribe"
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
                                {{ locale === 'ar' ? 'إدارة الباقة' : 'Plan Management (Admin)' }}
                            </p>
                            <ActionBar wide>
                                <AppButton action="edit" size="sm" class="min-h-[40px] sm:min-h-0" @click="openEditPlan(plan)">
                                    {{ locale === 'ar' ? 'تعديل' : 'Edit Scope' }}
                                </AppButton>
                                <AppButton action="copy" size="sm" class="min-h-[40px] sm:min-h-0" @click="copyPlan(plan)">{{ t('نسخ', 'Copy') }}</AppButton>
                                <AppButton :action="plan.is_active ? 'disable' : 'enable'" size="sm" class="min-h-[40px] sm:min-h-0" @click="togglePlan(plan.id)">
                                    {{ plan.is_active ? (locale === 'ar' ? 'تعطيل' : 'Disable Plan') : (locale === 'ar' ? 'تفعيل' : 'Enable Plan') }}
                                </AppButton>
                            </ActionBar>
                        </div>
                    </div>
                </div>
            </AppCard>
        </div>
    </AppLayout>
</template>
