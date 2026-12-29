<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppTextarea from '../../Components/UI/AppTextarea.vue';
import ActionBar from '../../Components/UI/ActionBar.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import AppPagination from '../../Components/UI/AppPagination.vue';

defineProps({
    reviews: Object,
    filters: Object,
    counts: Object,
    showReviewsSection: Boolean,
});

const { locale } = useLocale();
const showAddForm = ref(false);

const addForm = useForm({
    author_name: '',
    author_title: '',
    rating: 5,
    content: '',
});

const submitAdd = () => {
    addForm.post('/reviews-management', {
        preserveScroll: true,
        onSuccess: () => {
            addForm.reset();
            showAddForm.value = false;
        },
    });
};

const filterBy = (status) => {
    router.get('/reviews-management', status ? { status } : {}, { preserveState: true, replace: true });
};

const setStatus = (id, status) => {
    router.patch(`/reviews-management/${id}/status`, { status }, { preserveScroll: true });
};

const toggleSection = () => {
    router.patch('/reviews-management/toggle-section', {}, { preserveScroll: true });
};

const destroy = (id) => {
    if (confirm(locale.value === 'ar' ? 'حذف هذا الرأي نهائياً؟' : 'Delete this review?')) {
        router.delete(`/reviews-management/${id}`, { preserveScroll: true });
    }
};

const statusBadge = (status) => {
    const map = {
        pending: { variant: 'warning', ar: 'بانتظار الاعتماد', en: 'Pending' },
        approved: { variant: 'success', ar: 'معتمد ومنشور', en: 'Approved' },
        rejected: { variant: 'neutral', ar: 'مخفي', en: 'Hidden' },
    };
    const item = map[status] || map.pending;
    return { variant: item.variant, label: locale.value === 'ar' ? item.ar : item.en };
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'آراء المعلمين' : 'Teacher Reviews'" />

    <AppLayout
        :title="locale === 'ar' ? 'آراء المعلمين' : 'Teacher Reviews'"
        :intro="locale === 'ar' ? 'ما تعتمده يظهر في الصفحة الرئيسية.' : 'Approved reviews appear on the home page.'"
    >
        <template #actions>
            <div class="flex flex-col min-[400px]:flex-row flex-wrap items-stretch min-[400px]:items-center gap-2 w-full sm:w-auto">
                <AppButton data-tour="toggle" size="sm" :variant="showReviewsSection ? 'secondary' : 'accent'" class="w-full min-[400px]:w-auto" @click="toggleSection">
                    {{ showReviewsSection
                        ? (locale === 'ar' ? 'إخفاء القسم من الرئيسية' : 'Hide from Homepage')
                        : (locale === 'ar' ? 'إظهار القسم في الرئيسية' : 'Show on Homepage') }}
                </AppButton>
                <AppButton data-tour="add" size="sm" variant="primary" class="w-full min-[400px]:w-auto" @click="showAddForm = !showAddForm">
                    {{ showAddForm
                        ? (locale === 'ar' ? 'إغلاق النموذج' : 'Close Form')
                        : (locale === 'ar' ? '+ إضافة رأي يدوياً' : '+ Add Review') }}
                </AppButton>
            </div>
        </template>
        <template #toolbar>
        <div role="tablist" :aria-label="locale === 'ar' ? 'تصفية الآراء حسب الحالة' : 'Filter reviews by status'" class="w-full sm:w-auto grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2">
            <button
                type="button"
                role="tab"
                :aria-selected="!filters?.status"
                @click="filterBy('')"
                :class="[
                    'min-h-[44px] sm:min-h-0 px-3 py-2 sm:py-1.5 rounded-[5px] border text-xs sm:text-sm transition cursor-pointer flex items-center justify-between sm:justify-center gap-2',
                    !filters?.status ? 'bg-primary text-white border-primary font-semibold' : 'bg-surface border-border text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                ]"
            >
                <span>{{ locale === 'ar' ? 'الكل' : 'All' }}</span>
                <span :class="['px-1.5 py-0.5 rounded-[4px] text-xs font-semibold tabular-nums', !filters?.status ? 'bg-white/20 text-white' : 'bg-surface-subtle text-ink']">{{ counts.all }}</span>
            </button>
            <button
                type="button"
                role="tab"
                :aria-selected="filters?.status === 'pending'"
                @click="filterBy('pending')"
                :class="[
                    'min-h-[44px] sm:min-h-0 px-3 py-2 sm:py-1.5 rounded-[5px] border text-xs sm:text-sm transition cursor-pointer flex items-center justify-between sm:justify-center gap-2',
                    filters?.status === 'pending' ? 'bg-primary text-white border-primary font-semibold' : 'bg-surface border-border text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                ]"
            >
                <span>{{ locale === 'ar' ? 'بانتظار الاعتماد' : 'Pending' }}</span>
                <span :class="['px-1.5 py-0.5 rounded-[4px] text-xs font-semibold tabular-nums', filters?.status === 'pending' ? 'bg-white/20 text-white' : 'bg-accent-soft text-accent']">{{ counts.pending }}</span>
            </button>
            <button
                type="button"
                role="tab"
                :aria-selected="filters?.status === 'approved'"
                @click="filterBy('approved')"
                :class="[
                    'min-h-[44px] sm:min-h-0 px-3 py-2 sm:py-1.5 rounded-[5px] border text-xs sm:text-sm transition cursor-pointer flex items-center justify-between sm:justify-center gap-2',
                    filters?.status === 'approved' ? 'bg-primary text-white border-primary font-semibold' : 'bg-surface border-border text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                ]"
            >
                <span>{{ locale === 'ar' ? 'المعتمدة' : 'Approved' }}</span>
                <span :class="['px-1.5 py-0.5 rounded-[4px] text-xs font-semibold tabular-nums', filters?.status === 'approved' ? 'bg-white/20 text-white' : 'bg-success-soft text-success']">{{ counts.approved }}</span>
            </button>
            <button
                type="button"
                role="tab"
                :aria-selected="filters?.status === 'rejected'"
                @click="filterBy('rejected')"
                :class="[
                    'min-h-[44px] sm:min-h-0 px-3 py-2 sm:py-1.5 rounded-[5px] border text-xs sm:text-sm transition cursor-pointer flex items-center justify-between sm:justify-center gap-2',
                    filters?.status === 'rejected' ? 'bg-primary text-white border-primary font-semibold' : 'bg-surface border-border text-ink-secondary hover:bg-surface-subtle hover:text-ink',
                ]"
            >
                <span>{{ locale === 'ar' ? 'المخفية' : 'Hidden' }}</span>
                <span :class="['px-1.5 py-0.5 rounded-[4px] text-xs font-semibold tabular-nums', filters?.status === 'rejected' ? 'bg-white/20 text-white' : 'bg-surface-subtle text-ink']">{{ counts.rejected }}</span>
            </button>
        </div>
        </template>

        <!-- Manual Add Review Form -->
        <AppCard
            v-if="showAddForm"
            data-tour="form"
            :title="locale === 'ar' ? 'إضافة رأي معلم' : 'Add Teacher Review'"
            :subtitle="locale === 'ar' ? 'ملاحظة: يتم اعتماد الرأي المضاف يدوياً ونشره مباشرة في الصفحة الرئيسية.' : 'Note: Manually added reviews are approved and published directly to the homepage.'"
        >
            <form @submit.prevent="submitAdd" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                    <AppInput
                        v-model="addForm.author_name"
                        :label="locale === 'ar' ? 'اسم المعلم' : 'Teacher Name'"
                        :placeholder="locale === 'ar' ? 'أ. عبد الله العتيبي' : 'Abdullah Al-Otaibi'"
                        :error="addForm.errors.author_name"
                        required
                    />
                    <AppInput
                        v-model="addForm.author_title"
                        :label="locale === 'ar' ? 'المسمى / المرحلة (اختياري)' : 'Role / Stage (optional)'"
                        :placeholder="locale === 'ar' ? 'معلم حاسب — المرحلة الثانوية' : 'CS Teacher — High School'"
                        :error="addForm.errors.author_title"
                    />
                    <div class="space-y-1.5">
                        <label for="review-rating-select" class="block text-sm font-medium text-ink">{{ locale === 'ar' ? 'التقييم' : 'Rating' }}</label>
                        <select
                            id="review-rating-select"
                            v-model="addForm.rating"
                            class="w-full min-h-[42px] rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                        >
                            <option :value="5">5 / 5 ★★★★★</option>
                            <option :value="4">4 / 5 ★★★★</option>
                            <option :value="3">3 / 5 ★★★</option>
                            <option :value="2">2 / 5 ★★</option>
                            <option :value="1">1 / 5 ★</option>
                        </select>
                        <p v-if="addForm.errors.rating" class="text-xs text-danger">{{ addForm.errors.rating }}</p>
                    </div>
                </div>
                <AppTextarea
                    v-model="addForm.content"
                    :label="locale === 'ar' ? 'نص الرأي' : 'Review Content'"
                    :placeholder="locale === 'ar' ? 'مثال: وفّرت علي أوراق العمل الجاهزة وقت التحضير' : 'e.g. The ready worksheets saved me hours'"
                    :error="addForm.errors.content"
                    :rows="3"
                    required
                />
                <div class="flex flex-col sm:flex-row sm:items-center gap-2 pt-1">
                    <AppButton type="submit" variant="primary" :disabled="addForm.processing" class="w-full sm:w-auto">
                        {{ addForm.processing
                            ? (locale === 'ar' ? 'جاري الحفظ...' : 'Saving...')
                            : (locale === 'ar' ? 'حفظ ونشر مباشرة في الرئيسية' : 'Save & Publish Directly') }}
                    </AppButton>
                    <AppButton type="button" variant="secondary" class="w-full sm:w-auto" @click="showAddForm = false">
                        {{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}
                    </AppButton>
                </div>
            </form>
        </AppCard>


        <!-- Reviews Cards -->
        <div v-if="reviews.data?.length" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div
                v-for="rev in reviews.data" data-tour="row"
                :key="rev.id"
                class="rounded-[5px] border border-border bg-surface p-4 sm:p-5 flex flex-col justify-between gap-4"
            >
                <div class="space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="font-bold text-ink break-words">{{ rev.author_name }}</div>
                            <div v-if="rev.author_title" class="text-xs text-ink-secondary mt-0.5">{{ rev.author_title }}</div>
                        </div>
                        <AppBadge :variant="statusBadge(rev.status).variant" class="shrink-0">
                            {{ statusBadge(rev.status).label }}
                        </AppBadge>
                    </div>

                    <div class="flex items-center gap-0.5 text-accent text-sm">
                        <span v-for="s in 5" :key="s" :class="s <= rev.rating ? 'text-accent' : 'text-border-strong'">★</span>
                    </div>

                    <p class="text-sm text-ink-secondary leading-relaxed">{{ rev.content }}</p>
                </div>

                <div class="pt-3 border-t border-border-subtle">
                    <ActionBar wide>
                    <AppButton v-if="rev.status !== 'approved'" size="sm" variant="primary" @click="setStatus(rev.id, 'approved')">
                        {{ locale === 'ar' ? 'اعتماد ونشر' : 'Approve' }}
                    </AppButton>
                    <AppButton v-if="rev.status !== 'rejected'" size="sm" variant="secondary" @click="setStatus(rev.id, 'rejected')">
                        {{ locale === 'ar' ? 'إخفاء' : 'Hide' }}
                    </AppButton>
                    <AppButton size="sm" variant="danger" @click="destroy(rev.id)">
                        {{ locale === 'ar' ? 'حذف' : 'Delete' }}
                    </AppButton>
                    </ActionBar>
                </div>
            </div>
        </div>
        <AppCard v-else>
            <div class="py-8 px-4 text-center space-y-3">
                <p class="text-sm font-semibold text-ink">
                    {{ locale === 'ar' ? 'لا توجد آراء في هذا التصنيف حالياً' : 'No reviews in this category yet' }}
                </p>
                <p class="text-xs sm:text-sm text-ink-secondary max-w-md mx-auto leading-relaxed">
                    {{
                        locale === 'ar'
                            ? 'عندما يشارك المعلمون تقييماتهم ستظهر هنا للمراجعة، أو يمكنك إضافة رأي يدوياً لنشره مباشرة في الصفحة الرئيسية.'
                            : 'Teacher reviews will appear here for moderation, or you can manually add a review to publish directly on the homepage.'
                    }}
                </p>
                <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                    <AppButton v-if="!showAddForm" size="sm" variant="primary" @click="showAddForm = true">
                        {{ locale === 'ar' ? '+ إضافة رأي يدوياً' : '+ Add Review' }}
                    </AppButton>
                    <AppButton v-if="filters?.status" size="sm" variant="secondary" @click="filterBy('')">
                        {{ locale === 'ar' ? 'عرض جميع الآراء' : 'Show All Reviews' }}
                    </AppButton>
                </div>
            </div>
        </AppCard>

        <AppPagination :paginator="reviews" />
    </AppLayout>
</template>
