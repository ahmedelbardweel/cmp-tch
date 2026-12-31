<script setup>
import { computed, ref } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { CheckCircle2, Mail, MapPin, MessageCircle, Phone } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import AppButton from '../UI/AppButton.vue';
import AppInput from '../UI/AppInput.vue';
import AppTextarea from '../UI/AppTextarea.vue';
import CardArrow from '../UI/CardArrow.vue';
import HomeSection from './HomeSection.vue';

// The ways to reach the team, each one a card that opens it, beside a form for writing here
const props = defineProps({ landing: { type: Object, required: true } });

const page = usePage();
const { t } = useNames();
const field = (base) => t(props.landing[`${base}_ar`], props.landing[`${base}_en`] || props.landing[`${base}_ar`]) || '';
const phone = computed(() => props.landing.contact_phone || '');
const email = computed(() => props.landing.contact_email || '');
const location = computed(() => field('contact_location'));

const whatsappDigits = computed(() => {
    const raw = props.landing.contact_whatsapp || props.landing.contact_phone || '';
    // wa.me wants 9665…, however the number was written in the settings
    return String(raw).replace(/\D+/g, '').replace(/^00/, '').replace(/^0?5(?=\d{8}$)/, '9665');
});

const whatsappHref = computed(() => {
    if (props.landing.social_whatsapp) return props.landing.social_whatsapp;
    if (whatsappDigits.value) return `https://wa.me/${whatsappDigits.value}`;
    return '';
});

// 00966504883472 is easier to read as +966 50 488 3472
const readablePhone = computed(() => phone.value.replace(/[\s-]/g, '').replace(/^00/, '+').replace(/^\+966(\d{2})(\d{3})(\d{4})$/, '+966 $1 $2 $3'));

const channels = computed(() => [
    whatsappHref.value && { icon: MessageCircle, label: t('واتساب', 'WhatsApp'), value: t('راسلنا مباشرة', 'Message us directly'), href: whatsappHref.value, blank: true },
    phone.value && { icon: Phone, label: t('اتصال', 'Call'), value: readablePhone.value, href: `tel:${readablePhone.value.replace(/\s/g, '')}`, ltr: true },
    email.value && { icon: Mail, label: t('البريد الإلكتروني', 'Email'), value: email.value, href: `mailto:${email.value}`, ltr: true },
].filter(Boolean));

const form = useForm({ name: '', email: '', phone: '', subject: '', message: '' });
const sent = ref(Boolean(page.props.flash?.contact_success));

const submit = () => form.post('/contact', {
    preserveScroll: true,
    onSuccess: () => {
        form.reset();
        sent.value = true;
    },
});
</script>

<template>
    <HomeSection
        id="contact"
        band
        :label="t('تواصل معنا', 'Contact us')"
        :title="field('contact_title') || t('لا تتردد في الاتصال بنا', 'Feel Free to Reach Out')"
        :text="field('contact_subtitle') || t('للحصول على أي نوع من المعلومات — فريقنا يجيبك خلال 24 ساعة.', 'For any inquiry — our team responds within 24 hours.')"
    >
        <div :class="['grid grid-cols-1 gap-3 sm:gap-4 items-stretch', channels.length ? 'lg:grid-cols-12' : 'max-w-2xl mx-auto']">
            <div v-if="channels.length" class="lg:col-span-4 flex flex-col gap-3 sm:gap-4">
                <a
                    v-for="channel in channels"
                    :key="channel.href"
                    :href="channel.href"
                    :target="channel.blank ? '_blank' : undefined"
                    :rel="channel.blank ? 'noopener noreferrer' : undefined"
                    :class="['group card-link flex-1 lg:max-h-48 rounded-card border border-border p-4 sm:p-5 flex items-center gap-3.5 bg-surface']"
                >
                    <span class="home-tile text-accent">
                        <component :is="channel.icon" class="w-[18px] h-[18px]" :stroke-width="1.75" aria-hidden="true" />
                    </span>
                    <span class="min-w-0 flex-1 space-y-0.5">
                        <span class="block text-base sm:text-[20px] font-bold text-primary-dark">{{ channel.label }}</span>
                        <span class="block text-[15px] sm:text-[16px] text-ink-secondary break-words"><bdi :dir="channel.ltr ? 'ltr' : undefined">{{ channel.value }}</bdi></span>
                    </span>
                    <CardArrow />
                </a>
                <p v-if="location" class="flex items-center justify-center lg:justify-start gap-2 px-1 py-1 text-sm text-ink-secondary">
                    <MapPin class="w-4 h-4 text-accent shrink-0" :stroke-width="1.75" aria-hidden="true" />
                    {{ location }}
                </p>
            </div>

            <div :class="['rounded-card border border-border p-4 sm:p-6', channels.length ? 'lg:col-span-8' : '', 'bg-surface']">
                <div v-if="sent" role="status" class="h-full min-h-64 flex flex-col items-center justify-center text-center gap-3">
                    <span class="w-14 h-14 rounded-mini bg-success-soft text-success inline-flex items-center justify-center">
                        <CheckCircle2 class="w-7 h-7" :stroke-width="1.75" aria-hidden="true" />
                    </span>
                    <h3 class="text-lg font-bold text-primary-dark">{{ t('وصلت رسالتك', 'Your message has arrived') }}</h3>
                    <p class="text-sm text-ink-secondary max-w-sm leading-relaxed">{{ page.props.flash?.contact_success || t('سنرد عليك في أقرب وقت.', 'We will reply as soon as we can.') }}</p>
                    <AppButton action="send" class="min-h-[44px]" @click="sent = false">{{ t('إرسال رسالة أخرى', 'Send another message') }}</AppButton>
                </div>

                <form v-else class="space-y-4" @submit.prevent="submit">
                    <div>
                        <h3 class="text-lg sm:text-[20px] font-bold text-primary-dark">{{ t('أو اكتب لنا هنا', 'Or write to us here') }}</h3>
                        <p class="text-[15px] sm:text-[16px] text-ink-secondary mt-0.5">{{ t('نرد عليك على بريدك أو جوالك.', 'We will reply by email or phone.') }}</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <AppInput id="contact-name" v-model="form.name" autocomplete="name" :label="t('الاسم', 'Name')" :placeholder="t('مثال: أحمد محمد', 'e.g. Ahmed Mohammed')" :error="form.errors.name" required />
                        <AppInput id="contact-phone" v-model="form.phone" type="tel" dir="ltr" inputmode="tel" autocomplete="tel" :label="t('رقم الجوال (اختياري)', 'Mobile (optional)')" placeholder="05xxxxxxxx" :error="form.errors.phone" />
                        <AppInput id="contact-email" v-model="form.email" type="email" dir="ltr" inputmode="email" autocomplete="email" :label="t('البريد الإلكتروني', 'Email')" placeholder="name@example.com" :error="form.errors.email" required />
                        <AppInput id="contact-subject" v-model="form.subject" :label="t('الموضوع', 'Subject')" :placeholder="t('مثال: سؤال عن باقة المهارات الرقمية', 'e.g. A question about a plan')" :error="form.errors.subject" required />
                    </div>
                    <AppTextarea id="contact-message" v-model="form.message" :rows="5" :label="t('الرسالة', 'Message')" :placeholder="t('مثال: أدرّس الصف الأول المتوسط، فما الباقة المناسبة لي؟', 'e.g. I teach grade 7, which plan suits me?')" :error="form.errors.message" required />
                    <AppButton action="send" :loading="form.processing" type="submit" class="w-full sm:w-auto sm:min-w-44 min-h-[48px] !text-[16px]">{{ form.processing ? t('جارٍ الإرسال...', 'Sending...') : t('إرسال الرسالة', 'Send message') }}</AppButton>
                </form>
            </div>
        </div>
    </HomeSection>
</template>
