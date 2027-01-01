<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ACTIONS } from '../../utils/actions';
import { versionOf } from '../../utils/versions';
import { useNames } from '../../composables/useNames';
import AppBadge from '../UI/AppBadge.vue';
import CardMenu from './CardMenu.vue';
import FileFacts from './FileFacts.vue';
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
const access = computed(() => (props.file.is_free ? t('مجاني', 'Free') : t('للمشتركين', 'Subscribers')));
const several = computed(() => version.value.attachments.length > 1);
const button = 'relative z-10 flex-1 inline-flex items-center justify-center gap-2 min-h-[44px] sm:min-h-[42px] px-3 text-sm font-medium whitespace-nowrap rounded-full border transition duration-150 active:scale-[0.98]';
// The colour of getting something, as in utils/actions.js
const accent = 'bg-logo border-accent text-on-accent hover:bg-logo-hover';
const icon = { class: 'w-4 h-4 shrink-0', 'stroke-width': 1.75, 'aria-hidden': true };
</script>

<template>
    <article class="card-link relative h-full min-w-0 rounded-card border border-border bg-surface p-4 sm:p-4 flex flex-col gap-3">
        <CardMenu kind="file" :id="file.id" :name="file.title" class="absolute top-2 end-2" />
        <!-- On a phone the icon stands beside the words, so a card is short and a long title has room -->
        <div class="flex-1 flex sm:flex-col gap-3">
            <div class="shrink-0 flex items-start justify-between gap-2 sm:pe-8">
                <FileTypeIcon :slug="file.content_type?.slug" />
                <AppBadge v-if="!hasPlan" class="max-sm:hidden" :variant="file.is_free ? 'success' : 'neutral'">{{ access }}</AppBadge>
            </div>
            <div class="flex-1 min-w-0 space-y-1">
                <div class="flex items-start justify-between gap-2 max-sm:pe-8">
                    <!-- The whole card opens the file's page -->
                    <Link :href="`/library/content/${file.id}`" class="block min-w-0 font-bold text-base sm:text-sm text-ink leading-relaxed break-words after:absolute after:inset-0 after:rounded-ctl focus:outline-none focus-visible:after:ring-2 focus-visible:after:ring-primary/30">{{ file.title }}</Link>
                    <AppBadge v-if="!hasPlan" class="sm:hidden shrink-0 mt-0.5 whitespace-nowrap" :variant="file.is_free ? 'success' : 'neutral'">{{ access }}</AppBadge>
                </div>
                <!-- Inside a service its name is already the page's title -->
                <p v-if="showPlace" class="text-xs font-medium text-ink-secondary">{{ nameOf(file.content_type) }}</p>
                <p v-if="version.borrowed && gender" class="text-xs text-ink-secondary">{{ wordingOf(version.borrowed) }}</p>
                <p v-if="showPlace" class="text-xs text-ink-secondary leading-relaxed">{{ place }}</p>
                <p v-if="file.description" class="text-sm sm:text-xs text-ink-secondary leading-relaxed line-clamp-2">{{ file.description }}</p>
            </div>
        </div>

        <div class="pt-3 border-t border-border-subtle space-y-2.5">
            <FileFacts v-for="att in version.attachments" :key="att.id" :size="att.file_size" :downloads="att.downloads" :format="several ? att.extension?.toUpperCase() : ''" />
            <div class="flex flex-wrap gap-2 empty:hidden">
                <template v-if="file.attachments?.length || file.has_text">
                    <template v-if="file.can_download">
                        <Link v-if="file.has_text" :href="`/library/content/${file.id}`" :class="[button, 'bg-primary border-primary text-white hover:bg-primary-hover']"><component :is="ACTIONS.view.icon" v-bind="icon" />{{ t('قراءة', 'Read') }}</Link>
                        <a v-for="att in version.attachments" :key="att.id" :href="`/library/attachments/${att.id}/download`" :title="att.original_name" :class="[button, accent]">
                            <component :is="ACTIONS.download.icon" v-bind="icon" />{{ t('تحميل', 'Download') }} <span dir="ltr" class="text-xs font-normal">{{ att.extension?.toUpperCase() }}</span>
                            <span v-if="several" class="sr-only">{{ att.original_name }}</span>
                        </a>
                    </template>
                    <Link v-else href="/subscriptions" :class="[button, accent]">
                        <component :is="ACTIONS.subscribe.icon" v-bind="icon" />
                        {{ hasPlan ? t('ترقية الباقة', 'Upgrade') : file.attachments?.length ? you('اشترك للتحميل', 'اشتركي للتحميل', 'Subscribe') : you('اشترك للقراءة', 'اشتركي للقراءة', 'Subscribe') }}
                    </Link>
                </template>
            </div>
        </div>
    </article>
</template>
