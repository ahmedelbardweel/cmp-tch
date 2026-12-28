<script setup>
import { computed } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { Star } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import AppBadge from '../UI/AppBadge.vue';
import FileTypeIcon from './FileTypeIcon.vue';

// One published file with its download button.
const props = defineProps({
    file: { type: Object, required: true },
    favorite: { type: Boolean, default: false },
    hasPlan: { type: Boolean, default: false },
    showPlace: { type: Boolean, default: false },
});

const { t, nameOf, titleOf } = useNames();
const place = computed(() => [nameOf(props.file.grade), nameOf(props.file.subject), titleOf(props.file.lesson)].filter(Boolean).join(' · '));
const several = computed(() => props.file.attachments?.length > 1);
const button = 'inline-flex items-center justify-center gap-2 min-h-[42px] px-4 py-2 text-sm font-medium rounded-[5px] border transition-colors';
const favoriteLabel = computed(() => (props.favorite ? t('إزالة من المفضلة', 'Remove from favorites') : t('إضافة إلى المفضلة', 'Add to favorites')));
const toggleFavorite = () => router.post(`/library/content/${props.file.id}/bookmark`, {}, { preserveScroll: true });
</script>

<template>
    <article class="rounded-[5px] border border-border bg-surface p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="min-w-0 flex-1 flex items-start sm:items-center gap-3">
            <FileTypeIcon :slug="file.content_type?.slug" />
            <div class="min-w-0 flex-1 space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <Link :href="`/library/content/${file.id}`" class="font-semibold text-sm text-ink hover:text-primary break-words">{{ file.title }}</Link>
                    <AppBadge variant="primary">{{ nameOf(file.content_type) }}</AppBadge>
                </div>
                <p v-if="showPlace" class="text-xs text-ink-secondary">{{ place }}</p>
                <p v-if="file.description" class="text-xs text-ink-secondary line-clamp-2">{{ file.description }}</p>
            </div>
            <AppBadge v-if="file.is_free && !hasPlan" variant="success" class="shrink-0">{{ t('مجاني', 'Free') }}</AppBadge>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <template v-if="file.attachments?.length">
                <template v-if="file.can_download">
                    <a v-for="att in file.attachments" :key="att.id" :href="`/library/attachments/${att.id}/download`" :title="att.original_name" :class="[button, 'bg-primary border-primary text-white hover:bg-primary-hover']">
                        {{ t('تحميل', 'Download') }} <span dir="ltr" class="text-xs font-normal">{{ att.extension?.toUpperCase() }}</span>
                        <span v-if="several" class="sr-only">{{ att.original_name }}</span>
                    </a>
                </template>
                <Link v-else href="/subscriptions" :class="[button, 'bg-accent border-accent text-white hover:bg-accent-hover']">
                    {{ hasPlan ? t('ترقية الباقة للتحميل', 'Upgrade to download') : t('اشترك للتحميل', 'Subscribe to download') }}
                </Link>
            </template>
            <button
                type="button"
                :aria-label="favoriteLabel"
                :aria-pressed="favorite"
                :title="favoriteLabel"
                class="h-[42px] w-[42px] inline-flex items-center justify-center rounded-[5px] border border-border bg-surface hover:border-accent transition-colors cursor-pointer"
                @click="toggleFavorite"
            >
                <Star :class="['w-4 h-4', favorite ? 'fill-accent text-accent' : 'text-ink-muted']" :stroke-width="1.75" />
            </button>
        </div>
    </article>
</template>
