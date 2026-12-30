<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import FormCard from '../../Components/Form/FormCard.vue';
import FormSection from '../../Components/Form/FormSection.vue';
import FormCheck from '../../Components/Form/FormCheck.vue';

const props = defineProps({ settings: Object, callbackUrl: String });

const { t } = useNames();
const form = useForm({ is_active: props.settings.is_active, client_id: props.settings.client_id, client_secret: '' });
const save = () => form.put('/system/google', { preserveScroll: true, onSuccess: () => form.reset('client_secret') });

const steps = [
    t('افتح موقع جوجل بالزر الذي في الأعلى، وأنشئ مشروعًا باسم الموقع.', 'Open Google with the button above and create a project with the name of the site.'),
    t('من Branding اكتب اسم الموقع وبريدك، ومن Audience اختر External ثم اضغط Publish app.', 'Under Branding type the site name and your email. Under Audience choose External, then press Publish app.'),
    t('من Clients اضغط Create client، واختر Web application.', 'Under Clients press Create client and choose Web application.'),
    t('الصق رابط العودة في Authorized redirect URIs، ثم اضغط Create.', 'Paste the return link into Authorized redirect URIs, then press Create.'),
    t('انسخ Client ID وClient secret إلى هنا، وفعّل الزر، ثم احفظ.', 'Copy the Client ID and the Client secret here, turn the button on, and save.'),
];

const link = ref(null);
const copied = ref(false);
const copy = async () => {
    try {
        await navigator.clipboard.writeText(props.callbackUrl);
        copied.value = true;
        setTimeout(() => { copied.value = false; }, 2000);
    } catch {
        // Copying is blocked: the link is selected, ready to be copied by hand
        getSelection().selectAllChildren(link.value);
    }
};
</script>

<template>
    <Head :title="t('الدخول بجوجل', 'Google sign-in')" />

    <AppLayout :title="t('الدخول بجوجل', 'Google sign-in')" icon="account">
        <template #actions>
            <a href="https://console.cloud.google.com/auth/clients" target="_blank" rel="noopener noreferrer"><AppButton action="preview" size="sm" class="min-h-[42px] sm:min-h-0">{{ t('موقع جوجل', 'Google Cloud') }}</AppButton></a>
        </template>

        <FormCard :title="t('زر المتابعة بحساب جوجل', 'The Google button')" :busy="form.processing" @submit="save">
            <template #header>
                <AppBadge :variant="settings.is_active ? 'success' : 'neutral'">{{ settings.is_active ? t('مفعّل', 'On') : t('متوقف', 'Off') }}</AppBadge>
            </template>

            <FormSection :title="t('التشغيل', 'Status')">
                <FormCheck v-model="form.is_active" class="wide" :label="t('إظهار الزر في الدخول والتسجيل', 'Show the button when signing in and registering')" />
            </FormSection>

            <FormSection :title="t('الخطوات', 'Steps')" :note="t('مرة واحدة فقط.', 'Only once.')">
                <ol class="wide space-y-2.5">
                    <li v-for="(step, index) in steps" :key="index" class="flex items-start gap-3 text-sm text-ink leading-relaxed">
                        <span class="shrink-0 w-6 h-6 rounded-[5px] bg-accent-soft text-accent text-xs font-bold inline-flex items-center justify-center">{{ index + 1 }}</span>
                        <span class="min-w-0">{{ step }}</span>
                    </li>
                </ol>
                <div class="wide space-y-1.5">
                    <p class="text-sm font-medium text-ink">{{ t('رابط العودة', 'Return link') }}</p>
                    <div class="flex flex-wrap items-center gap-2">
                        <code ref="link" dir="ltr" class="min-w-0 flex-1 basis-60 rounded-[5px] border border-border bg-surface-subtle px-3 py-2.5 text-xs text-ink break-all">{{ callbackUrl }}</code>
                        <AppButton action="copy" class="max-sm:w-full" @click="copy">{{ copied ? t('تم النسخ', 'Copied') : t('نسخ', 'Copy') }}</AppButton>
                    </div>
                </div>
            </FormSection>

            <FormSection :title="t('بيانات الربط', 'Connection')" :note="t('من موقع جوجل.', 'From Google.')">
                <AppInput v-model="form.client_id" class="wide" dir="ltr" :label="t('المعرّف (Client ID)', 'Client ID')" placeholder="1234-abcd.apps.googleusercontent.com" :error="form.errors.client_id" />
                <AppInput v-model="form.client_secret" class="wide" type="password" autocomplete="new-password" dir="ltr" :label="t('المفتاح السري (Client secret)', 'Client secret')" :placeholder="settings.has_secret ? '••••••••••••' : 'GOCSPX-...'" :hint="settings.has_secret ? t('محفوظ ومخفي. اكتب مفتاحًا جديدًا فقط إذا أردت تغييره.', 'Saved and hidden. Type a new one only to change it.') : ''" :error="form.errors.client_secret" />
            </FormSection>
        </FormCard>
    </AppLayout>
</template>
