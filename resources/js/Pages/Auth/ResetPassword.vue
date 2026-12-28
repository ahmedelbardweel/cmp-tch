<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AuthLayout from '../../Layouts/AuthLayout.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppButton from '../../Components/UI/AppButton.vue';

const props = defineProps({
    email: String,
    token: String,
});

const { locale } = useLocale();
const form = useForm({
    token: props.token || '',
    email: props.email || '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post('/reset-password', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'إعادة تعيين كلمة المرور' : 'Reset Password'" />

    <AuthLayout :title="locale === 'ar' ? 'تعيين كلمة مرور جديدة' : 'Reset Password'">
        <form @submit.prevent="submit" class="space-y-4">
            <AppInput
                id="reset-email"
                v-model="form.email"
                type="email"
                dir="ltr"
                inputmode="email"
                autocomplete="email"
                placeholder="name@example.com"
                :label="locale === 'ar' ? 'البريد الإلكتروني' : 'Email'"
                :error="form.errors.email"
                required
            />
            <AppInput
                id="reset-password"
                v-model="form.password"
                type="password"
                autocomplete="new-password"
                :placeholder="locale === 'ar' ? '8 أحرف على الأقل' : 'At least 8 characters'"
                :label="locale === 'ar' ? 'كلمة المرور الجديدة' : 'New Password'"
                :error="form.errors.password"
                required
            />
            <AppInput
                id="reset-password-confirm"
                v-model="form.password_confirmation"
                type="password"
                autocomplete="new-password"
                :placeholder="locale === 'ar' ? 'أعد كتابة كلمة المرور نفسها' : 'Type the same password again'"
                :label="locale === 'ar' ? 'تأكيد كلمة المرور' : 'Confirm Password'"
                :error="form.errors.password_confirmation"
                required
            />
            <AppButton type="submit" variant="primary" :disabled="form.processing" class="w-full min-h-[44px]">
                {{ form.processing ? (locale === 'ar' ? 'جاري الحفظ...' : 'Saving...') : (locale === 'ar' ? 'حفظ كلمة المرور' : 'Reset Password') }}
            </AppButton>
        </form>
    </AuthLayout>
</template>
