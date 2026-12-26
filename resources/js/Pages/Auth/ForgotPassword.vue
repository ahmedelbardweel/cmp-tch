<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import BrandLogo from '../../Components/UI/BrandLogo.vue';
import ThemeLocaleControls from '../../Components/UI/ThemeLocaleControls.vue';
import AppCard from '../../Components/UI/AppCard.vue';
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

    <div class="min-h-screen bg-canvas flex flex-col">
        <div class="px-3 py-3 sm:p-4 flex justify-end max-w-5xl w-full mx-auto">
            <ThemeLocaleControls />
        </div>

        <div class="flex-1 flex items-center justify-center px-3 py-4 sm:p-6">
            <div class="max-w-md w-full space-y-4 sm:space-y-5">
                <div class="flex justify-center">
                    <Link href="/"><BrandLogo size="lg" :show-title="false" /></Link>
                </div>

                <AppAlert v-if="status" variant="success">{{ status }}</AppAlert>

                <AppCard
                    :title="locale === 'ar' ? 'استعادة كلمة المرور' : 'Forgot Password'"
                    :subtitle="locale === 'ar' ? 'أدخل بريدك الإلكتروني وسنرسل لك رابط إعادة التعيين' : 'Enter your email and we will send a reset link'"
                >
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
                </AppCard>
            </div>
        </div>
    </div>
</template>
