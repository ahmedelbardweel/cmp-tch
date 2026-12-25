<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import AppPagination from '../../Components/UI/AppPagination.vue';

defineProps({
    items: Object,
    hasActiveSubscription: Boolean,
});

const { locale } = useLocale();
const nameOf = (obj, arKey = 'name_ar', enKey = 'name_en') =>
    obj ? (locale.value === 'ar' ? obj[arKey] : (obj[enKey] || obj[arKey])) : '';

const removeBookmark = (id) => {
    router.post(`/library/content/${id}/bookmark`, {}, { preserveScroll: true });
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'محفوظاتي' : 'My Bookmarks'" />

    <AppLayout :title="locale === 'ar' ? 'محفوظاتي' : 'My Bookmarks'">
        <template #actions>
            <Link href="/library">
                <AppButton variant="primary" size="sm">
                    {{ locale === 'ar' ? 'تصفح المكتبة التعليمية' : 'Browse Library' }}
                </AppButton>
            </Link>
        </template>

        <div v-if="items.data?.length" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div
                v-for="item in items.data"
                :key="item.id"
                class="rounded-[5px] border border-border bg-surface p-4 flex flex-col justify-between gap-3"
            >
                <div class="space-y-1.5">
                    <div class="flex items-start justify-between gap-2">
                        <Link :href="`/library/content/${item.id}`" class="font-semibold text-ink hover:text-primary transition">
                            {{ item.title }}
                        </Link>
                        <AppBadge variant="primary" class="shrink-0">{{ nameOf(item.content_type) }}</AppBadge>
                    </div>
                    <p class="text-xs text-ink-muted">
                        {{ nameOf(item.stage) }} · {{ nameOf(item.grade) }} · {{ nameOf(item.subject) }}
                    </p>
                    <p v-if="item.description" class="text-sm text-ink-secondary line-clamp-2">
                        {{ item.description }}
                    </p>
                </div>

                <div class="flex items-center justify-between gap-2 pt-2.5 border-t border-border-subtle">
                    <div class="flex flex-wrap gap-1">
                        <AppBadge v-for="att in item.attachments" :key="att.id" variant="accent">
                            {{ att.extension?.toUpperCase() }}
                        </AppBadge>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <AppButton size="sm" variant="secondary" @click="removeBookmark(item.id)">
                            {{ locale === 'ar' ? 'إزالة' : 'Remove' }}
                        </AppButton>
                        <Link :href="`/library/content/${item.id}`">
                            <AppButton size="sm" variant="primary">
                                {{ locale === 'ar' ? 'عرض وتحميل' : 'View' }}
                            </AppButton>
                        </Link>
                    </div>
                </div>
            </div>
        </div>
        <AppCard v-else>
            <div class="py-8 text-center space-y-3">
                <p class="text-sm text-ink-muted">
                    {{ locale === 'ar' ? 'لم تحفظ أي محتوى تعليمي بعد.' : 'You have not bookmarked any educational content yet.' }}
                </p>
                <Link href="/library">
                    <AppButton variant="primary" size="sm">
                        {{ locale === 'ar' ? 'استكشاف المكتبة التعليمية' : 'Explore Educational Library' }}
                    </AppButton>
                </Link>
            </div>
        </AppCard>

        <AppPagination v-if="items.links?.length > 3" :links="items.links" />
    </AppLayout>
</template>
