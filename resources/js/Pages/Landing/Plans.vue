<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import PlanCards from '../../Components/Landing/PlanCards.vue';
import SectionHead from '../../Components/Landing/SectionHead.vue';

const props = defineProps({
    landing: { type: Object, required: true },
    plans: { type: Array, default: () => [] },
});

const { t } = useNames();

const title = computed(() => t(props.landing.pricing_title_ar, props.landing.pricing_title_en || props.landing.pricing_title_ar));
const text = computed(() => t(props.landing.pricing_subtitle_ar, props.landing.pricing_subtitle_en || props.landing.pricing_subtitle_ar));
</script>

<template>
    <Head :title="t('الباقات', 'Plans')" />

    <PublicLayout :landing="landing">
        <section class="home-wrap py-10 sm:py-[60px] space-y-6 sm:space-y-8">
            <SectionHead :label="t('الباقات', 'Plans')" :title="title" :text="text" />
            <PlanCards :plans="plans" />
        </section>
    </PublicLayout>
</template>
