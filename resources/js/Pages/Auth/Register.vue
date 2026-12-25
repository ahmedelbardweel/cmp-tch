<script setup>
import { onUnmounted, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import { useLocale } from '../../composables/useLocale';
import BrandLogo from '../../Components/UI/BrandLogo.vue';
import ThemeLocaleControls from '../../Components/UI/ThemeLocaleControls.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppAlert from '../../Components/UI/AppAlert.vue';

const { locale, t } = useLocale();

const step = ref(1); // 1 = details, 2 = OTP verification
const sendingOtp = ref(false);
const otpMessage = ref('');
const generalError = ref('');
const resendCooldown = ref(0);
let cooldownInterval = null;

const form = useForm({
    name: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
    otp: '',
});

const otpDigits = ref(['', '', '', '', '', '']);
const otpInputs = ref([]);

const syncOtp = () => {
    form.otp = otpDigits.value.join('');
};

const onOtpInput = (idx, event) => {
    const val = (event.target.value || '').replace(/\D/g, '');
    if (!val) {
        otpDigits.value[idx] = '';
        syncOtp();
        return;
    }

    if (val.length > 1) {
        const chars = val.slice(0, 6).split('');
        for (let i = 0; i < 6; i++) {
            otpDigits.value[i] = chars[i] || '';
        }
        syncOtp();
        const nextIdx = Math.min(chars.length, 5);
        otpInputs.value[nextIdx]?.focus();
        return;
    }

    otpDigits.value[idx] = val;
    syncOtp();
    if (idx < 5) {
        otpInputs.value[idx + 1]?.focus();
    }
};

const onOtpKeydown = (idx, event) => {
    if (event.key === 'Backspace' && !otpDigits.value[idx] && idx > 0) {
        otpDigits.value[idx - 1] = '';
        syncOtp();
        otpInputs.value[idx - 1]?.focus();
    }
};

const onOtpPaste = (event) => {
    const pasted = (event.clipboardData?.getData('text') || '').replace(/\D/g, '').slice(0, 6);
    if (!pasted) return;
    event.preventDefault();
    for (let i = 0; i < 6; i++) {
        otpDigits.value[i] = pasted[i] || '';
    }
    syncOtp();
    otpInputs.value[Math.min(pasted.length, 5)]?.focus();
};

const startCooldown = (seconds = 60) => {
    if (cooldownInterval) clearInterval(cooldownInterval);
    resendCooldown.value = seconds;
    cooldownInterval = setInterval(() => {
        if (resendCooldown.value > 0) {
            resendCooldown.value -= 1;
        } else {
            clearInterval(cooldownInterval);
        }
    }, 1000);
};

onUnmounted(() => {
    if (cooldownInterval) clearInterval(cooldownInterval);
});

const requestOtp = async () => {
    sendingOtp.value = true;
    generalError.value = '';
    otpMessage.value = '';
    form.clearErrors();

    try {
        const { data } = await axios.post('/register/otp/send', {
            name: form.name,
            email: form.email,
            phone: form.phone,
            password: form.password,
            password_confirmation: form.password_confirmation,
        });

        otpMessage.value = data.message;
        step.value = 2;
        startCooldown(60);
    } catch (err) {
        const errors = err.response?.data?.errors;
        if (errors) {
            Object.entries(errors).forEach(([field, msgs]) => {
                form.setError(field, Array.isArray(msgs) ? msgs[0] : msgs);
            });
        } else {
            generalError.value =
                err.response?.data?.message ||
                (locale.value === 'ar' ? 'تعذر إرسال رمز التحقق.' : 'Failed to send verification code.');
        }
    } finally {
        sendingOtp.value = false;
    }
};

const verifyAndRegister = () => {
    syncOtp();
    form.post('/register/otp/verify', {
        onError: () => {
            otpDigits.value = ['', '', '', '', '', ''];
            form.reset('otp');
            otpInputs.value[0]?.focus();
        },
    });
};
</script>

<template>
    <Head :title="`${t('auth.registerTitle')} — ${t('brand.name')}`" />

    <div class="min-h-screen bg-canvas flex flex-col">
        <div class="p-4 flex justify-end max-w-5xl w-full mx-auto">
            <ThemeLocaleControls />
        </div>

        <div class="flex-1 flex items-center justify-center p-6">
            <div class="max-w-xl w-full space-y-5">
                <div class="flex justify-center">
                    <Link href="/">
                        <BrandLogo size="lg" :show-title="false" />
                    </Link>
                </div>

                <AppAlert v-if="generalError" variant="danger">{{ generalError }}</AppAlert>
                <AppAlert v-if="otpMessage && step === 2" variant="success">{{ otpMessage }}</AppAlert>

                <!-- Step 1: Account Details + Saudi Phone -->
                <AppCard
                    v-if="step === 1"
                    :title="t('auth.registerTitle')"
                    :subtitle="t('auth.registerSubtitle')"
                >
                    <form @submit.prevent="requestOtp" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <AppInput
                                v-model="form.name"
                                :label="t('auth.name')"
                                :placeholder="t('auth.namePlaceholder')"
                                :error="form.errors.name"
                                required
                            />

                            <AppInput
                                v-model="form.email"
                                type="email"
                                :label="t('auth.email')"
                                placeholder="name@example.com"
                                :error="form.errors.email"
                                required
                            />

                            <!-- Saudi Mobile Number -->
                            <div class="space-y-1.5 sm:col-span-2">
                                <label class="block text-sm font-medium text-ink">
                                    {{ locale === 'ar' ? 'رقم الجوال السعودي' : 'Saudi Mobile Number' }}
                                    <span class="text-accent">*</span>
                                </label>
                                <div dir="ltr" class="flex items-stretch">
                                    <span class="inline-flex items-center gap-1.5 px-3 rounded-s-[5px] border border-e-0 border-border bg-surface-subtle text-xs font-medium text-ink-secondary select-none">
                                        <span>🇸🇦</span>
                                        <span class="font-mono">+966</span>
                                    </span>
                                    <input
                                        v-model="form.phone"
                                        type="tel"
                                        inputmode="numeric"
                                        placeholder="5XXXXXXXX"
                                        maxlength="12"
                                        required
                                        :class="[
                                            'w-full rounded-e-[5px] border bg-surface px-3.5 py-2 text-[16px] text-ink placeholder:text-ink-muted transition-colors duration-150 focus:outline-none focus:ring-2 font-mono',
                                            form.errors.phone
                                                ? 'border-danger focus:border-danger focus:ring-danger/15'
                                                : 'border-border hover:border-border-strong focus:border-primary focus:ring-primary/15',
                                        ]"
                                    />
                                </div>
                                <p v-if="form.errors.phone" class="text-xs text-danger">{{ form.errors.phone }}</p>
                                <p v-else class="text-xs text-ink-muted">
                                    {{ locale === 'ar' ? 'مثال: 501234567 أو 0501234567' : 'Example: 501234567 or 0501234567' }}
                                </p>
                            </div>

                            <AppInput
                                v-model="form.password"
                                type="password"
                                :label="t('auth.password')"
                                placeholder="••••••••"
                                :error="form.errors.password"
                                required
                            />

                            <AppInput
                                v-model="form.password_confirmation"
                                type="password"
                                :label="t('auth.confirmPassword')"
                                placeholder="••••••••"
                                required
                            />
                        </div>

                        <AppButton type="submit" variant="primary" :disabled="sendingOtp" class="w-full">
                            {{
                                sendingOtp
                                    ? (locale === 'ar' ? 'جاري المتابعة...' : 'Please wait...')
                                    : t('auth.submitRegister')
                            }}
                        </AppButton>

                        <p class="text-center text-sm text-ink-secondary pt-1">
                            {{ t('auth.haveAccount') }}
                            <Link href="/login" class="font-medium text-accent hover:text-accent-hover underline">
                                {{ t('nav.login') }}
                            </Link>
                        </p>
                    </form>
                </AppCard>

                <!-- Step 2: 6 Separate OTP Boxes (No Card Header) -->
                <AppCard v-else>
                    <form @submit.prevent="verifyAndRegister" class="space-y-5">
                        <div class="space-y-2.5">
                            <label class="block text-sm font-medium text-ink text-center">
                                {{ locale === 'ar' ? 'أدخل رمز التحقق (6 أرقام)' : 'Enter Verification Code (6 digits)' }}
                            </label>

                            <div dir="ltr" class="flex items-center justify-center gap-2 sm:gap-2.5" @paste="onOtpPaste">
                                <input
                                    v-for="(_, idx) in 6"
                                    :key="idx"
                                    :ref="(el) => (otpInputs[idx] = el)"
                                    :value="otpDigits[idx]"
                                    type="text"
                                    inputmode="numeric"
                                    maxlength="6"
                                    autocomplete="one-time-code"
                                    :autofocus="idx === 0"
                                    @input="onOtpInput(idx, $event)"
                                    @keydown="onOtpKeydown(idx, $event)"
                                    :class="[
                                        'w-11 h-12 sm:w-12 sm:h-13 rounded-[5px] border bg-surface text-center font-mono text-xl font-semibold text-ink transition-colors duration-150 focus:outline-none focus:ring-2',
                                        form.errors.otp
                                            ? 'border-danger focus:border-danger focus:ring-danger/15'
                                            : 'border-border hover:border-border-strong focus:border-primary focus:ring-primary/15',
                                    ]"
                                />
                            </div>

                            <p v-if="form.errors.otp" class="text-xs text-danger text-center">{{ form.errors.otp }}</p>
                        </div>

                        <AppButton type="submit" variant="primary" :disabled="form.processing || form.otp.length < 6" class="w-full">
                            {{ locale === 'ar' ? 'تأكيد الرمز وإنشاء الحساب' : 'Verify & Create Account' }}
                        </AppButton>

                        <div class="flex items-center justify-between gap-2 pt-2 text-xs">
                            <button
                                type="button"
                                :disabled="resendCooldown > 0 || sendingOtp"
                                @click="requestOtp"
                                class="text-accent hover:underline disabled:opacity-50 cursor-pointer"
                            >
                                {{
                                    resendCooldown > 0
                                        ? (locale === 'ar' ? `إعادة الإرسال بعد ${resendCooldown} ث` : `Resend in ${resendCooldown}s`)
                                        : (locale === 'ar' ? 'إعادة إرسال الرمز' : 'Resend Code')
                                }}
                            </button>

                            <button
                                type="button"
                                @click="step = 1"
                                class="text-ink-secondary hover:text-ink underline cursor-pointer"
                            >
                                {{ locale === 'ar' ? 'تعديل البيانات' : 'Edit Details' }}
                            </button>
                        </div>
                    </form>
                </AppCard>
            </div>
        </div>
    </div>
</template>
