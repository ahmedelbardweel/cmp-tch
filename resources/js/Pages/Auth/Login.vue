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
        <div class="p-4 flex justify-end max-w-5xl w-full mx-auto">
            <ThemeLocaleControls />
        </div>

        <div class="flex-1 flex items-center justify-center p-6">
            <div class="max-w-md w-full space-y-5">
                <div class="flex justify-center">
                    <Link href="/">
                        <BrandLogo size="lg" :show-title="false" />
                    </Link>
                </div>

                <AppAlert v-if="status" variant="success">{{ status }}</AppAlert>

                <AppCard :title="t('auth.loginTitle')" :subtitle="t('auth.loginSubtitle')">
                    <form @submit.prevent="submit" class="space-y-4">
                        <AppInput
                            v-model="form.email"
                            type="email"
                            :label="t('auth.email')"
                            placeholder="name@example.com"
                            :error="form.errors.email"
                            required
                        />

                        <AppInput
                            v-model="form.password"
                            type="password"
                            :label="t('auth.password')"
                            placeholder="••••••••"
                            :error="form.errors.password"
                            required
                        />

                        <div class="flex items-center justify-between gap-2 text-sm">
                            <label class="flex items-center gap-2 text-ink-secondary cursor-pointer">
                                <input
                                    v-model="form.remember"
                                    type="checkbox"
                                    class="rounded-[5px] border-border text-primary focus:ring-primary/20"
                                />
                                {{ t('auth.remember') }}
                            </label>
                            <Link href="/forgot-password" class="text-xs text-accent hover:text-accent-hover underline">
                                {{ locale === 'ar' ? 'نسيت كلمة المرور؟' : 'Forgot password?' }}
                            </Link>
                        </div>

                        <AppButton type="submit" variant="primary" :disabled="form.processing" class="w-full">
                            {{ t('auth.submitLogin') }}
                        </AppButton>

                        <p class="text-center text-sm text-ink-secondary pt-1">
                            {{ t('auth.noAccount') }}
                            <Link href="/register" class="font-medium text-accent hover:text-accent-hover underline">
                                {{ t('nav.register') }}
                            </Link>
                        </p>
                    </form>
                </AppCard>
            </div>
        </div>
    </div>
</template>
