<script setup>
import { reactive, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { ExternalLink } from 'lucide-vue-next';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppAlert from '../../Components/UI/AppAlert.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppSelect from '../../Components/UI/AppSelect.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';

const props = defineProps({
    gateways: Array,
});

const { locale } = useLocale();

const forms = reactive(
    Object.fromEntries(
        props.gateways.map((g) => [
            g.id,
            {
                mode: g.mode,
                is_active: g.is_active,
                config: {
                    api_id: g.config?.api_id || '',
                    secret_key: g.config?.secret_key || '',
                },
            },
        ]),
    ),
);

const savingId = ref(null);
const savedId = ref(null);
const gatewayErrors = reactive({});

const saveGateway = (id) => {
    gatewayErrors[id] = '';
    savedId.value = null;
    router.put(`/payment-gateways/${id}`, forms[id], {
        preserveScroll: true,
        onStart: () => {
            savingId.value = id;
        },
        onSuccess: () => {
            savedId.value = id;
        },
        onError: (errors) => {
            const firstErr = Object.values(errors || {})[0];
            gatewayErrors[id] =
                firstErr ||
                (locale.value === 'ar'
                    ? 'تعذر حفظ إعدادات البوابة. يرجى التحقق من المدخلات.'
                    : 'Could not save gateway settings. Please check your inputs.');
        },
        onFinish: () => {
            savingId.value = null;
        },
    });
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'بوابة الدفع' : 'Payment Gateway'" />

    <AppLayout
        :title="locale === 'ar' ? 'بوابة الدفع' : 'Payment Gateway'"
        :intro="locale === 'ar' ? 'بيانات Paylink التي تصل بها مدفوعات المعلمين إلى حسابك.' : 'The Paylink details that bring payments to your account.'"
    >
        <template #actions>
            <a href="https://paylink.sa/" target="_blank" rel="noopener noreferrer">
                <AppButton variant="secondary" size="sm" class="min-h-[42px] sm:min-h-0">
                    <ExternalLink class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                    <span>Paylink.sa</span>
                </AppButton>
            </a>
        </template>

        <div class="max-w-2xl space-y-5">
            <AppCard
                v-for="gateway in gateways"
                :key="gateway.id"
                :title="locale === 'ar' ? gateway.name_ar : gateway.name_en"
                :subtitle="forms[gateway.id].mode === 'live' ? 'https://restapi.paylink.sa' : 'https://restpilot.paylink.sa'"
            >
                <template #header>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <AppBadge :variant="forms[gateway.id].mode === 'live' ? 'primary' : 'accent'">
                            {{ forms[gateway.id].mode === 'live' ? (locale === 'ar' ? 'مباشر (Live)' : 'Live') : (locale === 'ar' ? 'تجريبي (Sandbox)' : 'Sandbox') }}
                        </AppBadge>
                        <AppBadge :variant="forms[gateway.id].is_active ? 'success' : 'neutral'">
                            {{ forms[gateway.id].is_active ? (locale === 'ar' ? 'مفعلة' : 'Active') : (locale === 'ar' ? 'معطلة' : 'Inactive') }}
                        </AppBadge>
                    </div>
                </template>

                <form @submit.prevent="saveGateway(gateway.id)" class="space-y-4">
                    <AppAlert v-if="gatewayErrors[gateway.id]" variant="danger">
                        {{ gatewayErrors[gateway.id] }}
                    </AppAlert>

                    <AppAlert variant="info">
                        {{
                            locale === 'ar'
                                ? 'احصل على بيانات API ID و Secret Key من لوحة تاجر Paylink.sa. في الوضع التجريبي يتم الربط مع restpilot.paylink.sa، وفي الوضع المباشر مع restapi.paylink.sa.'
                                : 'Get your API ID and Secret Key from your Paylink.sa merchant dashboard. Sandbox connects to restpilot.paylink.sa and Live connects to restapi.paylink.sa.'
                        }}
                    </AppAlert>

                    <!-- Status Toggle & Environment -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-end">
                        <label class="flex items-center gap-3 min-h-[48px] px-3.5 py-2.5 rounded-[5px] border border-border bg-canvas text-sm font-medium text-ink cursor-pointer">
                            <input
                                v-model="forms[gateway.id].is_active"
                                type="checkbox"
                                class="w-5 h-5 rounded-[5px] border-border text-primary shrink-0"
                            />
                            <span class="leading-snug">{{ locale === 'ar' ? 'تفعيل بوابة Paylink' : 'Enable Paylink Gateway' }}</span>
                        </label>

                        <AppSelect
                            v-model="forms[gateway.id].mode"
                            :label="locale === 'ar' ? 'بيئة التشغيل' : 'Environment'"
                            :options="[
                                { value: 'sandbox', label: locale === 'ar' ? 'تجريبي (Sandbox — restpilot)' : 'Sandbox (restpilot)' },
                                { value: 'live', label: locale === 'ar' ? 'مباشر (Live — restapi)' : 'Live (restapi)' },
                            ]"
                        />
                    </div>

                    <!-- Paylink Credentials -->
                    <div class="space-y-3 pt-2 border-t border-border-subtle">
                        <AppInput
                            v-model="forms[gateway.id].config.api_id"
                            dir="ltr"
                            :label="locale === 'ar' ? 'معرّف التطبيق (API ID)' : 'API ID'"
                            placeholder="APP_ID_..."
                        />
                        <AppInput
                            v-model="forms[gateway.id].config.secret_key"
                            type="password"
                            dir="ltr"
                            placeholder="SECRET_KEY_..."
                            :label="locale === 'ar' ? 'المفتاح السري (Secret Key)' : 'Secret Key'"
                            :hint="locale === 'ar' ? 'يُخفى المفتاح السري تلقائياً لحماية بيانات الربط مع Paylink.' : 'Secret key is masked automatically for security.'"
                        />
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 pt-2 border-t border-border-subtle">
                        <AppButton
                            type="submit"
                            variant="primary"
                            :disabled="savingId === gateway.id"
                            class="w-full sm:w-auto min-h-[44px]"
                        >
                            {{ savingId === gateway.id ? (locale === 'ar' ? 'جاري الحفظ...' : 'Saving...') : (locale === 'ar' ? 'حفظ إعدادات Paylink' : 'Save Paylink Settings') }}
                        </AppButton>
                        <span v-if="savedId === gateway.id" class="text-xs font-medium text-success">
                            {{ locale === 'ar' ? 'تم حفظ إعدادات بوابة Paylink بنجاح.' : 'Paylink settings saved.' }}
                        </span>
                    </div>
                </form>
            </AppCard>
        </div>
    </AppLayout>
</template>
