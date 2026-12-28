<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AuthLayout from '../../Layouts/AuthLayout.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppButton from '../../Components/UI/AppButton.vue';

const { locale } = useLocale();
const form = useForm({ password: '' });
const submit = () => form.post('/user/confirm-password', { onFinish: () => form.reset() });
</script>

<template>
    <Head :title="locale === 'ar' ? 'تأكيد كلمة المرور' : 'Confirm Password'" />

    <AuthLayout
        :title="locale === 'ar' ? 'تأكيد كلمة المرور' : 'Confirm Password'"
        :subtitle="locale === 'ar' ? 'لحماية حسابك، أدخل كلمة المرور قبل تغيير إعدادات المصادقة الثنائية. ستعود بعدها إلى الصفحة السابقة.' : 'To protect your account, enter your password before changing two-factor settings. You will then return to the previous page.'"
    >
        <form @submit.prevent="submit" class="space-y-4">
            <AppInput
                id="confirm-password"
                v-model="form.password"
                type="password"
                autocomplete="current-password"
                :placeholder="locale === 'ar' ? 'كلمة المرور التي تدخل بها الآن' : 'The password you sign in with now'"
                :label="locale === 'ar' ? 'كلمة المرور' : 'Password'"
                :error="form.errors.password"
                required
            />
            <AppButton type="submit" variant="primary" :disabled="form.processing" class="w-full min-h-[44px]">
                {{ locale === 'ar' ? 'متابعة' : 'Continue' }}
            </AppButton>
            <p class="text-center text-sm">
                <Link href="/profile" class="min-h-[44px] inline-flex items-center font-semibold text-accent hover:text-accent-hover underline px-2">
                    {{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}
                </Link>
            </p>
        </form>
    </AuthLayout>
</template>
