<script setup>
import { Head } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import ContactSection from '../../Components/Landing/ContactSection.vue';
import HomeAbout from '../../Components/Landing/HomeAbout.vue';

defineProps({ landing: { type: Object, required: true } });
const { t } = useNames();
</script>

<template>
    <Head :title="t('من نحن وتواصل معنا', 'About and contact')" />

    <PublicLayout :landing="landing">
        <HomeAbout v-if="landing.show_about ?? true" first :landing="landing" />
        <ContactSection v-if="landing.show_contact ?? true" :landing="landing" />
        <div v-else class="pb-10 sm:pb-[60px]" />
    </PublicLayout>
</template>
