<script setup>
import { reactive, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { ExternalLink } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import FormCard from '../../Components/Form/FormCard.vue';
import FormSection from '../../Components/Form/FormSection.vue';
import FormField from '../../Components/Form/FormField.vue';
import FormCheck from '../../Components/Form/FormCheck.vue';
import FormChoice from '../../Components/Form/FormChoice.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';

const props = defineProps({
    gateways: Array,
});

const { locale, t } = useNames();

const forms = reactive(
    Object.fromEntries(
        props.gateways.map((g) => [
            g.id,
            {
                mode: g.mode,
                is_active: g.is_active,
                config: {
                    api_id: g.config?.api_id || '',
                    secret_key: '',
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
            forms[id].config.secret_key = '';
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

        <FormCard
            v-for="gateway in gateways"
            :key="gateway.id"
            :title="locale === 'ar' ? gateway.name_ar : gateway.name_en"
            :submit="t('حفظ', 'Save')"
            :busy="savingId === gateway.id"
            :error="gatewayErrors[gateway.id]"
            @submit="saveGateway(gateway.id)"
        >
            <template #header>
                <AppBadge :variant="forms[gateway.id].is_active ? 'success' : 'neutral'">{{ forms[gateway.id].is_active ? t('مفعّلة', 'On') : t('متوقفة', 'Off') }}</AppBadge>
            </template>

            <FormSection :title="t('التشغيل', 'Status')">
                <FormCheck v-model="forms[gateway.id].is_active" class="wide" :label="t('استقبال المدفوعات عبر Paylink', 'Take payments with Paylink')" />
                <FormField class="wide" :label="t('الوضع', 'Mode')" :hint="t('التجريبي للتجربة فقط، بلا مبالغ حقيقية.', 'Test mode moves no real money.')">
                    <FormChoice v-model="forms[gateway.id].mode" :label="t('الوضع', 'Mode')" :options="[['sandbox', t('تجريبي', 'Test')], ['live', t('حقيقي', 'Live')]]" />
                </FormField>
            </FormSection>

            <FormSection :title="t('بيانات الربط', 'Connection')" :note="t('من حسابك في Paylink.', 'From your Paylink account.')">
                <AppInput v-model="forms[gateway.id].config.api_id" class="wide" dir="ltr" :label="t('المعرّف (API ID)', 'API ID')" placeholder="APP_ID_..." />
                <AppInput v-model="forms[gateway.id].config.secret_key" class="wide" type="password" autocomplete="new-password" dir="ltr" :label="t('المفتاح السري (Secret Key)', 'Secret Key')" :placeholder="gateway.config?.has_secret ? '••••••••••••' : 'SECRET_KEY_...'" :hint="gateway.config?.has_secret ? t('محفوظ ومخفي. اكتب مفتاحًا جديدًا فقط إذا أردت تغييره.', 'Saved and hidden. Type a new one only to change it.') : ''" />
            </FormSection>

            <template v-if="savedId === gateway.id" #more>
                <span role="status" class="text-sm font-medium text-success">{{ t('تم الحفظ', 'Saved') }}</span>
            </template>
        </FormCard>
    </AppLayout>
</template>
