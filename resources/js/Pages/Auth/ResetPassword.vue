<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import BrandLogo from '../../Components/UI/BrandLogo.vue';
import ThemeLocaleControls from '../../Components/UI/ThemeLocaleControls.vue';
import AppCard from '../../Components/UI/AppCard.vue';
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

    <div class="min-h-screen bg-canvas flex flex-col">
        <div class="p-4 flex justify-end max-w-5xl w-full mx-auto">
            <ThemeLocaleControls />
        </div>

        <div class="flex-1 flex items-center justify-center p-6">
            <div class="max-w-md w-full space-y-5">
                <div class="flex justify-center">
                    <Link href="/"><BrandLogo size="lg" :show-title="false" /></Link>
                </div>

                <AppCard :title="locale === 'ar' ? 'تعيين كلمة مرور جديدة' : 'Reset Password'">
                    <form @submit.prevent="submit" class="space-y-4">
                        <AppInput
                            v-model="form.email"
                            type="email"
                            :label="locale === 'ar' ? 'البريد الإلكتروني' : 'Email'"
                            :error="form.errors.email"
                            required
                        />
                        <AppInput
                            v-model="form.password"
                            type="password"
                            :label="locale === 'ar' ? 'كلمة المرور الجديدة' : 'New Password'"
                            :error="form.errors.password"
                            required
                        />
                        <AppInput
                            v-model="form.password_confirmation"
                            type="password"
                            :label="locale === 'ar' ? 'تأكيد كلمة المرور' : 'Confirm Password'"
                            required
                        />
                        <AppButton type="submit" variant="primary" :disabled="form.processing" class="w-full">
                            {{ locale === 'ar' ? 'حفظ كلمة المرور' : 'Reset Password' }}
                        </AppButton>
                    </form>
                </AppCard>
            </div>
        </div>
    </div>
</template>
