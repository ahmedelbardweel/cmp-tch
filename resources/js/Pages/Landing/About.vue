<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import ContactSection from '../../Components/Landing/ContactSection.vue';
import SectionHead from '../../Components/Landing/SectionHead.vue';

const props = defineProps({ landing: { type: Object, required: true } });

const { locale, t } = useNames();
const field = (base) => t(props.landing[`${base}_ar`], props.landing[`${base}_en`] || props.landing[`${base}_ar`]) || '';
const aboutPoints = computed(() => (Array.isArray(props.landing.about_points) ? props.landing.about_points : []));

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
</script>

<template>
    <Head :title="t('من نحن وتواصل معنا', 'About and contact')" />

    <PublicLayout :landing="landing">
        <section v-if="landing.show_about ?? true" id="about" class="home-wrap py-10 sm:py-[60px] space-y-6 sm:space-y-8">
            <SectionHead class="max-w-3xl" :label="t('من نحن', 'About us')" :title="field('about_title')" :text="field('about_body')" />
            <div v-if="aboutPoints.length" class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div
                    v-for="(point, idx) in aboutPoints"
                    :key="idx"
                    :class="['bg-surface', 'border border-border rounded-card p-5 sm:p-6 space-y-2.5']"
                >
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-mini bg-accent-soft text-accent border border-accent/20 inline-flex items-center justify-center text-xs font-bold tabular-nums shrink-0">
                            0{{ idx + 1 }}
                        </span>
                        <h3 class="text-base font-bold text-primary-dark leading-snug">
                            {{ locale === 'ar' ? point.title_ar : (point.title_en || point.title_ar) }}
                        </h3>
                    </div>
                    <p class="text-sm text-ink-secondary leading-relaxed">
                        {{ locale === 'ar' ? point.desc_ar : (point.desc_en || point.desc_ar) }}
                    </p>
                </div>
            </div>
        </section>
        <section v-if="landing.show_contact ?? true" id="contact" class="scroll-mt-16 py-10 sm:py-[60px] bg-band">
            <ContactSection
                :title="field('contact_title')"
                :subtitle="field('contact_subtitle')"
                :location="field('contact_location')"
                :email="landing.contact_email || ''"
                :phone="landing.contact_phone || ''"
                :whatsapp="whatsappHref"
            />
        </section>
    </PublicLayout>
</template>
