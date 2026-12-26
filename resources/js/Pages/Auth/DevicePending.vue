<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { Monitor, Smartphone, Clock, ShieldAlert } from 'lucide-vue-next';
import { useLocale } from '../../composables/useLocale';
import BrandLogo from '../../Components/UI/BrandLogo.vue';
import ThemeLocaleControls from '../../Components/UI/ThemeLocaleControls.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import AppButton from '../../Components/UI/AppButton.vue';

defineProps({
    device: Object,
    approvedCount: Number,
    maxDevices: Number,
    connectedDevices: {
        type: Array,
        default: () => [],
    },
});

const { locale } = useLocale();
const logoutForm = useForm({});

const isMobilePlatform = (platform) => ['Android', 'iOS'].includes(platform);

const statusLabel = (status) => {
    const ar = {
        pending: 'بانتظار الاعتماد',
        approved: 'معتمد',
        rejected: 'مرفوض',
        blocked: 'محظور',
    };
    const en = {
        pending: 'Pending Approval',
        approved: 'Approved',
        rejected: 'Rejected',
        blocked: 'Blocked',
    };
    return (locale.value === 'ar' ? ar[status] : en[status]) || status;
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
    <Head :title="locale === 'ar' ? 'بانتظار اعتماد الجهاز' : 'Device Pending Approval'" />

    <div class="min-h-screen bg-canvas flex flex-col">
        <div class="p-4 flex justify-end max-w-5xl w-full mx-auto">
            <ThemeLocaleControls />
        </div>

        <div class="flex-1 flex items-center justify-center p-4 sm:p-6">
            <div class="max-w-lg w-full space-y-5">
                <div class="flex justify-center"><BrandLogo size="lg" :show-title="false" /></div>

                <AppCard :title="locale === 'ar' ? 'حالة الجهاز الحالي' : 'Current Device Status'">
                    <div class="space-y-4 text-sm text-ink-secondary">
                        <div class="flex items-center justify-between gap-3 p-3 rounded-[5px] bg-canvas border border-border">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-9 h-9 rounded-[5px] bg-surface-subtle border border-border flex items-center justify-center text-ink-secondary shrink-0">
                                    <Smartphone v-if="isMobilePlatform(device.platform)" class="w-4 h-4" :stroke-width="1.75" />
                                    <Monitor v-else class="w-4 h-4" :stroke-width="1.75" />
                                </div>
                                <div class="min-w-0">
                                    <p class="font-medium text-ink truncate">{{ device.device_name }}</p>
                                    <p class="text-xs text-ink-muted" dir="ltr">{{ device.ip_address || '—' }}</p>
                                </div>
                            </div>
                            <AppBadge :variant="device.status === 'blocked' || device.status === 'rejected' ? 'danger' : 'accent'">
                                {{ statusLabel(device.status) }}
                            </AppBadge>
                        </div>

                        <p v-if="device.status === 'pending'">
                            {{
                                locale === 'ar'
                                    ? 'هذا الجهاز بانتظار موافقة مدير النظام قبل السماح بالوصول. الأجهزة المعتمدة حالياً:'
                                    : 'This device is awaiting administrator approval before access is granted. Currently approved devices:'
                            }}
                            <strong class="text-ink">{{ approvedCount }} / {{ maxDevices }}</strong>
                        </p>
                        <p v-else class="text-danger flex items-center gap-2">
                            <ShieldAlert class="w-4 h-4 shrink-0" :stroke-width="1.75" />
                            <span>
                                {{
                                    locale === 'ar'
                                        ? 'تم رفض أو حظر هذا الجهاز من قبل مدير النظام.'
                                        : 'This device has been rejected or blocked by an administrator.'
                                }}
                            </span>
                        </p>

                        <!-- Currently Connected / Approved Devices List -->
                        <div v-if="connectedDevices.length" class="pt-2 space-y-2.5">
                            <div class="flex items-center justify-between">
                                <h3 class="text-xs font-semibold text-ink uppercase tracking-wide">
                                    {{ locale === 'ar' ? 'الأجهزة المتصلة بحسابك حالياً' : 'Currently Connected Devices' }}
                                </h3>
                                <span class="text-xs text-ink-muted">{{ connectedDevices.length }}</span>
                            </div>

                            <div class="space-y-2">
                                <div
                                    v-for="item in connectedDevices"
                                    :key="item.id"
                                    class="flex items-center justify-between gap-3 p-3 rounded-[5px] bg-surface-subtle/60 border border-border"
                                >
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-8 h-8 rounded-[5px] bg-surface border border-border flex items-center justify-center text-ink-secondary shrink-0">
                                            <Smartphone v-if="isMobilePlatform(item.platform)" class="w-4 h-4" :stroke-width="1.75" />
                                            <Monitor v-else class="w-4 h-4" :stroke-width="1.75" />
                                        </div>
                                        <div class="min-w-0">
                                            <p class="font-medium text-ink text-xs sm:text-sm truncate">{{ item.device_name }}</p>
                                            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-[11px] text-ink-muted mt-0.5">
                                                <span dir="ltr">{{ item.ip_address || '—' }}</span>
                                                <span class="inline-flex items-center gap-1">
                                                    <Clock class="w-3 h-3 shrink-0" :stroke-width="1.75" />
                                                    {{ formatDate(item.last_used_at || item.approved_at) }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <AppBadge variant="success">
                                        {{ locale === 'ar' ? 'متصل' : 'Connected' }}
                                    </AppBadge>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-3 pt-2">
                            <AppButton variant="primary" @click="router.visit('/dashboard')">
                                {{ locale === 'ar' ? 'إعادة التحقق' : 'Check Again' }}
                            </AppButton>
                            <AppButton variant="secondary" @click="logoutForm.post('/logout')">
                                {{ locale === 'ar' ? 'تسجيل الخروج' : 'Log out' }}
                            </AppButton>
                        </div>
                    </div>
                </AppCard>
            </div>
        </div>
    </div>
</template>
