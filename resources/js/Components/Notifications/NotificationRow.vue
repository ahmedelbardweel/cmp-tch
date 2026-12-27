<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { CircleAlert, CircleCheck, Info, TriangleAlert } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import { useTimeAgo } from '../../composables/useTimeAgo';

const props = defineProps({
    item: { type: Object, required: true },
    /** Short text for the bell; the full page shows everything */
    compact: { type: Boolean, default: false },
});

defineEmits(['read']);

const { t } = useNames();
const timeAgo = useTimeAgo();

const look = computed(() => ({
    success: { icon: CircleCheck, color: 'text-success bg-success-soft' },
    warning: { icon: TriangleAlert, color: 'text-warning bg-warning-soft' },
    danger: { icon: CircleAlert, color: 'text-danger bg-danger-soft' },
})[props.item.type] || { icon: Info, color: 'text-info bg-info-soft' });

const opens = computed(() => props.compact || !!props.item.action_url);
</script>

<template>
    <!-- Opening marks it as read on the server and goes to its page in one step -->
    <component
        :is="opens ? Link : 'button'"
        :href="opens ? `/my-notifications/${item.id}/open` : undefined"
        :type="opens ? undefined : 'button'"
        :disabled="!opens && !!item.read_at ? true : undefined"
        :class="[
            'w-full text-start flex items-start gap-3 min-h-[44px] transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/40',
            compact ? 'px-3.5 py-3' : 'px-4 py-4 sm:px-5',
            item.read_at ? (opens ? 'hover:bg-canvas' : 'cursor-default') : 'bg-primary-soft/60 hover:bg-primary-soft cursor-pointer',
        ]"
        @click="!opens && !item.read_at && $emit('read', item)"
    >
        <span :class="['w-8 h-8 rounded-[5px] inline-flex items-center justify-center shrink-0', look.color]">
            <component :is="look.icon" class="w-4 h-4" :stroke-width="1.75" aria-hidden="true" />
        </span>

        <span class="min-w-0 flex-1 block">
            <span class="flex items-start justify-between gap-2">
                <span :class="['text-sm text-ink break-words', item.read_at ? 'font-medium' : 'font-semibold']">{{ item.title }}</span>
                <span v-if="!item.read_at" class="w-2 h-2 rounded-full bg-accent mt-1.5 shrink-0">
                    <span class="sr-only">{{ t('غير مقروء', 'Unread') }}</span>
                </span>
            </span>
            <span :class="['block text-ink-secondary mt-0.5 break-words', compact ? 'text-xs leading-relaxed line-clamp-2' : 'text-sm leading-relaxed whitespace-pre-line']">{{ item.body }}</span>
            <span class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-1.5 text-xs">
                <span class="text-ink-muted">{{ timeAgo(item.created_at) }}</span>
                <span v-if="!compact && item.action_url" class="text-accent font-medium">{{ t('عرض التفاصيل', 'See the details') }}</span>
                <span v-if="!compact && !item.action_url && !item.read_at" class="text-accent font-medium">{{ t('تحديد كمقروء', 'Mark as read') }}</span>
            </span>
        </span>
    </component>
</template>
