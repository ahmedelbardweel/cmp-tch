<script setup>
import { onMounted, onUnmounted, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import NotificationRow from '../Notifications/NotificationRow.vue';
import AppIcon from './AppIcon.vue';
import http from '../../utils/http';

const page = usePage();
const { t } = useNames();
const open = ref(false);
const containerRef = ref(null);
const buttonRef = ref(null);

const unread = ref(0);
const items = ref(null);
const failed = ref(false);
let loadedAt = Date.now();

// Every page brings the current number with it
watch(() => page.props.unreadNotifications, (count) => {
    unread.value = count || 0;
    loadedAt = Date.now();
}, { immediate: true });

watch(() => page.url, () => { open.value = false; });

const load = async () => {
    failed.value = false;
    loadedAt = Date.now();
    try {
        const { data } = await http.get('/my-notifications/latest');
        unread.value = data.unread;
        items.value = data.items;
    } catch {
        failed.value = true;
    }
};

const toggle = () => {
    open.value = !open.value;
    if (open.value) load();
};

const markAllRead = async () => {
    try {
        await http.post('/my-notifications/read-all');
        const now = new Date().toISOString();
        unread.value = 0;
        items.value = items.value?.map((item) => ({ ...item, read_at: item.read_at || now }));
        window.dispatchEvent(new CustomEvent('notifications-read'));
    } catch {
        failed.value = true;
    }
};

const onDocumentClick = (e) => {
    if (open.value && !containerRef.value?.contains(e.target)) open.value = false;
};

const onKeyDown = (e) => {
    if (e.key === 'Escape' && open.value) {
        open.value = false;
        buttonRef.value?.focus();
    }
};

// No timer: the number is only asked for again when someone comes back to a tab they left
const onVisible = () => {
    if (document.visibilityState === 'visible' && Date.now() - loadedAt > 120000) load();
};

onMounted(() => {
    document.addEventListener('click', onDocumentClick);
    document.addEventListener('keydown', onKeyDown);
    document.addEventListener('visibilitychange', onVisible);
});

onUnmounted(() => {
    document.removeEventListener('click', onDocumentClick);
    document.removeEventListener('keydown', onKeyDown);
    document.removeEventListener('visibilitychange', onVisible);
});
</script>

<template>
    <div ref="containerRef" class="relative">
        <button
            ref="buttonRef"
            type="button"
            :aria-expanded="open"
            aria-haspopup="dialog"
            class="relative h-9 w-9 sm:h-8 sm:w-8 inline-flex items-center justify-center rounded-full border border-border bg-surface text-ink-secondary hover:text-ink hover:bg-surface-subtle transition cursor-pointer"
            :aria-label="unread ? t(`الإشعارات، غير المقروء: ${unread}`, `Notifications, ${unread} unread`) : t('الإشعارات', 'Notifications')"
            @click="toggle"
        >
            <AppIcon name="bell" size="w-4 h-4" />
            <span
                v-if="unread > 0"
                :key="unread"
                class="badge-pop absolute -top-1 -end-1 min-w-[16px] h-4 px-1 rounded-ctl bg-logo text-on-accent text-[10px] font-bold flex items-center justify-center"
            >{{ unread > 99 ? '99+' : unread }}</span>
        </button>

        <Transition name="leave">
        <div
            v-if="open"
            role="dialog"
            :aria-label="t('الإشعارات', 'Notifications')"
            class="sheet pop-in fixed sm:absolute inset-x-3 sm:inset-x-auto sm:end-0 top-[4.25rem] sm:top-auto sm:mt-2 sm:w-96 bg-surface border border-border rounded-card shadow-lg z-50 overflow-hidden"
        >
            <div class="ps-3.5 pe-2 min-h-[44px] border-b border-border-subtle flex items-center justify-between gap-2">
                <span class="text-sm font-semibold text-ink">{{ t('الإشعارات', 'Notifications') }}</span>
                <button
                    v-if="unread > 0"
                    type="button"
                    class="text-xs font-medium text-accent hover:underline cursor-pointer min-h-[36px] px-1.5"
                    @click="markAllRead"
                >{{ t('تحديد الكل كمقروء', 'Mark all as read') }}</button>
            </div>

            <div class="max-h-[60vh] sm:max-h-96 overflow-y-auto divide-y divide-border-subtle">
                <p v-if="failed" class="px-4 py-6 text-center text-sm text-ink-secondary">
                    {{ t('تعذر تحميل الإشعارات.', 'Notifications could not be loaded.') }}
                    <button type="button" class="text-accent font-medium hover:underline cursor-pointer min-h-[36px] px-1" @click="load">{{ t('إعادة المحاولة', 'Try again') }}</button>
                </p>
                <div v-else-if="!items" class="px-3.5 py-3 space-y-3" aria-busy="true">
                    <div v-for="n in 3" :key="n" class="h-10 rounded-ctl bg-surface-subtle animate-pulse" />
                </div>
                <template v-else-if="items.length">
                    <NotificationRow v-for="item in items" :key="item.id" :item="item" compact />
                </template>
                <div v-else class="px-6 py-8 text-center">
                    <p class="text-sm font-medium text-ink">{{ t('لا توجد إشعارات', 'No notifications') }}</p>
                    <p class="text-xs text-ink-secondary mt-1 leading-relaxed">{{ t('سيظهر هنا كل جديد يخص حسابك وملفاتك.', 'News about your account and files will appear here.') }}</p>
                </div>
            </div>

            <Link
                href="/my-notifications"
                class="flex items-center justify-center min-h-[44px] border-t border-border-subtle text-sm font-medium text-accent hover:bg-canvas transition-colors"
            >{{ t('عرض كل الإشعارات', 'See all notifications') }}</Link>
        </div>
        </Transition>
    </div>
</template>
