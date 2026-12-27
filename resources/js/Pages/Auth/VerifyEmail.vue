<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AuthLayout from '../../Layouts/AuthLayout.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppAlert from '../../Components/UI/AppAlert.vue';

defineProps({ status: String });

const { locale } = useLocale();
const resendForm = useForm({});
const logoutForm = useForm({});
</script>

<template>
    <Head :title="locale === 'ar' ? 'تأكيد البريد الإلكتروني' : 'Verify Email'" />

    <AuthLayout :title="locale === 'ar' ? 'تأكيد البريد الإلكتروني' : 'Verify Your Email'">
        <template #alert>
            <AppAlert v-if="status === 'verification-link-sent'" variant="success">
                {{ locale === 'ar' ? 'تم إرسال رابط تأكيد جديد إلى بريدك الإلكتروني.' : 'A new verification link has been sent to your email.' }}
            </AppAlert>
        </template>

        <div class="space-y-4 text-sm text-ink-secondary">
            <p>
                {{
                    locale === 'ar'
                        ? 'قبل المتابعة، يرجى تأكيد بريدك الإلكتروني عبر الرابط المرسل إليك.'
                        : 'Before continuing, please verify your email address using the link we sent you.'
                }}
            </p>

            <div class="grid gap-3 pt-2 sm:flex sm:items-center sm:justify-between [&>button]:min-h-[48px] sm:[&>button]:min-h-0">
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
    </AuthLayout>
</template>
