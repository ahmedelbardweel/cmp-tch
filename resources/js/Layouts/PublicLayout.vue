<script setup>
import SiteFooter from '../Components/Landing/SiteFooter.vue';
import SiteHeader from '../Components/UI/SiteHeader.vue';

// The home page and the pages that belong to it: plans, the licence, and about us
defineProps({ landing: { type: Object, default: () => ({}) } });
</script>

<template>
    <div class="min-h-screen flex flex-col bg-page">
        <SiteHeader class="sticky top-0 z-30" />
        <main class="flex-1"><slot /></main>
        <SiteFooter :landing="landing" />
    </div>
</template>
