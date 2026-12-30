<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { versionOf } from '../../utils/versions';
import { useNames } from '../../composables/useNames';
import AppBadge from '../UI/AppBadge.vue';
import FileTypeIcon from './FileTypeIcon.vue';

// One published file as a card, with its download button at the bottom.
const props = defineProps({
    file: { type: Object, required: true },
    hasPlan: { type: Boolean, default: false },
    showPlace: { type: Boolean, default: false },
});

const { t, you, gender, wordingOf, nameOf } = useNames();
const version = computed(() => versionOf(props.file, gender.value));
const place = computed(() => [nameOf(props.file.grade), nameOf(props.file.subject)].filter(Boolean).join(' · '));
const several = computed(() => version.value.attachments.length > 1);
const button = 'relative z-10 flex-1 inline-flex items-center justify-center gap-1.5 min-h-[42px] px-1.5 sm:px-3 text-xs sm:text-sm font-medium whitespace-nowrap rounded-[5px] border transition-colors';
</script>

<template>
    <article class="card-link relative h-full min-w-0 rounded-[5px] border border-border bg-surface p-4 sm:p-4 flex flex-col gap-3">
        <div class="flex items-start justify-between gap-2">
            <FileTypeIcon :slug="file.content_type?.slug" />
            <AppBadge v-if="!hasPlan" :variant="file.is_free ? 'success' : 'neutral'">{{ file.is_free ? t('مجاني', 'Free') : t('للمشتركين', 'Subscribers') }}</AppBadge>
        </div>

        <div class="flex-1 min-w-0 space-y-1">
            <!-- The whole card opens the file's page -->
            <Link :href="`/library/content/${file.id}`" class="block font-bold text-sm text-ink leading-relaxed break-words after:absolute after:inset-0 after:rounded-[5px] focus:outline-none focus-visible:after:ring-2 focus-visible:after:ring-primary/30">{{ file.title }}</Link>
            <p class="text-xs font-medium text-ink-secondary">{{ nameOf(file.content_type) }}</p>
            <p v-if="version.borrowed && gender" class="text-xs text-ink-secondary">{{ wordingOf(version.borrowed) }}</p>
            <p v-if="showPlace" class="text-xs text-ink-secondary leading-relaxed">{{ place }}</p>
            <p v-if="file.description" class="text-xs text-ink-secondary leading-relaxed line-clamp-2">{{ file.description }}</p>
        </div>

        <div class="pt-3 border-t border-border-subtle flex items-start gap-2">
            <div class="flex-1 min-w-0 flex flex-wrap gap-2">
                <template v-if="file.attachments?.length || file.has_text">
                    <template v-if="file.can_download">
                        <Link v-if="file.has_text" :href="`/library/content/${file.id}`" :class="[button, 'bg-primary border-primary text-white hover:bg-primary-hover']">{{ t('قراءة', 'Read') }}</Link>
                        <a v-for="att in version.attachments" :key="att.id" :href="`/library/attachments/${att.id}/download`" :title="att.original_name" :class="[button, 'bg-primary border-primary text-white hover:bg-primary-hover']">
                            {{ t('تحميل', 'Download') }} <span class="ltr:max-sm:hidden max-[359px]:hidden"><span dir="ltr" class="text-xs font-normal">{{ att.extension?.toUpperCase() }}</span></span>
                            <span v-if="several" class="sr-only">{{ att.original_name }}</span>
                        </a>
                    </template>
                    <Link v-else href="/subscriptions" :class="[button, 'bg-accent border-accent text-on-accent hover:bg-accent-hover']">
                        {{ hasPlan ? t('ترقية الباقة', 'Upgrade') : file.attachments?.length ? you('اشترك للتحميل', 'اشتركي للتحميل', 'Subscribe') : you('اشترك للقراءة', 'اشتركي للقراءة', 'Subscribe') }}
                    </Link>
                </template>
            </div>
        </div>
    </article>
</template>
