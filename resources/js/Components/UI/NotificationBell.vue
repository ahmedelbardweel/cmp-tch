<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppIcon from './AppIcon.vue';

const page = usePage();
const { locale } = useLocale();
const open = ref(false);
const containerRef = ref(null);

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

const onDocumentClick = (e) => {
    if (open.value && containerRef.value && !containerRef.value.contains(e.target)) {
        open.value = false;
    }
};

const onKeyDown = (e) => {
    if (e.key === 'Escape' && open.value) {
        open.value = false;
    }
};

onMounted(() => {
    document.addEventListener('click', onDocumentClick);
    document.addEventListener('keydown', onKeyDown);
});

onUnmounted(() => {
    document.removeEventListener('click', onDocumentClick);
    document.removeEventListener('keydown', onKeyDown);
});
</script>

<template>
    <div ref="containerRef" class="relative">
        <button
            type="button"
            @click="open = !open"
            :aria-expanded="open"
            aria-haspopup="true"
            class="relative h-9 w-9 sm:h-8 sm:w-8 inline-flex items-center justify-center rounded-[5px] border border-border bg-surface text-ink-secondary hover:text-ink hover:bg-surface-subtle transition cursor-pointer"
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
            role="dialog"
            :aria-label="locale === 'ar' ? 'إشعارات الموقع' : 'Notifications'"
            class="fixed sm:absolute inset-x-3 sm:inset-x-auto sm:end-0 top-[4.25rem] sm:top-auto sm:mt-2 sm:w-80 bg-surface border border-border rounded-[5px] shadow-lg z-50 overflow-hidden"
        >
            <div class="px-3.5 py-2.5 border-b border-border-subtle flex items-center justify-between gap-2">
                <span class="text-xs font-semibold text-ink">
                    {{ locale === 'ar' ? 'إشعارات الموقع' : 'Notifications' }}
                </span>
                <button
                    v-if="unreadCount > 0"
                    type="button"
                    @click="markAllRead"
                    class="text-xs text-accent hover:underline cursor-pointer min-h-[32px] px-1"
                >
                    {{ locale === 'ar' ? 'تحديد الكل كمقروء' : 'Mark all read' }}
                </button>
            </div>

            <div class="max-h-[65vh] sm:max-h-80 overflow-y-auto divide-y divide-border-subtle">
                <button
                    v-for="item in items"
                    :key="item.id"
                    type="button"
                    @click="markRead(item)"
                    :class="[
                        'w-full text-start px-3.5 py-3 transition cursor-pointer block min-h-[44px]',
                        !item.read_at ? 'bg-primary-soft/60 hover:bg-primary-soft' : 'hover:bg-canvas',
                    ]"
                >
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-xs font-semibold text-ink">{{ item.title }}</p>
                        <span v-if="!item.read_at" class="w-2 h-2 rounded-full bg-accent mt-1 shrink-0" />
                    </div>
                    <p class="text-xs text-ink-secondary mt-0.5 line-clamp-2">{{ item.body }}</p>
                    <p class="text-[11px] text-ink-muted mt-1">{{ new Date(item.created_at).toLocaleString() }}</p>
                </button>

                <div v-if="!items.length" class="px-4 py-6 text-center text-xs text-ink-muted">
                    {{ locale === 'ar' ? 'لا توجد إشعارات حالياً.' : 'No notifications yet.' }}
                </div>
            </div>
        </div>
    </div>
</template>
