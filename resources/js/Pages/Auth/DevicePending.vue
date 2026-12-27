<script setup>
import { computed, ref } from 'vue';
import { Head, useForm, usePage, usePoll } from '@inertiajs/vue3';
import { Monitor, Smartphone, Clock, ShieldAlert } from 'lucide-vue-next';
import { useLocale } from '../../composables/useLocale';
import { useDeviceLabels } from '../../composables/useDeviceLabels';
import AppAlert from '../../Components/UI/AppAlert.vue';
import BrandLogo from '../../Components/UI/BrandLogo.vue';
import ThemeLocaleControls from '../../Components/UI/ThemeLocaleControls.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import AppButton from '../../Components/UI/AppButton.vue';

const props = defineProps({
    device: Object,
    approvedCount: Number,
    maxDevices: Number,
    needsAdmin: Boolean,
    replacementsLeft: Number, // null means no limit
    replacementLimit: Number,
    replacementDays: Number,
    connectedDevices: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const { locale } = useLocale();
const { isMobilePlatform, statusLabel, statusVariant, lastSeen } = useDeviceLabels();
const logoutForm = useForm({});
const replaceForm = useForm({});
const checkForm = useForm({});
const selectedId = ref(null);

// Once the device is approved the server sends this page to the dashboard by itself.
usePoll(20000);

const canReplace = computed(() =>
    props.device.status === 'pending' && !props.needsAdmin && props.replacementsLeft !== 0 && props.connectedDevices.length > 0
);

const replaceDevice = () => {
    if (!selectedId.value) return;
    replaceForm.post(`/device-pending/replace/${selectedId.value}`, { preserveScroll: true });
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

                <AppAlert v-if="page.props.flash?.error" variant="danger">{{ page.props.flash.error }}</AppAlert>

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
                            <AppBadge :variant="statusVariant(device.status)">
                                {{ statusLabel(device.status) }}
                            </AppBadge>
                        </div>

                        <p v-if="device.status === 'pending'" class="leading-relaxed">
                            <template v-if="canReplace">
                                {{ locale === 'ar'
                                    ? `وصلت إلى حد الأجهزة في حسابك (${maxDevices}). اختر جهازًا لم تعد تستخدمه ليحل هذا الجهاز مكانه، أو انتظر موافقة مدير النظام.`
                                    : `You have reached your device limit (${maxDevices}). Pick a device you no longer use and this one will take its place, or wait for an administrator.` }}
                            </template>
                            <template v-else-if="replacementsLeft === 0 && !needsAdmin">
                                {{ locale === 'ar'
                                    ? `استبدلت ${replacementLimit} من أجهزتك خلال آخر ${replacementDays} يومًا، لذلك يحتاج هذا الجهاز موافقة مدير النظام.`
                                    : `You replaced ${replacementLimit} devices in the last ${replacementDays} days, so this one needs administrator approval.` }}
                            </template>
                            <template v-else>
                                {{ locale === 'ar' ? 'يحتاج هذا الجهاز موافقة مدير النظام قبل الدخول.' : 'This device needs administrator approval before you can continue.' }}
                            </template>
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
                                    {{ locale === 'ar' ? 'أجهزتك المعتمدة' : 'Your approved devices' }}
                                </h3>
                                <span class="text-xs text-ink-muted">{{ approvedCount }} / {{ maxDevices }}</span>
                            </div>

                            <div class="space-y-2">
                                <component
                                    :is="canReplace ? 'label' : 'div'"
                                    v-for="item in connectedDevices"
                                    :key="item.id"
                                    :class="['flex items-center justify-between gap-3 p-3 rounded-[5px] bg-surface-subtle/60 border', canReplace ? 'cursor-pointer' : '', selectedId === item.id ? 'border-primary' : 'border-border']"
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
                                                    {{ lastSeen(item.last_used_at || item.approved_at) }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <input
                                        v-if="canReplace"
                                        v-model="selectedId"
                                        type="radio"
                                        name="replace-device"
                                        :value="item.id"
                                        class="w-5 h-5 border-border text-primary focus:ring-primary/20 shrink-0"
                                    />
                                </component>
                            </div>
                        </div>

                        <div v-if="canReplace" class="space-y-2">
                            <AppButton variant="primary" class="w-full min-h-[44px]" :disabled="!selectedId || replaceForm.processing" @click="replaceDevice">
                                {{ locale === 'ar' ? 'استبدال الجهاز المختار والدخول' : 'Replace selected device and continue' }}
                            </AppButton>
                            <p v-if="replacementsLeft !== null" class="text-xs text-ink-muted text-center">
                                {{ locale === 'ar'
                                    ? `المرات المتبقية: ${replacementsLeft} من ${replacementLimit} كل ${replacementDays} يومًا. سيُسجَّل الخروج من الجهاز المختار.`
                                    : `${replacementsLeft} of ${replacementLimit} replacements left per ${replacementDays} days. The selected device will be signed out.` }}
                            </p>
                        </div>

                        <div class="flex items-center justify-between gap-3 pt-2">
                            <AppButton :variant="canReplace ? 'secondary' : 'primary'" :disabled="checkForm.processing" @click="checkForm.get('/device-pending')">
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
