<script setup>
import PlanCards from './PlanCards.vue';

defineProps({
    title: { type: String, default: '' },
    text: { type: String, default: '' },
    plans: { type: Array, default: () => [] },
});
</script>

<template>
    <section id="pricing" class="scroll-mt-16 mt-10 sm:mt-[78px] bg-band">
        <div class="home-wrap py-10 sm:py-[60px] space-y-7 sm:space-y-10">
            <div class="text-center max-w-2xl mx-auto space-y-3">
                <h2 class="text-[28px] sm:text-[40px] font-bold text-primary-dark leading-snug">{{ title }}</h2>
                <p v-if="text" class="text-[15px] sm:text-[17px] text-ink-secondary leading-relaxed">{{ text }}</p>
            </div>
            <PlanCards :plans="plans" />
        </div>
    </section>
</template>
