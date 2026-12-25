<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import BrandLogo from '../../Components/UI/BrandLogo.vue';
import ThemeLocaleControls from '../../Components/UI/ThemeLocaleControls.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppAlert from '../../Components/UI/AppAlert.vue';

defineProps({ status: String });

const { locale } = useLocale();
const resendForm = useForm({});
const logoutForm = useForm({});
</script>

<template>
    <Head :title="locale === 'ar' ? 'تأكيد البريد الإلكتروني' : 'Verify Email'" />

    <div class="min-h-screen bg-canvas flex flex-col">
        <div class="p-4 flex justify-end max-w-5xl w-full mx-auto">
            <ThemeLocaleControls />
        </div>

        <div class="flex-1 flex items-center justify-center p-6">
            <div class="max-w-md w-full space-y-5">
                <div class="flex justify-center"><BrandLogo size="lg" :show-title="false" /></div>

                <AppAlert v-if="status === 'verification-link-sent'" variant="success">
                    {{ locale === 'ar' ? 'تم إرسال رابط تأكيد جديد إلى بريدك الإلكتروني.' : 'A new verification link has been sent to your email.' }}
                </AppAlert>

                <AppCard :title="locale === 'ar' ? 'تأكيد البريد الإلكتروني' : 'Verify Your Email'">
                    <div class="space-y-4 text-sm text-ink-secondary">
                        <p>
                            {{
                                locale === 'ar'
                                    ? 'قبل المتابعة، يرجى تأكيد بريدك الإلكتروني عبر الرابط المرسل إليك.'
                                    : 'Before continuing, please verify your email address using the link we sent you.'
                            }}
                        </p>

                        <div class="flex items-center justify-between gap-3 pt-2">
                            <AppButton
                                variant="primary"
                                :disabled="resendForm.processing"
                                @click="resendForm.post('/email/verification-notification')"
                            >
                                {{ locale === 'ar' ? 'إعادة إرسال الرابط' : 'Resend Email' }}
                            </AppButton>

                            <AppButton
                                variant="secondary"
                                :disabled="logoutForm.processing"
                                @click="logoutForm.post('/logout')"
                            >
                                {{ locale === 'ar' ? 'تسجيل الخروج' : 'Log out' }}
                            </AppButton>
                        </div>
                    </div>
                </AppCard>
            </div>
        </div>
    </div>
</template>
