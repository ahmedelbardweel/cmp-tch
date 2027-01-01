<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AuthLayout from '../../Layouts/AuthLayout.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import GoogleButton from '../../Components/UI/GoogleButton.vue';
import AppAlert from '../../Components/UI/AppAlert.vue';

defineProps({
    status: String,
    canUseGoogle: Boolean,
});

const { locale, t } = useLocale();

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head :title="`${t('auth.loginTitle')} — ${t('brand.name')}`" />

    <AuthLayout :title="t('auth.loginTitle')" :subtitle="t('auth.loginSubtitle')">
        <template #alert>
            <AppAlert v-if="status" variant="success">{{ status }}</AppAlert>
            <AppAlert v-if="$page.props.errors?.google" variant="danger">{{ $page.props.errors.google }}</AppAlert>
        </template>

        <GoogleButton v-if="canUseGoogle" class="auth-google" />

        <form @submit.prevent="submit" class="auth-form">
            <AppInput
                id="login-email"
                v-model="form.email"
                type="email"
                dir="ltr"
                inputmode="email"
                autocomplete="email"
                :label="t('auth.email')"
                placeholder="name@example.com"
                :error="form.errors.email"
                required
            />

            <AppInput
                id="login-password"
                v-model="form.password"
                type="password"
                autocomplete="current-password"
                :label="t('auth.password')"
                placeholder="••••••••"
                :error="form.errors.password"
                required
            />

            <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                <label class="inline-flex items-center gap-2.5 min-h-[44px] text-ink-secondary cursor-pointer select-none">
                    <input
                        v-model="form.remember"
                        type="checkbox"
                        class="w-4 h-4 rounded-[5px] border-border text-primary focus:ring-primary/20 shrink-0"
                    />
                    <span>{{ t('auth.remember') }}</span>
                </label>
                <Link href="/forgot-password" class="min-h-[44px] inline-flex items-center text-sm font-medium text-accent hover:text-accent-hover underline">
                    {{ locale === 'ar' ? 'نسيت كلمة المرور؟' : 'Forgot password?' }}
                </Link>
            </div>

            <AppButton action="next" :loading="form.processing" type="submit" variant="primary" class="w-full min-h-[44px]">
                {{ form.processing ? (locale === 'ar' ? 'جاري الدخول...' : 'Signing in...') : t('auth.submitLogin') }}
            </AppButton>

            <p class="auth-other text-center text-sm text-ink-secondary">
                <span>{{ t('auth.noAccount') }}</span>
                {{ ' ' }}
                <Link href="/register" class="min-h-[44px] inline-flex items-center font-semibold text-accent hover:text-accent-hover underline px-1">
                    {{ t('nav.register') }}
                </Link>
            </p>
        </form>
    </AuthLayout>
</template>
