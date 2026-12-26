<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import BrandLogo from '../../Components/UI/BrandLogo.vue';
import ThemeLocaleControls from '../../Components/UI/ThemeLocaleControls.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppAlert from '../../Components/UI/AppAlert.vue';

defineProps({
    status: String,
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

    <div class="min-h-screen bg-canvas flex flex-col">
        <div class="px-3 py-3 sm:p-4 flex justify-end max-w-5xl w-full mx-auto">
            <ThemeLocaleControls />
        </div>

        <div class="flex-1 flex items-center justify-center px-3 py-4 sm:p-6">
            <div class="max-w-md w-full space-y-4 sm:space-y-5">
                <div class="flex justify-center">
                    <Link href="/">
                        <BrandLogo size="lg" :show-title="false" />
                    </Link>
                </div>

                <AppAlert v-if="status" variant="success">{{ status }}</AppAlert>

                <AppCard :title="t('auth.loginTitle')" :subtitle="t('auth.loginSubtitle')">
                    <form @submit.prevent="submit" class="space-y-4">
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

                        <AppButton type="submit" variant="primary" :disabled="form.processing" class="w-full min-h-[44px]">
                            {{ form.processing ? (locale === 'ar' ? 'جاري الدخول...' : 'Signing in...') : t('auth.submitLogin') }}
                        </AppButton>

                        <p class="text-center text-sm text-ink-secondary pt-1">
                            <span>{{ t('auth.noAccount') }}</span>
                            {{ ' ' }}
                            <Link href="/register" class="min-h-[44px] inline-flex items-center font-semibold text-accent hover:text-accent-hover underline px-1">
                                {{ t('nav.register') }}
                            </Link>
                        </p>
                    </form>
                </AppCard>
            </div>
        </div>
    </div>
</template>
