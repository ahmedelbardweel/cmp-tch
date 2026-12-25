<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppTextarea from '../../Components/UI/AppTextarea.vue';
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
    <Head :title="locale === 'ar' ? 'إدارة آراء المعلمين' : 'Manage Teacher Reviews'" />

    <AppLayout :title="locale === 'ar' ? 'إدارة آراء المعلمين' : 'Manage Teacher Reviews'">
        <template #actions>
            <div class="flex flex-wrap items-center gap-2">
                <AppButton size="sm" :variant="showReviewsSection ? 'secondary' : 'accent'" @click="toggleSection">
                    {{ showReviewsSection
                        ? (locale === 'ar' ? 'إخفاء القسم من الرئيسية' : 'Hide from Homepage')
                        : (locale === 'ar' ? 'إظهار القسم في الرئيسية' : 'Show on Homepage') }}
                </AppButton>
                <AppButton size="sm" variant="primary" @click="showAddForm = !showAddForm">
                    {{ showAddForm
                        ? (locale === 'ar' ? 'إغلاق' : 'Close')
                        : (locale === 'ar' ? '+ إضافة رأي يدوياً' : '+ Add Review') }}
                </AppButton>
            </div>
        </template>

        <!-- Manual Add Review Form -->
        <AppCard v-if="showAddForm" :title="locale === 'ar' ? 'إضافة رأي معلم (يُنشر مباشرة)' : 'Add Teacher Review (Auto-Approved)'">
            <form @submit.prevent="submitAdd" class="space-y-3">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <AppInput
                        v-model="addForm.author_name"
                        :label="locale === 'ar' ? 'اسم المعلم' : 'Teacher Name'"
                        :placeholder="locale === 'ar' ? 'أ. عبد الله العتيبي' : 'Abdullah Al-Otaibi'"
                        required
                    />
                    <AppInput
                        v-model="addForm.author_title"
                        :label="locale === 'ar' ? 'المسمى / المرحلة (اختياري)' : 'Role / Stage'"
                        :placeholder="locale === 'ar' ? 'معلم حاسب — المرحلة الثانوية' : 'CS Teacher — High School'"
                    />
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-ink">{{ locale === 'ar' ? 'التقييم' : 'Rating' }}</label>
                        <select
                            v-model="addForm.rating"
                            class="w-full rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink focus:outline-none focus:border-primary"
                        >
                            <option :value="5">5 / 5 ★★★★★</option>
                            <option :value="4">4 / 5 ★★★★</option>
                            <option :value="3">3 / 5 ★★★</option>
                            <option :value="2">2 / 5 ★★</option>
                            <option :value="1">1 / 5 ★</option>
                        </select>
                    </div>
                </div>
                <AppTextarea
                    v-model="addForm.content"
                    :label="locale === 'ar' ? 'نص الرأي' : 'Review Content'"
                    :rows="3"
                    required
                />
                <AppButton type="submit" variant="primary" :loading="addForm.processing">
                    {{ locale === 'ar' ? 'حفظ ونشر في الرئيسية' : 'Save & Publish' }}
                </AppButton>
            </form>
        </AppCard>

        <!-- Status Filter Tabs -->
        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                @click="filterBy('')"
                :class="[
                    'px-3.5 py-1.5 rounded-[5px] border text-sm transition cursor-pointer',
                    !filters?.status ? 'bg-primary text-white border-primary font-medium' : 'bg-surface border-border text-ink-secondary hover:bg-surface-subtle',
                ]"
            >
                {{ locale === 'ar' ? 'الكل' : 'All' }} ({{ counts.all }})
            </button>
            <button
                type="button"
                @click="filterBy('pending')"
                :class="[
                    'px-3.5 py-1.5 rounded-[5px] border text-sm transition cursor-pointer',
                    filters?.status === 'pending' ? 'bg-primary text-white border-primary font-medium' : 'bg-surface border-border text-ink-secondary hover:bg-surface-subtle',
                ]"
            >
                {{ locale === 'ar' ? 'بانتظار الاعتماد' : 'Pending' }} ({{ counts.pending }})
            </button>
            <button
                type="button"
                @click="filterBy('approved')"
                :class="[
                    'px-3.5 py-1.5 rounded-[5px] border text-sm transition cursor-pointer',
                    filters?.status === 'approved' ? 'bg-primary text-white border-primary font-medium' : 'bg-surface border-border text-ink-secondary hover:bg-surface-subtle',
                ]"
            >
                {{ locale === 'ar' ? 'المعتمدة' : 'Approved' }} ({{ counts.approved }})
            </button>
            <button
                type="button"
                @click="filterBy('rejected')"
                :class="[
                    'px-3.5 py-1.5 rounded-[5px] border text-sm transition cursor-pointer',
                    filters?.status === 'rejected' ? 'bg-primary text-white border-primary font-medium' : 'bg-surface border-border text-ink-secondary hover:bg-surface-subtle',
                ]"
            >
                {{ locale === 'ar' ? 'المخفية' : 'Hidden' }} ({{ counts.rejected }})
            </button>
        </div>

        <!-- Reviews Cards -->
        <div v-if="reviews.data?.length" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div
                v-for="rev in reviews.data"
                :key="rev.id"
                class="rounded-[5px] border border-border bg-surface p-5 flex flex-col justify-between gap-4"
            >
                <div class="space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="font-bold text-ink">{{ rev.author_name }}</div>
                            <div v-if="rev.author_title" class="text-xs text-ink-muted">{{ rev.author_title }}</div>
                        </div>
                        <AppBadge :variant="statusBadge(rev.status).variant">
                            {{ statusBadge(rev.status).label }}
                        </AppBadge>
                    </div>

                    <div class="flex items-center gap-0.5 text-accent text-sm">
                        <span v-for="s in 5" :key="s" :class="s <= rev.rating ? 'text-accent' : 'text-border-strong'">★</span>
                    </div>

                    <p class="text-sm text-ink-secondary leading-relaxed">{{ rev.content }}</p>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-1.5 pt-3 border-t border-border-subtle">
                    <AppButton v-if="rev.status !== 'approved'" size="sm" variant="primary" @click="setStatus(rev.id, 'approved')">
                        {{ locale === 'ar' ? 'اعتماد ونشر' : 'Approve' }}
                    </AppButton>
                    <AppButton v-if="rev.status !== 'rejected'" size="sm" variant="secondary" @click="setStatus(rev.id, 'rejected')">
                        {{ locale === 'ar' ? 'إخفاء' : 'Hide' }}
                    </AppButton>
                    <AppButton size="sm" variant="danger" @click="destroy(rev.id)">
                        {{ locale === 'ar' ? 'حذف' : 'Delete' }}
                    </AppButton>
                </div>
            </div>
        </div>
        <AppCard v-else>
            <p class="text-sm text-ink-muted py-6 text-center">
                {{ locale === 'ar' ? 'لا توجد آراء مسجلة في هذا التصنيف حالياً.' : 'No reviews found in this filter.' }}
            </p>
        </AppCard>

        <AppPagination v-if="reviews.links?.length > 3" :links="reviews.links" />
    </AppLayout>
</template>
