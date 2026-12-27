<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AuthLayout from '../../Layouts/AuthLayout.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppAlert from '../../Components/UI/AppAlert.vue';

defineProps({ status: String });

const { locale } = useLocale();
const form = useForm({ email: '' });
const submit = () => form.post('/forgot-password');
</script>

<template>
    <Head :title="locale === 'ar' ? 'استعادة كلمة المرور' : 'Forgot Password'" />

    <AuthLayout
        :title="locale === 'ar' ? 'استعادة كلمة المرور' : 'Forgot Password'"
        :subtitle="locale === 'ar' ? 'أدخل بريدك الإلكتروني وسنرسل لك رابط إعادة التعيين' : 'Enter your email and we will send a reset link'"
    >
        <template #alert>
            <AppAlert v-if="status" variant="success">{{ status }}</AppAlert>
        </template>

        <form @submit.prevent="submit" class="space-y-4">
            <AppInput
                id="forgot-email"
                v-model="form.email"
                type="email"
                dir="ltr"
                inputmode="email"
                autocomplete="email"
                placeholder="name@example.com"
                :label="locale === 'ar' ? 'البريد الإلكتروني' : 'Email Address'"
                :error="form.errors.email"
                required
            />

            <AppButton type="submit" variant="primary" :disabled="form.processing" class="w-full min-h-[44px]">
                {{ form.processing ? (locale === 'ar' ? 'جاري الإرسال...' : 'Sending...') : (locale === 'ar' ? 'إرسال رابط الاستعادة' : 'Send Reset Link') }}
            </AppButton>

            <p class="text-center text-sm text-ink-secondary">
                <Link href="/login" class="min-h-[44px] inline-flex items-center font-semibold text-accent hover:text-accent-hover underline px-2">
                    {{ locale === 'ar' ? 'العودة لتسجيل الدخول' : 'Back to login' }}
                </Link>
            </p>
        </form>
    </AuthLayout>
</template>
