<script setup>
import { computed, nextTick, onUnmounted, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import http from '../../utils/http';
import { useLocale } from '../../composables/useLocale';
import AuthLayout from '../../Layouts/AuthLayout.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppAlert from '../../Components/UI/AppAlert.vue';
import GenderPicker from '../../Components/UI/GenderPicker.vue';
import GoogleButton from '../../Components/UI/GoogleButton.vue';
import SaudiPhoneInput from '../../Components/UI/SaudiPhoneInput.vue';
import AvatarPicker from '../../Components/UI/AvatarPicker.vue';

defineProps({ canAddAvatar: Boolean, canSetGender: Boolean, canUseGoogle: Boolean });

const { locale, t } = useLocale();

// 1 = who the teacher is, 2 = the phone, password and photo, 3 = the code that was sent. Short parts, so each fits the screen.
const step = ref(1);
const PARTS = { name: 1, email: 1, gender: 1, phone: 2, password: 2, password_confirmation: 2 };
// Back to the part that holds the first wrong field
const showWrong = async (fields) => {
    const parts = fields.map((field) => PARTS[field]).filter(Boolean);
    if (!parts.length) return false;
    step.value = Math.min(...parts);
    await nextTick();
    document.querySelector('.auth-page [aria-invalid="true"]')?.focus();
    return true;
};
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
    gender: '',
    avatar_file: null,
});

// The photo is kept here and sent with the code, when the account is created
const photo = ref('');
const setPhoto = (file) => {
    if (photo.value) URL.revokeObjectURL(photo.value);
    form.avatar_file = file;
    photo.value = file ? URL.createObjectURL(file) : '';
};
onUnmounted(() => setPhoto(null));

const heading = computed(() => {
    const ar = locale.value === 'ar';
    if (step.value === 1) return { title: t('auth.registerTitle'), subtitle: t('auth.registerSubtitle') };
    if (step.value === 2) return { title: ar ? 'جوالك وكلمة المرور' : 'Your phone and password', subtitle: ar ? 'بعدها نرسل رمز التحقق إلى بريدك' : 'Then we send a code to your email' };
    return {
        title: ar ? 'أدخل رمز التحقق' : 'Enter your code',
        subtitle: ar ? `أرسلنا رمزًا من 6 أرقام إلى \u2068${form.email}\u2069` : `We sent a 6-digit code to ${form.email}`,
    };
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
        const { data } = await http.post('/register/otp/send', {
            name: form.name,
            email: form.email,
            phone: form.phone,
            password: form.password,
            password_confirmation: form.password_confirmation,
        });

        // The first time, the title of the next step already says where the code went
        otpMessage.value = step.value === 3 ? data.message : '';
        step.value = 3;
        startCooldown(60);
        await nextTick();
        window.scrollTo(0, 0);
        otpInputs.value[0]?.focus();
    } catch (err) {
        const errors = err.response?.data?.errors;
        if (errors) {
            Object.entries(errors).forEach(([field, msgs]) => {
                form.setError(field, Array.isArray(msgs) ? msgs[0] : msgs);
            });
            await showWrong(Object.keys(errors));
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
        onError: async (errors) => {
            otpDigits.value = ['', '', '', '', '', ''];
            form.reset('otp');
            if (!(await showWrong(Object.keys(errors)))) otpInputs.value[0]?.focus();
        },
    });
};
</script>

<template>
    <Head :title="`${t('auth.registerTitle')} — ${t('brand.name')}`" />

    <AuthLayout :title="heading.title" :subtitle="heading.subtitle" :step="step" :steps="3">
        <template #alert>
            <AppAlert v-if="generalError" variant="danger">{{ generalError }}</AppAlert>
            <AppAlert v-if="otpMessage && step === 3" variant="success">{{ otpMessage }}</AppAlert>
        </template>

        <GoogleButton v-if="canUseGoogle && step === 1" class="auth-google" />

        <form v-if="step === 1" class="auth-form" @submit.prevent="step = 2">
            <AppInput
                id="register-name"
                v-model="form.name"
                autocomplete="name"
                :label="t('auth.name')"
                :placeholder="t('auth.namePlaceholder')"
                :error="form.errors.name"
                required
            />

            <AppInput
                id="register-email"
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

            <div v-if="canSetGender" class="space-y-1.5">
                <p class="text-sm font-medium text-ink">{{ locale === 'ar' ? 'معلم أم معلمة؟' : 'Are you a man or a woman teacher?' }} <span class="text-accent">*</span></p>
                <GenderPicker v-model="form.gender" />
                <p v-if="form.errors.gender" class="text-xs text-danger">{{ form.errors.gender }}</p>
                <p v-else class="auth-extra text-xs text-ink-secondary">{{ locale === 'ar' ? 'لنعرض لك الملفات بالصيغة المناسبة.' : 'So files appear in the right wording.' }}</p>
            </div>

            <AppButton action="next" type="submit" variant="primary" class="w-full min-h-[44px]">{{ locale === 'ar' ? 'التالي' : 'Next' }}</AppButton>

            <p class="auth-other text-center text-sm text-ink-secondary">
                <span>{{ t('auth.haveAccount') }}</span>
                {{ ' ' }}
                <Link href="/login" class="min-h-[44px] inline-flex items-center font-semibold text-accent hover:text-accent-hover underline px-1">
                    {{ t('nav.login') }}
                </Link>
            </p>
        </form>

        <form v-else-if="step === 2" class="auth-form" @submit.prevent="requestOtp">
            <AvatarPicker
                v-if="canAddAvatar"
                :src="photo || null"
                :name="form.name"
                size="w-18 h-18 text-2xl"
                :hint="locale === 'ar' ? 'صورتك (اختيارية)' : 'Your photo (optional)'"
                @choose="setPhoto"
                @remove="setPhoto(null)"
            />

            <SaudiPhoneInput v-model="form.phone" :error="form.errors.phone" />

            <div class="auth-form sm:grid! sm:grid-cols-2 sm:gap-4!">
                <AppInput
                    id="register-password"
                    v-model="form.password"
                    type="password"
                    autocomplete="new-password"
                    :label="t('auth.password')"
                    :hint="locale === 'ar' ? '8 أحرف على الأقل' : 'At least 8 characters'"
                    placeholder="••••••••"
                    :error="form.errors.password"
                    required
                />

                <AppInput
                    id="register-password-confirm"
                    v-model="form.password_confirmation"
                    type="password"
                    autocomplete="new-password"
                    :label="t('auth.confirmPassword')"
                    placeholder="••••••••"
                    :error="form.errors.password_confirmation"
                    required
                />
            </div>

            <div class="flex gap-3">
                <AppButton variant="secondary" class="auth-back min-h-[44px] px-6" :disabled="sendingOtp" @click="step = 1">{{ locale === 'ar' ? 'رجوع' : 'Back' }}</AppButton>
                <AppButton action="next" :loading="sendingOtp" type="submit" variant="primary" :disabled="sendingOtp" class="flex-1 min-h-[44px]">
                    {{ sendingOtp ? (locale === 'ar' ? 'جاري إرسال رمز التحقق...' : 'Sending verification code...') : t('auth.submitRegister') }}
                </AppButton>
            </div>
        </form>

        <form v-else @submit.prevent="verifyAndRegister" class="auth-form">
            <div class="space-y-2.5">
                <div dir="ltr" class="grid grid-cols-6 gap-1.5 sm:gap-2.5 sm:max-w-xs mx-auto" @paste="onOtpPaste">
                    <input
                        v-for="(_, idx) in 6"
                        :key="idx"
                        :aria-label="locale === 'ar' ? `الرقم ${idx + 1} من 6` : `Digit ${idx + 1} of 6`"
                        :ref="(el) => (otpInputs[idx] = el)"
                        :value="otpDigits[idx]"
                                :placeholder="idx + 1"
                        type="text"
                        inputmode="numeric"
                        maxlength="6"
                        autocomplete="one-time-code"
                        :autofocus="idx === 0"
                        @input="onOtpInput(idx, $event)"
                        @keydown="onOtpKeydown(idx, $event)"
                        :aria-invalid="form.errors.otp ? 'true' : undefined"
                        class="field w-full h-12 sm:h-13 px-0 text-center font-mono text-xl font-semibold"
                    />
                </div>

                <p v-if="form.errors.otp || form.errors.avatar_file" class="text-xs text-danger text-center">{{ form.errors.otp || form.errors.avatar_file }}</p>
            </div>

            <AppButton action="save" :loading="form.processing" type="submit" :disabled="form.processing || form.otp.length < 6" class="w-full min-h-[44px]">
                {{ form.processing ? (locale === 'ar' ? 'جاري التحقق...' : 'Verifying...') : (locale === 'ar' ? 'تأكيد الرمز وإنشاء الحساب' : 'Verify & Create Account') }}
            </AppButton>

            <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-sm">
                <button
                    type="button"
                    :disabled="resendCooldown > 0 || sendingOtp"
                    @click="requestOtp"
                    class="min-h-[44px] inline-flex items-center font-medium text-accent hover:underline disabled:opacity-50 cursor-pointer"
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
                    class="min-h-[44px] inline-flex items-center text-ink-secondary hover:text-ink underline cursor-pointer"
                >
                    {{ locale === 'ar' ? 'تعديل البيانات' : 'Edit Details' }}
                </button>
            </div>
        </form>
    </AuthLayout>
</template>
