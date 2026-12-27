<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';

const props = defineProps({
    item: Object,
    backUrl: { type: String, default: '/library' },
    isBookmarked: Boolean,
    hasActiveSubscription: Boolean,
    itemAccess: { type: Object, default: () => ({ allowed: true, code: null, message: null }) },
    accessSummary: { type: Object, default: () => ({}) },
});

const { locale } = useLocale();
const nameOf = (obj, arKey = 'name_ar', enKey = 'name_en') =>
    obj ? (locale.value === 'ar' ? obj[arKey] : (obj[enKey] || obj[arKey])) : '';

const toggleBookmark = () => {
    router.post(`/library/content/${props.item.id}/bookmark`, {}, { preserveScroll: true });
};

const formatSize = (bytes) => {
    if (!bytes) return '0 KB';
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
};
</script>

<template>
    <Head :title="item.title" />

    <AppLayout :title="item.title">
        <template #actions>
            <div class="flex items-center gap-2">
                <AppButton size="sm" :variant="isBookmarked ? 'accent' : 'secondary'" @click="toggleBookmark">
                    {{ isBookmarked ? (locale === 'ar' ? 'إزالة من المفضلة' : 'Remove from favorites') : (locale === 'ar' ? 'إضافة إلى المفضلة' : 'Add to favorites') }}
                </AppButton>
                <Link :href="backUrl">
                    <AppButton size="sm" variant="secondary">
                        {{ locale === 'ar' ? 'العودة إلى المادة' : 'Back to subject' }}
                    </AppButton>
                </Link>
            </div>
        </template>

        <!-- Classification Summary -->
        <AppCard>
            <div class="flex flex-wrap items-center gap-2">
                <AppBadge variant="primary">{{ nameOf(item.content_type) }}</AppBadge>
                <AppBadge variant="neutral">{{ nameOf(item.academic_year) }}</AppBadge>
                <AppBadge variant="neutral">{{ nameOf(item.stage) }} · {{ nameOf(item.grade) }}</AppBadge>
                <AppBadge v-if="item.track" variant="neutral">{{ nameOf(item.track) }}</AppBadge>
                <AppBadge variant="neutral">{{ nameOf(item.semester) }}</AppBadge>
                <AppBadge variant="accent">{{ nameOf(item.subject) }}</AppBadge>
                <AppBadge v-if="item.question_type" variant="neutral">{{ nameOf(item.question_type) }}</AppBadge>
                <AppBadge v-if="item.difficulty_level" variant="neutral">{{ nameOf(item.difficulty_level) }}</AppBadge>
            </div>

            <div v-if="item.unit || item.lesson" class="mt-3 pt-3 border-t border-border-subtle text-sm text-ink-secondary">
                <span v-if="item.unit">
                    <strong>{{ locale === 'ar' ? 'الوحدة:' : 'Unit:' }}</strong> {{ nameOf(item.unit, 'title_ar', 'title_en') }}
                </span>
                <span v-if="item.unit && item.lesson" class="mx-2">·</span>
                <span v-if="item.lesson">
                    <strong>{{ locale === 'ar' ? 'الدرس:' : 'Lesson:' }}</strong> {{ nameOf(item.lesson, 'title_ar', 'title_en') }}
                </span>
            </div>
        </AppCard>

        <!-- Description -->
        <AppCard v-if="item.description" :title="locale === 'ar' ? 'وصف الملف' : 'Description'">
            <p class="text-sm text-ink leading-relaxed whitespace-pre-line">
                {{ item.description }}
            </p>
        </AppCard>

        <!-- Lesson Learning Objectives -->
        <AppCard
            v-if="item.lesson?.objectives?.length"
            :title="locale === 'ar' ? 'الأهداف التعليمية للدرس' : 'Lesson Learning Objectives'"
        >
            <ul class="list-disc list-inside space-y-1.5 text-sm text-ink-secondary">
                <li v-for="obj in item.lesson.objectives" :key="obj.id">
                    {{ nameOf(obj, 'objective_ar', 'objective_en') }}
                </li>
            </ul>
        </AppCard>

        <!-- Attachments & Subscription-Gated Download -->
        <AppCard :title="locale === 'ar' ? 'تحميل الملفات' : 'Download files'">
            <div
                v-if="!itemAccess?.allowed"
                class="mb-4 rounded-[5px] border border-accent/30 bg-accent-soft px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
            >
                <p class="text-sm text-ink">
                    {{ itemAccess.message }}
                </p>
                <Link href="/subscriptions" class="shrink-0">
                    <AppButton variant="accent" size="sm">
                        {{ hasActiveSubscription
                            ? (locale === 'ar' ? 'ترقية الباقة' : 'Upgrade Plan')
                            : (locale === 'ar' ? 'الاشتراك الآن' : 'Subscribe Now') }}
                    </AppButton>
                </Link>
            </div>

            <div v-if="item.attachments?.length" class="space-y-2.5">
                <div
                    v-for="att in item.attachments"
                    :key="att.id"
                    class="rounded-[5px] border border-border bg-surface-subtle p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                >
                    <div class="flex items-center gap-3">
                        <AppBadge variant="accent">{{ att.extension?.toUpperCase() }}</AppBadge>
                        <div>
                            <div class="font-medium text-sm text-ink">{{ att.original_name }}</div>
                            <div class="text-xs text-ink-muted">{{ formatSize(att.file_size) }}</div>
                        </div>
                    </div>

                    <a :href="`/library/attachments/${att.id}/download`">
                        <AppButton size="sm" :variant="itemAccess?.allowed ? 'primary' : 'accent'">
                            {{ itemAccess?.allowed
                                ? (locale === 'ar' ? 'تحميل الملف' : 'Download File')
                                : (hasActiveSubscription ? (locale === 'ar' ? 'ترقية للتحميل' : 'Upgrade to Download') : (locale === 'ar' ? 'اشترك للتحميل' : 'Subscribe to Download')) }}
                        </AppButton>
                    </a>
                </div>
            </div>
            <p v-else class="text-sm text-ink-muted">
                {{ locale === 'ar' ? 'لم يُرفع ملف هنا بعد.' : 'No file uploaded here yet.' }}
            </p>
        </AppCard>
    </AppLayout>
</template>
