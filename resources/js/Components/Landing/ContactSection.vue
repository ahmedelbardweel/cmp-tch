<script setup>
import { computed, ref } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { CheckCircle2, Mail, MapPin, MessageCircle, Phone } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import AppButton from '../UI/AppButton.vue';
import AppInput from '../UI/AppInput.vue';
import AppTextarea from '../UI/AppTextarea.vue';
import CardArrow from '../UI/CardArrow.vue';

// The ways to reach the team, each one a card that opens it, beside a form for writing here
const props = defineProps({
    title: { type: String, default: '' },
    subtitle: { type: String, default: '' },
    location: { type: String, default: '' },
    email: { type: String, default: '' },
    phone: { type: String, default: '' },
    whatsapp: { type: String, default: '' },
    cardClass: { type: String, default: 'bg-surface' },
});

const page = usePage();
const { t } = useNames();

// 00966504883472 is easier to read as +966 50 488 3472
const readablePhone = computed(() => props.phone.replace(/[\s-]/g, '').replace(/^00/, '+').replace(/^\+966(\d{2})(\d{3})(\d{4})$/, '+966 $1 $2 $3'));

const channels = computed(() => [
    props.whatsapp && { icon: MessageCircle, label: t('واتساب', 'WhatsApp'), value: t('راسلنا مباشرة', 'Message us directly'), href: props.whatsapp, blank: true },
    props.phone && { icon: Phone, label: t('اتصال', 'Call'), value: readablePhone.value, href: `tel:${readablePhone.value.replace(/\s/g, '')}`, ltr: true },
    props.email && { icon: Mail, label: t('البريد الإلكتروني', 'Email'), value: props.email, href: `mailto:${props.email}`, ltr: true },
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
    <div class="max-w-6xl mx-auto px-4 sm:px-6 space-y-8 sm:space-y-10">
        <div class="text-center max-w-2xl mx-auto space-y-2.5">
            <h2 class="text-2xl sm:text-3xl font-bold text-primary-dark">{{ title || t('لا تتردد في الاتصال بنا', 'Feel Free to Reach Out') }}</h2>
            <p class="text-sm sm:text-base text-ink-secondary">{{ subtitle || t('للحصول على أي نوع من المعلومات — فريقنا يجيبك خلال 24 ساعة.', 'For any inquiry — our team responds within 24 hours.') }}</p>
        </div>

        <div :class="['grid grid-cols-1 gap-3 sm:gap-4 items-stretch', channels.length ? 'lg:grid-cols-12' : 'max-w-2xl mx-auto']">
            <div v-if="channels.length" class="lg:col-span-4 flex flex-col gap-3 sm:gap-4">
                <a
                    v-for="channel in channels"
                    :key="channel.href"
                    :href="channel.href"
                    :target="channel.blank ? '_blank' : undefined"
                    :rel="channel.blank ? 'noopener noreferrer' : undefined"
                    :class="['group card-link flex-1 lg:max-h-48 rounded-[5px] border border-border p-4 sm:p-5 flex items-center gap-3.5', cardClass]"
                >
                    <span class="w-11 h-11 rounded-[5px] bg-primary-soft text-primary-dark inline-flex items-center justify-center shrink-0">
                        <component :is="channel.icon" class="w-5 h-5" :stroke-width="1.75" aria-hidden="true" />
                    </span>
                    <span class="min-w-0 flex-1 space-y-0.5">
                        <span class="block text-base font-bold text-primary-dark">{{ channel.label }}</span>
                        <span class="block text-sm text-ink-secondary break-words"><bdi :dir="channel.ltr ? 'ltr' : undefined">{{ channel.value }}</bdi></span>
                    </span>
                    <CardArrow />
                </a>
                <p v-if="location" class="flex items-center justify-center lg:justify-start gap-2 px-1 py-1 text-sm text-ink-secondary">
                    <MapPin class="w-4 h-4 text-accent shrink-0" :stroke-width="1.75" aria-hidden="true" />
                    {{ location }}
                </p>
            </div>

            <div :class="['rounded-[5px] border border-border p-4 sm:p-6', channels.length ? 'lg:col-span-8' : '', cardClass]">
                <div v-if="sent" role="status" class="h-full min-h-64 flex flex-col items-center justify-center text-center gap-3">
                    <span class="w-14 h-14 rounded-[5px] bg-success-soft text-success inline-flex items-center justify-center">
                        <CheckCircle2 class="w-7 h-7" :stroke-width="1.75" aria-hidden="true" />
                    </span>
                    <h3 class="text-lg font-bold text-primary-dark">{{ t('وصلت رسالتك', 'Your message has arrived') }}</h3>
                    <p class="text-sm text-ink-secondary max-w-sm leading-relaxed">{{ page.props.flash?.contact_success || t('سنرد عليك في أقرب وقت.', 'We will reply as soon as we can.') }}</p>
                    <AppButton variant="secondary" class="min-h-[44px]" @click="sent = false">{{ t('إرسال رسالة أخرى', 'Send another message') }}</AppButton>
                </div>

                <form v-else class="space-y-4" @submit.prevent="submit">
                    <div>
                        <h3 class="text-base sm:text-lg font-bold text-primary-dark">{{ t('أو اكتب لنا هنا', 'Or write to us here') }}</h3>
                        <p class="text-sm text-ink-secondary mt-0.5">{{ t('نرد عليك على بريدك أو جوالك.', 'We will reply by email or phone.') }}</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <AppInput id="contact-name" v-model="form.name" autocomplete="name" :label="t('الاسم', 'Name')" :placeholder="t('مثال: أحمد محمد', 'e.g. Ahmed Mohammed')" :error="form.errors.name" required />
                        <AppInput id="contact-phone" v-model="form.phone" type="tel" dir="ltr" inputmode="tel" autocomplete="tel" :label="t('رقم الجوال (اختياري)', 'Mobile (optional)')" placeholder="05xxxxxxxx" :error="form.errors.phone" />
                        <AppInput id="contact-email" v-model="form.email" type="email" dir="ltr" inputmode="email" autocomplete="email" :label="t('البريد الإلكتروني', 'Email')" placeholder="name@example.com" :error="form.errors.email" required />
                        <AppInput id="contact-subject" v-model="form.subject" :label="t('الموضوع', 'Subject')" :placeholder="t('مثال: سؤال عن باقة المهارات الرقمية', 'e.g. A question about a plan')" :error="form.errors.subject" required />
                    </div>
                    <AppTextarea id="contact-message" v-model="form.message" :rows="5" :label="t('الرسالة', 'Message')" :placeholder="t('مثال: أدرّس الصف الأول المتوسط، فما الباقة المناسبة لي؟', 'e.g. I teach grade 7, which plan suits me?')" :error="form.errors.message" required />
                    <AppButton type="submit" variant="primary" :disabled="form.processing" class="w-full sm:w-auto sm:min-w-44 min-h-[44px]">{{ form.processing ? t('جارٍ الإرسال...', 'Sending...') : t('إرسال الرسالة', 'Send message') }}</AppButton>
                </form>
            </div>
        </div>
    </div>
</template>
