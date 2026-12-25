<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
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
});

const { locale } = useLocale();
const logoutForm = useForm({});
</script>

<template>
    <Head :title="locale === 'ar' ? 'بانتظار اعتماد الجهاز' : 'Device Pending Approval'" />

    <div class="min-h-screen bg-canvas flex flex-col">
        <div class="p-4 flex justify-end max-w-5xl w-full mx-auto">
            <ThemeLocaleControls />
        </div>

        <div class="flex-1 flex items-center justify-center p-6">
            <div class="max-w-lg w-full space-y-5">
                <div class="flex justify-center"><BrandLogo size="lg" :show-title="false" /></div>

                <AppCard :title="locale === 'ar' ? 'حالة الجهاز الحالي' : 'Current Device Status'">
                    <div class="space-y-4 text-sm text-ink-secondary">
                        <div class="flex items-center justify-between p-3 rounded-[5px] bg-canvas border border-border">
                            <div>
                                <p class="font-medium text-ink">{{ device.device_name }}</p>
                                <p class="text-xs text-ink-muted">{{ device.ip_address }}</p>
                            </div>
                            <AppBadge :variant="device.status === 'blocked' || device.status === 'rejected' ? 'danger' : 'accent'">
                                {{ device.status }}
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
                        <p v-else class="text-danger">
                            {{
                                locale === 'ar'
                                    ? 'تم رفض أو حظر هذا الجهاز من قبل مدير النظام.'
                                    : 'This device has been rejected or blocked by an administrator.'
                            }}
                        </p>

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
