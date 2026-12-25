<script setup>
import { reactive } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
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
                config: { ...(g.config || {}) },
            },
        ])
    )
);

const saveGateway = (id) => {
    router.put(`/payment-gateways/${id}`, forms[id], { preserveScroll: true });
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'بوابات الدفع' : 'Payment Gateways'" />

    <AppLayout :title="locale === 'ar' ? 'بوابات الدفع' : 'Payment Gateways'">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <AppCard
                v-for="gateway in gateways"
                :key="gateway.id"
                :title="locale === 'ar' ? gateway.name_ar : gateway.name_en"
            >
                <template #header>
                    <AppBadge :variant="forms[gateway.id].is_active ? 'success' : 'neutral'">
                        {{ forms[gateway.id].is_active ? (locale === 'ar' ? 'مفعلة' : 'Active') : (locale === 'ar' ? 'معطلة' : 'Inactive') }}
                    </AppBadge>
                </template>

                <form @submit.prevent="saveGateway(gateway.id)" class="space-y-4">
                    <div class="flex items-center justify-between gap-4">
                        <label class="flex items-center gap-2 text-sm text-ink cursor-pointer">
                            <input
                                v-model="forms[gateway.id].is_active"
                                type="checkbox"
                                class="rounded-[5px] border-border text-primary"
                            />
                            <span>{{ locale === 'ar' ? 'تفعيل بوابة الدفع' : 'Enable Gateway' }}</span>
                        </label>

                        <div class="w-40">
                            <AppSelect
                                v-model="forms[gateway.id].mode"
                                :options="[
                                    { value: 'sandbox', label: locale === 'ar' ? 'تجريبي (Sandbox)' : 'Sandbox' },
                                    { value: 'live', label: locale === 'ar' ? 'مباشر (Live)' : 'Live' },
                                ]"
                            />
                        </div>
                    </div>

                    <div v-if="gateway.code === 'bank_transfer'" class="space-y-3">
                        <AppInput v-model="forms[gateway.id].config.bank_name" :label="locale === 'ar' ? 'اسم البنك' : 'Bank Name'" />
                        <AppInput v-model="forms[gateway.id].config.account_name" :label="locale === 'ar' ? 'اسم الحساب' : 'Account Name'" />
                        <AppInput v-model="forms[gateway.id].config.iban" label="IBAN" placeholder="SA00 0000 0000 0000 0000 0000" />
                    </div>

                    <div v-else class="space-y-3">
                        <AppInput v-model="forms[gateway.id].config.publishable_key" :label="locale === 'ar' ? 'المفتاح العام (Publishable Key)' : 'Publishable Key'" />
                        <AppInput v-model="forms[gateway.id].config.secret_key" type="password" :label="locale === 'ar' ? 'المفتاح السري (Secret Key)' : 'Secret Key'" />
                    </div>

                    <AppButton type="submit" variant="primary" size="sm">
                        {{ locale === 'ar' ? 'حفظ الإعدادات' : 'Save Settings' }}
                    </AppButton>
                </form>
            </AppCard>
        </div>
    </AppLayout>
</template>
