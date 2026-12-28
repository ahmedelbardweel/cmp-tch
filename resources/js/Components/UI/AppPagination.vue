<script setup>
import { Link } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';

defineProps({
    paginator: {
        type: Object,
        required: true,
    },
});

const { locale } = useLocale();
</script>

<template>
    <div
        v-if="paginator && paginator.last_page > 1"
        class="px-4 py-3 border-t border-border-subtle flex flex-wrap items-center justify-between gap-3 text-xs text-ink-secondary"
    >
        <div>
            {{
                locale === 'ar'
                    ? `عرض ${paginator.from ?? 0} إلى ${paginator.to ?? 0} من أصل ${paginator.total}`
                    : `Showing ${paginator.from ?? 0} to ${paginator.to ?? 0} of ${paginator.total}`
            }}
        </div>

        <div class="flex flex-wrap items-center gap-1">
            <template v-for="(link, idx) in paginator.links" :key="idx">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    preserve-scroll
                    preserve-state
                    :class="[
                        'inline-flex items-center justify-center px-2.5 py-1 max-sm:min-w-10 max-sm:min-h-10 rounded-[5px] border text-xs transition',
                        link.active
                            ? 'bg-primary text-white border-primary font-medium'
                            : 'bg-surface text-ink-secondary border-border hover:bg-surface-subtle hover:text-ink',
                    ]"
                    v-html="link.label"
                />
                <span
                    v-else
                    class="inline-flex items-center justify-center px-2.5 py-1 max-sm:min-w-10 max-sm:min-h-10 rounded-[5px] border border-border-subtle text-ink-muted opacity-50 cursor-default"
                    v-html="link.label"
                />
            </template>
        </div>
    </div>
</template>
