<script setup>
import { computed, ref } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { CheckCircle2, Mail, MapPin, MessageCircle, Phone } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import AppButton from '../UI/AppButton.vue';
import AppInput from '../UI/AppInput.vue';
import AppTextarea from '../UI/AppTextarea.vue';
import HomeSection from './HomeSection.vue';

// The ways to reach the team on one dark card, beside a form for writing here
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
    whatsappHref.value && { icon: MessageCircle, label: t('راسلنا عبر واتساب', 'WhatsApp us'), href: whatsappHref.value, blank: true },
    phone.value && { icon: Phone, label: t('اتصل بنا', 'Call us'), href: `tel:${readablePhone.value.replace(/\s/g, '')}` },
    !whatsappHref.value && !phone.value && email.value && { icon: Mail, label: t('راسلنا بالبريد', 'Email us'), href: `mailto:${email.value}` },
].filter(Boolean));
const details = computed(() => [
    location.value && { icon: MapPin, label: t('الموقع', 'Location'), value: location.value },
    email.value && { icon: Mail, label: t('البريد الإلكتروني', 'Email'), value: email.value, ltr: true },
    phone.value && { icon: Phone, label: t('الجوال / واتساب', 'Phone / WhatsApp'), value: readablePhone.value, ltr: true },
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
        :title="field('contact_title') || t('لا تتردد في الاتصال بنا', 'Feel Free to Reach Out')"
        :text="field('contact_subtitle') || t('للحصول على أي نوع من المعلومات — فريقنا يجيبك خلال 24 ساعة.', 'For any inquiry — our team responds within 24 hours.')"
    >
        <div :class="['grid grid-cols-1 gap-3 sm:gap-4 items-stretch', channels.length ? 'lg:grid-cols-12' : 'max-w-2xl mx-auto']">
            <div v-if="channels.length" class="lg:col-span-5 home-dots rounded-[20px] border border-white/10 bg-panel text-white p-5 sm:p-7 flex flex-col">
                <h3 class="text-xl sm:text-[23px] font-bold text-center">{{ t('معلومات التواصل', 'Contact details') }}</h3>
                <p class="mt-1 text-[15px] sm:text-[16px] text-white/80 text-center">{{ t('اختر الطريقة الأنسب لك، وكلها تصل إلى الفريق نفسه.', 'Choose what suits you; all of them reach the same team.') }}</p>
                <ul class="mt-5 space-y-2.5">
                    <li v-for="row in details" :key="row.label" class="min-h-[68px] rounded-ctl border border-white/15 bg-white/[0.07] px-4 py-2.5 flex items-center gap-3.5">
                        <component :is="row.icon" class="w-5 h-5 text-[#E39A4E] shrink-0" :stroke-width="1.75" aria-hidden="true" />
                        <span class="min-w-0">
                            <span class="block text-sm text-white/75">{{ row.label }}</span>
                            <bdi :dir="row.ltr ? 'ltr' : undefined" class="block text-base sm:text-[17px] font-semibold break-words">{{ row.value }}</bdi>
                        </span>
                    </li>
                </ul>
                <div class="mt-auto pt-5 flex flex-wrap gap-2.5">
                    <a v-for="channel in channels" :key="channel.href" :href="channel.href" :target="channel.blank ? '_blank' : undefined" :rel="channel.blank ? 'noopener noreferrer' : undefined" :class="['home-btn flex-1', channel.blank ? 'bg-logo hover:bg-logo-hover text-on-accent' : 'border border-white/25 text-white hover:bg-white/10']"><component :is="channel.icon" class="w-[18px] h-[18px] shrink-0" :stroke-width="1.75" aria-hidden="true" />{{ channel.label }}</a>
                </div>
            </div>

            <div :class="['rounded-card border border-border p-4 sm:p-6', channels.length ? 'lg:col-span-7' : '', 'bg-surface']">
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
