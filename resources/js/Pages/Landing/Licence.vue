<script setup>
import { Head } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import HomeLicense from '../../Components/Landing/HomeLicense.vue';

defineProps({
    landing: { type: Object, required: true },
    license: { type: Object, required: true },
    hasPlans: { type: Boolean, default: false },
});
const { t } = useNames();
</script>

<template>
    <Head :title="t('الرخصة المهنية', 'Professional licence')" />

    <PublicLayout :landing="landing">
        <section class="py-10 sm:py-[72px]">
            <HomeLicense :license="license" :has-plans="hasPlans" />
        </section>
    </PublicLayout>
</template>
