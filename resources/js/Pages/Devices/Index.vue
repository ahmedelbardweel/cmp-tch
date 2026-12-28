<script setup>
import { reactive, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ChevronDown, Clock, Monitor, MoreVertical, Smartphone, Trash2, User as UserIcon } from 'lucide-vue-next';
import { useLocale } from '../../composables/useLocale';
import { useDeviceLabels } from '../../composables/useDeviceLabels';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';

const props = defineProps({
    users: Object,
    filters: Object,
    currentDeviceId: Number,
});

const { locale } = useLocale();
const { isMobilePlatform, statusLabel, statusVariant, lastSeen } = useDeviceLabels();
const filterForm = ref({
    search: props.filters?.search || '',
    status: props.filters?.status || '',
});

const openUsers = reactive({});
const openActionMenuId = ref(null);

const toggleActionMenu = (devId) => {
    openActionMenuId.value = openActionMenuId.value === devId ? null : devId;
};

const syncDefaultOpen = () => {
    const list = props.users?.data || [];
    const autoOpenAll = list.length <= 5 || Boolean(filterForm.value.search || filterForm.value.status);
    list.forEach((u) => {
        if (openUsers[u.id] === undefined) {
            openUsers[u.id] = autoOpenAll || u.pending_devices_count > 0;
        }
    });
};

watch(() => props.users?.data, syncDefaultOpen, { immediate: true });

const toggleUser = (id) => {
    openUsers[id] = !openUsers[id];
};

const applyFilters = () => router.get('/devices', filterForm.value, { preserveState: true, replace: true });
const clearFilters = () => {
    filterForm.value.search = '';
    filterForm.value.status = '';
    router.get('/devices', {}, { preserveState: true, replace: true });
};

const act = (devOrId, action) => {
    const id = typeof devOrId === 'object' ? devOrId.id : devOrId;
    const name = typeof devOrId === 'object' ? devOrId.device_name : `#${id}`;

    const confirmMessages = {
        block: locale.value === 'ar'
            ? `تأكيد حظر الجهاز «${name}»؟ سيُمنع من الدخول وتُنهى جلسته فوراً، وأي جهاز جديد على هذا الحساب سينتظر موافقتك.`
            : `Confirm blocking "${name}"? Its session ends now, and any new device on this account will wait for your approval.`,
        reject: locale.value === 'ar'
            ? `تأكيد رفض الجهاز «${name}»؟ سيُرفض الطلب وتُنهى جلسته.`
            : `Confirm rejecting "${name}"?`,
        revoke: locale.value === 'ar'
            ? `تأكيد إلغاء اعتماد الجهاز «${name}»؟ سيتحول إلى «بانتظار الاعتماد» وتُنهى جلسته.`
            : `Revoke approval for "${name}" and terminate its session?`,
    };

    if (confirmMessages[action] && !window.confirm(confirmMessages[action])) {
        return;
    }

    openActionMenuId.value = null;
    router.post(`/devices/${id}/${action}`, {}, { preserveScroll: true });
};

const deleteDevice = (dev) => {
    const msg =
        locale.value === 'ar'
            ? `تحذير: هل تريد حذف الجهاز «${dev.device_name}» نهائياً من السجل وإنهاء جلسته؟${['blocked', 'rejected'].includes(dev.status) ? ' الحذف يرفع المنع، فقد يتمكن الجهاز من الدخول مجدداً.' : ''}`
            : `Warning: Delete device "${dev.device_name}" permanently and terminate its session?${['blocked', 'rejected'].includes(dev.status) ? ' This also lifts the block, so it may sign in again.' : ''}`;
    if (window.confirm(msg)) {
        openActionMenuId.value = null;
        router.delete(`/devices/${dev.id}`, { preserveScroll: true });
    }
};

const formatDate = (value) => {
    if (!value) return '—';
    try {
        return new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-SA' : 'en-US', {
            dateStyle: 'medium',
            timeStyle: 'short',
        }).format(new Date(value));
    } catch {
        return value;
    }
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'الأجهزة' : 'Devices'" />

    <AppLayout
        :title="locale === 'ar' ? 'الأجهزة' : 'Devices'"
        :intro="locale === 'ar' ? 'كل حساب يعمل على عدد محدد من الأجهزة. راجع الجديد منها واعتمده.' : 'Each account works on a limited number of devices. Review and approve new ones.'"
    >
        <template #toolbar>
            <form @submit.prevent="applyFilters" class="w-full flex flex-col sm:flex-row gap-2.5 [&_label]:sr-only sm:[&>*:first-child]:flex-1 sm:[&>*:not(:first-child)]:min-w-36">
                <AppInput
                    v-model="filterForm.search"
                    :label="locale === 'ar' ? 'بحث' : 'Search'"
                    :placeholder="locale === 'ar' ? 'مثال: Windows أو أحمد' : 'e.g. Windows or Ahmed'"
                />
                <div class="space-y-1.5">
                    <label for="devices-status-filter" class="block text-sm font-medium text-ink">{{ locale === 'ar' ? 'الحالة' : 'Status' }}</label>
                    <select id="devices-status-filter" v-model="filterForm.status" class="w-full min-h-[42px] rounded-[5px] border border-border bg-surface px-3 py-2 text-[16px] text-ink">
                        <option value="">{{ locale === 'ar' ? 'كل الحالات' : 'All statuses' }}</option>
                        <option value="pending">{{ locale === 'ar' ? 'بانتظار الاعتماد' : 'Pending' }}</option>
                        <option value="approved">{{ locale === 'ar' ? 'معتمد' : 'Approved' }}</option>
                        <option value="rejected">{{ locale === 'ar' ? 'مرفوض' : 'Rejected' }}</option>
                        <option value="blocked">{{ locale === 'ar' ? 'محظور' : 'Blocked' }}</option>
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <AppButton type="submit" variant="primary" class="flex-1 min-h-[42px]">{{ locale === 'ar' ? 'تصفية' : 'Filter' }}</AppButton>
                    <AppButton v-if="filterForm.search || filterForm.status" type="button" variant="secondary" class="min-h-[42px]" @click="clearFilters">
                        {{ locale === 'ar' ? 'مسح' : 'Clear' }}
                    </AppButton>
                </div>
            </form>
        </template>
        <!-- Filters -->

        <!-- Grouped By User -->
        <div v-if="users?.data?.length" class="space-y-3">
            <div
                v-for="u in users.data" data-tour="row"
                :key="u.id"
                class="rounded-[5px] border border-border bg-surface overflow-hidden"
            >
                <!-- User Group Header -->
                <button
                    type="button"
                    @click="toggleUser(u.id)"
                    class="w-full px-4 py-3.5 flex flex-wrap items-center justify-between gap-3 bg-surface-subtle/50 hover:bg-surface-subtle transition text-start cursor-pointer"
                >
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-[5px] bg-surface border border-border flex items-center justify-center text-ink-secondary shrink-0">
                            <UserIcon class="w-4 h-4" :stroke-width="1.75" />
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <Link
                                    :href="`/users/${u.id}`"
                                    @click.stop
                                    class="font-semibold text-sm text-ink hover:text-accent hover:underline truncate"
                                >
                                    {{ u.name }}
                                </Link>
                                <AppBadge v-if="u.role" variant="neutral">
                                    {{ locale === 'ar' ? u.role.name_ar : u.role.name_en }}
                                </AppBadge>
                            </div>
                            <p class="text-xs text-ink-muted truncate" dir="ltr">{{ u.email }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <AppBadge v-if="u.pending_devices_count > 0" variant="accent">
                            {{ u.pending_devices_count }}
                            {{ locale === 'ar' ? 'بانتظار الاعتماد' : 'pending' }}
                        </AppBadge>
                        <AppBadge :variant="u.approved_devices_count >= u.max_devices ? 'warning' : 'neutral'">
                            {{ locale === 'ar' ? 'المعتمدة:' : 'Approved:' }}
                            {{ u.approved_devices_count }} / {{ u.max_devices }}
                        </AppBadge>
                        <ChevronDown
                            :class="[
                                'w-4 h-4 text-ink-muted transition-transform duration-200',
                                openUsers[u.id] ? 'rotate-180' : '',
                            ]"
                            :stroke-width="1.75"
                        />
                    </div>
                </button>

                <!-- User's Devices List -->
                <div v-show="openUsers[u.id]" class="divide-y divide-border-subtle border-t border-border">
                    <div
                        v-for="dev in u.devices"
                        :key="dev.id"
                        class="px-4 py-3.5 flex flex-col lg:flex-row lg:items-center justify-between gap-3.5 hover:bg-canvas/70 transition"
                    >
                        <div class="flex items-start sm:items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-[5px] bg-surface-subtle border border-border flex items-center justify-center text-ink-secondary shrink-0 mt-0.5 sm:mt-0">
                                <Smartphone v-if="isMobilePlatform(dev.platform)" class="w-4 h-4" :stroke-width="1.75" />
                                <Monitor v-else class="w-4 h-4" :stroke-width="1.75" />
                            </div>
                            <div class="min-w-0 flex-1 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-semibold text-sm sm:text-base text-ink break-words">{{ dev.device_name }}</span>
                                    <AppBadge :variant="statusVariant(dev.status)">
                                        {{ statusLabel(dev.status) }}
                                    </AppBadge>
                                    <AppBadge v-if="dev.id === currentDeviceId" variant="primary">{{ locale === 'ar' ? 'جهازك الحالي' : 'This device' }}</AppBadge>
                                </div>
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-ink-secondary">
                                    <span class="font-mono" dir="ltr">IP: {{ dev.ip_address || '—' }}</span>
                                    <span class="inline-flex items-center gap-1" :title="formatDate(dev.last_used_at)">
                                        <Clock class="w-3.5 h-3.5 shrink-0 text-ink-muted" :stroke-width="1.75" />
                                        {{ lastSeen(dev.last_used_at) }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Mobile Actions Trigger + Structured Action Menu -->
                        <div v-if="dev.id !== currentDeviceId" class="lg:hidden space-y-2">
                            <div class="flex items-center gap-2">
                                <AppButton
                                    v-if="dev.status !== 'approved'"
                                    variant="primary"
                                    size="sm"
                                    class="flex-1 min-h-[42px]"
                                    @click="act(dev, 'approve')"
                                >
                                    {{ locale === 'ar' ? 'اعتماد الجهاز' : 'Approve Device' }}
                                </AppButton>
                                <button
                                    type="button"
                                    @click="toggleActionMenu(dev.id)"
                                    :aria-expanded="openActionMenuId === dev.id"
                                    class="flex-1 min-h-[42px] px-3 inline-flex items-center justify-center gap-2 rounded-[5px] border border-border bg-surface text-xs font-semibold text-ink hover:bg-surface-subtle transition cursor-pointer"
                                >
                                    <MoreVertical class="w-4 h-4 text-ink-muted shrink-0" :stroke-width="1.75" />
                                    <span>{{ openActionMenuId === dev.id ? (locale === 'ar' ? 'إغلاق الإجراءات' : 'Hide Actions') : (locale === 'ar' ? 'إجراءات الجهاز' : 'Device Actions') }}</span>
                                </button>
                            </div>

                            <div
                                v-if="openActionMenuId === dev.id"
                                class="rounded-[5px] border border-border bg-canvas divide-y divide-border-subtle overflow-hidden"
                            >
                                <button
                                    v-if="dev.status === 'pending'"
                                    type="button"
                                    @click="act(dev, 'reject')"
                                    class="w-full min-h-[48px] px-3.5 py-2.5 text-start hover:bg-surface-subtle transition cursor-pointer"
                                >
                                    <span class="block text-sm font-medium text-ink">{{ locale === 'ar' ? 'رفض الجهاز' : 'Reject Device' }}</span>
                                    <span class="block text-xs text-ink-secondary mt-0.5">{{ locale === 'ar' ? 'رفض طلب الدخول وإنهاء الجلسة الحالية.' : 'Decline access request and end session.' }}</span>
                                </button>
                                <button
                                    v-if="dev.status === 'approved'"
                                    type="button"
                                    @click="act(dev, 'revoke')"
                                    class="w-full min-h-[48px] px-3.5 py-2.5 text-start hover:bg-surface-subtle transition cursor-pointer"
                                >
                                    <span class="block text-sm font-medium text-ink">{{ locale === 'ar' ? 'إلغاء الاعتماد' : 'Revoke Approval' }}</span>
                                    <span class="block text-xs text-ink-secondary mt-0.5">{{ locale === 'ar' ? 'إعادة الجهاز لحالة «بانتظار الاعتماد» وإنهاء جلسته.' : 'Return device to pending state and end session.' }}</span>
                                </button>
                                <button
                                    type="button"
                                    @click="act(dev, 'logout')"
                                    class="w-full min-h-[48px] px-3.5 py-2.5 text-start hover:bg-surface-subtle transition cursor-pointer"
                                >
                                    <span class="block text-sm font-medium text-ink">{{ locale === 'ar' ? 'تسجيل خروج عن بُعد' : 'Remote Logout' }}</span>
                                    <span class="block text-xs text-ink-secondary mt-0.5">{{ locale === 'ar' ? 'إنهاء الجلسة النشطة فوراً مع إبقاء الجهاز معتمداً.' : 'End active session immediately while keeping approval.' }}</span>
                                </button>
                                <button
                                    v-if="dev.status !== 'blocked'"
                                    type="button"
                                    @click="act(dev, 'block')"
                                    class="w-full min-h-[48px] px-3.5 py-2.5 text-start hover:bg-danger-soft/50 transition cursor-pointer"
                                >
                                    <span class="block text-sm font-semibold text-danger">{{ locale === 'ar' ? 'حظر الجهاز' : 'Block Device' }}</span>
                                    <span class="block text-xs text-ink-secondary mt-0.5">{{ locale === 'ar' ? 'منع الجهاز نهائياً من الدخول إلى الحساب.' : 'Permanently block this device from signing in.' }}</span>
                                </button>
                                <button
                                    type="button"
                                    @click="deleteDevice(dev)"
                                    class="w-full min-h-[48px] px-3.5 py-2.5 text-start hover:bg-danger-soft/50 transition cursor-pointer"
                                >
                                    <span class="block text-sm font-semibold text-danger">{{ locale === 'ar' ? 'حذف سجل الجهاز نهائياً' : 'Delete Device Record' }}</span>
                                    <span class="block text-xs text-ink-secondary mt-0.5">{{ locale === 'ar' ? 'إزالة الجهاز من القائمة بالكامل وإنهاء جلسته.' : 'Remove device from list permanently and end session.' }}</span>
                                </button>
                            </div>
                        </div>

                        <!-- Desktop Inline Actions -->
                        <div v-if="dev.id !== currentDeviceId" class="hidden lg:flex flex-wrap items-center gap-1.5 shrink-0">
                            <AppButton v-if="dev.status !== 'approved'" variant="primary" size="sm" @click="act(dev, 'approve')">
                                {{ locale === 'ar' ? 'اعتماد' : 'Approve' }}
                            </AppButton>
                            <AppButton v-if="dev.status === 'pending'" variant="secondary" size="sm" @click="act(dev, 'reject')">
                                {{ locale === 'ar' ? 'رفض' : 'Reject' }}
                            </AppButton>
                            <AppButton v-if="dev.status === 'approved'" variant="secondary" size="sm" @click="act(dev, 'revoke')">
                                {{ locale === 'ar' ? 'إلغاء اعتماد' : 'Revoke' }}
                            </AppButton>
                            <AppButton v-if="dev.status !== 'blocked'" variant="danger" size="sm" @click="act(dev, 'block')">
                                {{ locale === 'ar' ? 'حظر' : 'Block' }}
                            </AppButton>
                            <AppButton variant="ghost" size="sm" @click="act(dev, 'logout')">
                                {{ locale === 'ar' ? 'خروج عن بُعد' : 'Logout' }}
                            </AppButton>
                            <button
                                type="button"
                                @click="deleteDevice(dev)"
                                :title="locale === 'ar' ? 'حذف الجهاز' : 'Delete device'"
                                :aria-label="locale === 'ar' ? 'حذف الجهاز' : 'Delete device'"
                                class="h-8 w-8 inline-flex items-center justify-center rounded-[5px] border border-border text-ink-muted hover:text-danger hover:border-danger/40 hover:bg-danger-soft/50 transition cursor-pointer"
                            >
                                <Trash2 class="w-3.5 h-3.5" :stroke-width="1.75" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <AppCard v-else>
            <p class="py-4 text-center text-sm text-ink-muted">
                {{ locale === 'ar' ? 'لا توجد أجهزة مسجلة.' : 'No registered devices.' }}
            </p>
        </AppCard>

        <!-- Pagination -->
        <div v-if="users?.last_page > 1" class="flex flex-wrap items-center justify-center gap-1.5 pt-2">
            <Link
                v-for="(link, idx) in users.links"
                :key="idx"
                :href="link.url || '#'"
                :class="[
                    'inline-flex items-center justify-center px-3 py-1.5 max-sm:min-w-10 max-sm:min-h-10 text-xs rounded-[5px] border transition',
                    link.active
                        ? 'bg-primary text-white border-primary'
                        : link.url
                            ? 'bg-surface text-ink-secondary border-border hover:bg-surface-subtle'
                            : 'bg-surface-subtle text-ink-muted border-border pointer-events-none opacity-60',
                ]"
                v-html="link.label"
            />
        </div>
    </AppLayout>
</template>
