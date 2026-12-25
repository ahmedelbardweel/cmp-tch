<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppTextarea from '../../Components/UI/AppTextarea.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';

const props = defineProps({
    review: Object,
});

const { locale } = useLocale();

const form = useForm({
    author_title: props.review?.author_title || '',
    rating: props.review?.rating || 5,
    content: props.review?.content || '',
});

const submit = () => {
    form.post('/my-review', { preserveScroll: true });
};

const statusBadge = (status) => {
    const map = {
        pending: { variant: 'warning', ar: 'بانتظار اعتماد الإدارة', en: 'Pending Approval' },
        approved: { variant: 'success', ar: 'معتمد ومنشور في الصفحة الرئيسية', en: 'Approved & Published' },
        rejected: { variant: 'neutral', ar: 'مخفي حالياً', en: 'Hidden' },
    };
    const item = map[status] || map.pending;
    return { variant: item.variant, label: locale.value === 'ar' ? item.ar : item.en };
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'شاركنا رأيك' : 'Share Your Review'" />

    <AppLayout :title="locale === 'ar' ? 'شاركنا رأيك' : 'Share Your Review'">
        <AppCard
            :title="locale === 'ar' ? 'تقييمك لمنصة معلم الحاسب' : 'Rate Computer Teacher Platform'"
            :subtitle="locale === 'ar' ? 'يسعدنا سماع تجربتك مع المنصة، وسيتم عرض الآراء المعتمدة في الواجهة الرئيسية.' : 'We value your feedback. Approved reviews appear on the homepage.'"
        >
            <template v-if="review" #header>
                <AppBadge :variant="statusBadge(review.status).variant">
                    {{ statusBadge(review.status).label }}
                </AppBadge>
            </template>

            <form @submit.prevent="submit" class="space-y-4">
                <!-- Interactive 5-Star Rating -->
                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-ink">
                        {{ locale === 'ar' ? 'التقييم' : 'Rating' }}
                    </label>
                    <div class="flex items-center gap-1.5">
                        <button
                            v-for="star in 5"
                            :key="star"
                            type="button"
                            @click="form.rating = star"
                            class="p-1 rounded-[5px] transition cursor-pointer hover:scale-110"
                            :aria-label="`${star} stars`"
                        >
                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 0 24 24"
                                :fill="star <= form.rating ? '#C87828' : 'none'"
                                :stroke="star <= form.rating ? '#C87828' : 'currentColor'"
                                stroke-width="1.8"
                                class="w-7 h-7 text-ink-muted"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z"
                                />
                            </svg>
                        </button>
                        <span class="text-sm font-semibold text-accent ms-2">{{ form.rating }} / 5</span>
                    </div>
                </div>

                <AppInput
                    v-model="form.author_title"
                    :label="locale === 'ar' ? 'المسمى أو المرحلة (اختياري)' : 'Role / Stage (Optional)'"
                    :placeholder="locale === 'ar' ? 'مثال: معلم مهارات رقمية — المرحلة المتوسطة' : 'e.g. Digital Skills Teacher — Middle School'"
                    :error="form.errors.author_title"
                />

                <AppTextarea
                    v-model="form.content"
                    :label="locale === 'ar' ? 'رأيك في المنصة' : 'Your Review'"
                    :placeholder="locale === 'ar' ? 'اكتب انطباعك وتجربتك مع المحتوى والتنظيم في المنصة...' : 'Share your experience with the platform...'"
                    :rows="4"
                    :error="form.errors.content"
                    required
                />

                <AppButton type="submit" variant="primary" :loading="form.processing">
                    {{ review
                        ? (locale === 'ar' ? 'تحديث وإرسال للمراجعة' : 'Update & Submit')
                        : (locale === 'ar' ? 'إرسال الرأي' : 'Submit Review') }}
                </AppButton>
            </form>
        </AppCard>
    </AppLayout>
</template>
