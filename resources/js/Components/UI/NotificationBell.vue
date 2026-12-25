<script setup>
import { computed, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppIcon from './AppIcon.vue';

const page = usePage();
const { locale } = useLocale();
const open = ref(false);

const unreadCount = computed(() => page.props.notifications?.unread_count || 0);
const items = computed(() => page.props.notifications?.latest || []);

const markRead = (notif) => {
    if (!notif.read_at) {
        router.post(`/my-notifications/${notif.id}/read`, {}, { preserveScroll: true });
    }
    if (notif.action_url) {
        open.value = false;
        router.visit(notif.action_url);
    }
};

const markAllRead = () => {
    router.post('/my-notifications/read-all', {}, { preserveScroll: true });
};
</script>

<template>
    <div class="relative">
        <button
            type="button"
            @click="open = !open"
            class="relative h-8 w-8 inline-flex items-center justify-center rounded-[5px] border border-border bg-surface text-ink-secondary hover:text-ink hover:bg-surface-subtle transition cursor-pointer"
            :aria-label="locale === 'ar' ? 'الإشعارات' : 'Notifications'"
        >
            <AppIcon name="bell" size="w-4 h-4" />

            <span
                v-if="unreadCount > 0"
                class="absolute -top-1 -end-1 min-w-[16px] h-4 px-1 rounded-[5px] bg-accent text-white text-[10px] font-bold flex items-center justify-center"
            >
                {{ unreadCount > 9 ? '9+' : unreadCount }}
            </span>
        </button>

        <div
            v-if="open"
            class="absolute end-0 mt-2 w-80 bg-surface border border-border rounded-[5px] shadow-md z-40 overflow-hidden"
        >
            <div class="px-3.5 py-2.5 border-b border-border-subtle flex items-center justify-between">
                <span class="text-xs font-semibold text-ink">
                    {{ locale === 'ar' ? 'إشعارات الموقع' : 'Notifications' }}
                </span>
                <button
                    v-if="unreadCount > 0"
                    type="button"
                    @click="markAllRead"
                    class="text-[11px] text-accent hover:underline cursor-pointer"
                >
                    {{ locale === 'ar' ? 'تحديد الكل كمقروء' : 'Mark all read' }}
                </button>
            </div>

            <div class="max-h-80 overflow-y-auto divide-y divide-border-subtle">
                <button
                    v-for="item in items"
                    :key="item.id"
                    type="button"
                    @click="markRead(item)"
                    :class="[
                        'w-full text-start px-3.5 py-2.5 transition cursor-pointer block',
                        !item.read_at ? 'bg-primary-soft/60 hover:bg-primary-soft' : 'hover:bg-canvas',
                    ]"
                >
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-xs font-semibold text-ink">{{ item.title }}</p>
                        <span v-if="!item.read_at" class="w-2 h-2 rounded-full bg-accent mt-1 shrink-0" />
                    </div>
                    <p class="text-xs text-ink-secondary mt-0.5 line-clamp-2">{{ item.body }}</p>
                    <p class="text-[10px] text-ink-muted mt-1">{{ new Date(item.created_at).toLocaleString() }}</p>
                </button>

                <div v-if="!items.length" class="px-4 py-6 text-center text-xs text-ink-muted">
                    {{ locale === 'ar' ? 'لا توجد إشعارات حالياً.' : 'No notifications yet.' }}
                </div>
            </div>
        </div>
    </div>
</template>
