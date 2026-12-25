<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import BrandLogo from '../../Components/UI/BrandLogo.vue';
import ThemeLocaleControls from '../../Components/UI/ThemeLocaleControls.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppButton from '../../Components/UI/AppButton.vue';

const { locale } = useLocale();
const useRecovery = ref(false);

const form = useForm({
    code: '',
    recovery_code: '',
});

const submit = () => form.post('/two-factor-challenge');
</script>

<template>
    <Head :title="locale === 'ar' ? 'المصادقة الثنائية' : 'Two-Factor Authentication'" />

    <div class="min-h-screen bg-canvas flex flex-col">
        <div class="p-4 flex justify-end max-w-5xl w-full mx-auto">
            <ThemeLocaleControls />
        </div>

        <div class="flex-1 flex items-center justify-center p-6">
            <div class="max-w-md w-full space-y-5">
                <div class="flex justify-center"><BrandLogo size="lg" :show-title="false" /></div>

                <AppCard
                    :title="locale === 'ar' ? 'المصادقة الثنائية (2FA)' : 'Two-Factor Authentication'"
                    :subtitle="
                        useRecovery
                            ? (locale === 'ar' ? 'أدخل أحد رموز الاسترداد الطارئة' : 'Enter one of your emergency recovery codes')
                            : (locale === 'ar' ? 'أدخل رمز التحقق من تطبيق المصادقة' : 'Enter the authentication code from your authenticator app')
                    "
                >
                    <form @submit.prevent="submit" class="space-y-4">
                        <AppInput
                            v-if="!useRecovery"
                            v-model="form.code"
                            :label="locale === 'ar' ? 'رمز التحقق' : 'Authentication Code'"
                            placeholder="123456"
                            :error="form.errors.code"
                            required
                        />
                        <AppInput
                            v-else
                            v-model="form.recovery_code"
                            :label="locale === 'ar' ? 'رمز الاسترداد' : 'Recovery Code'"
                            :error="form.errors.recovery_code"
                            required
                        />

                        <AppButton type="submit" variant="primary" :disabled="form.processing" class="w-full">
                            {{ locale === 'ar' ? 'تحقق ودخول' : 'Verify & Sign in' }}
                        </AppButton>

                        <button
                            type="button"
                            @click="useRecovery = !useRecovery"
                            class="w-full text-center text-xs text-accent hover:text-accent-hover underline cursor-pointer"
                        >
                            {{
                                useRecovery
                                    ? (locale === 'ar' ? 'استخدام رمز تطبيق المصادقة' : 'Use an authenticator code')
                                    : (locale === 'ar' ? 'استخدام رمز استرداد' : 'Use a recovery code')
                            }}
                        </button>
                    </form>
                </AppCard>
            </div>
        </div>
    </div>
</template>
