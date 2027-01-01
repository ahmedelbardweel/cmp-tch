<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AuthLayout from '../../Layouts/AuthLayout.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import GenderPicker from '../../Components/UI/GenderPicker.vue';
import SaudiPhoneInput from '../../Components/UI/SaudiPhoneInput.vue';

// What Google does not tell us about a new teacher. No password and no code: Google confirmed the email.
const props = defineProps({ name: String, email: String, canSetGender: Boolean });

const { t } = useNames();
const form = useForm({ name: props.name, phone: '', gender: '' });
</script>

<template>
    <Head :title="t('إكمال التسجيل', 'Finish signing up')" />

    <AuthLayout :title="t('بقيت خطوة واحدة', 'One step left')" :subtitle="`\u2068${email}\u2069`">
        <form class="auth-form" @submit.prevent="form.post('/register/google')">
            <AppInput id="google-name" v-model="form.name" autocomplete="name" :label="t('الاسم', 'Name')" :placeholder="t('اسمك الكامل', 'Your full name')" :error="form.errors.name" required />
            <div v-if="canSetGender" class="space-y-1.5">
                <p class="text-sm font-medium text-ink">{{ t('معلم أم معلمة؟', 'Are you a man or a woman teacher?') }} <span class="text-accent">*</span></p>
                <GenderPicker v-model="form.gender" />
                <p v-if="form.errors.gender" class="text-xs text-danger">{{ form.errors.gender }}</p>
            </div>
            <SaudiPhoneInput v-model="form.phone" :error="form.errors.phone" />
            <AppButton action="save" type="submit" :loading="form.processing" class="w-full min-h-[44px]">{{ t('إنشاء الحساب', 'Create account') }}</AppButton>
        </form>
    </AuthLayout>
</template>
