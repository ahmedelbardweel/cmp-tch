<script setup>
import SiteFooter from '../Components/Landing/SiteFooter.vue';
import WhatsappButton from '../Components/Landing/WhatsappButton.vue';
import SiteHeader from '../Components/UI/SiteHeader.vue';

// The home page and the pages that belong to it: plans, the licence, and about us
defineProps({
    landing: { type: Object, default: () => ({}) },
    // The bar lies clear over the top of the page
    over: { type: Boolean, default: false },
});
</script>

<template>
    <div class="min-h-screen flex flex-col bg-page">
        <SiteHeader class="sticky top-0 z-30" :over="over" />
        <main class="flex-1"><slot /></main>
        <SiteFooter :landing="landing" />
        <WhatsappButton :landing="landing" />
    </div>
</template>
