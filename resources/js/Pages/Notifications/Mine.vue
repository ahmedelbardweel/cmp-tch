<script setup>
import { onMounted, onUnmounted } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppIcon from '../../Components/UI/AppIcon.vue';
import AppPagination from '../../Components/UI/AppPagination.vue';
import NotificationRow from '../../Components/Notifications/NotificationRow.vue';

defineProps({
    items: Object,
    unreadOnly: Boolean,
});

const page = usePage();
const { t } = useNames();

const markRead = (item) => router.post(`/my-notifications/${item.id}/read`, {}, { preserveScroll: true });
const markAllRead = () => router.post('/my-notifications/read-all', {}, { preserveScroll: true });

// "Mark all" can also be pressed in the bell while this page is open
const refresh = () => router.reload({ only: ['items', 'unreadNotifications'] });
onMounted(() => window.addEventListener('notifications-read', refresh));
onUnmounted(() => window.removeEventListener('notifications-read', refresh));
</script>

<template>
    <Head :title="t('الإشعارات', 'Notifications')" />

    <AppLayout :title="t('الإشعارات', 'Notifications')" :intro="t('كل جديد يخص حسابك وملفاتك. اضغط على الإشعار لتفتحه.', 'News about your account and files. Tap one to open it.')">
        <template #toolbar>
            <div class="flex max-sm:[&>*]:flex-1 max-sm:[&>*]:justify-center rounded-[5px] border border-border overflow-hidden text-sm">
                <Link
                    v-for="tab in [
                        { href: '/my-notifications', label: t('الكل', 'All'), active: !unreadOnly },
                        { href: '/my-notifications?unread=1', label: t('غير المقروء', 'Unread'), active: unreadOnly, count: page.props.unreadNotifications },
                    ]"
                    :key="tab.href"
                    :href="tab.href"
                    :aria-current="tab.active ? 'page' : undefined"
                    :class="['inline-flex items-center gap-1.5 min-h-[40px] px-4 transition-colors', tab.active ? 'bg-primary text-white font-medium' : 'text-ink-secondary hover:bg-surface-subtle']"
                >
                    {{ tab.label }}
                    <span v-if="tab.count" class="text-xs font-semibold">({{ tab.count }})</span>
                </Link>
            </div>
            <AppButton v-if="page.props.unreadNotifications" variant="secondary" class="sm:ms-auto" @click="markAllRead">{{ t('تحديد الكل كمقروء', 'Mark all as read') }}</AppButton>
        </template>

        <AppCard :padding="false">
            <div v-if="items.data.length" class="divide-y divide-border-subtle">
                <NotificationRow v-for="item in items.data" :key="item.id" :item="item" @read="markRead" />
            </div>
            <div v-else class="px-6 py-12 text-center">
                <span class="inline-flex w-11 h-11 rounded-[5px] bg-surface-subtle text-ink-muted items-center justify-center"><AppIcon name="bell" size="w-5 h-5" /></span>
                <p class="mt-3 text-sm font-semibold text-ink">{{ unreadOnly ? t('قرأت كل إشعاراتك', 'You are all caught up') : t('لا توجد إشعارات بعد', 'No notifications yet') }}</p>
                <p class="mt-1 text-sm text-ink-secondary">{{ unreadOnly ? t('ستجد الإشعارات السابقة في «الكل».', 'Earlier notifications are under "All".') : t('سيظهر هنا كل جديد يخص حسابك وملفاتك.', 'News about your account and files will appear here.') }}</p>
            </div>

            <AppPagination :paginator="items" />
        </AppCard>
    </AppLayout>
</template>
