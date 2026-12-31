<script setup>
import SectionTitle from './SectionTitle.vue';
import { wordIcon } from './serviceIcons';

defineProps({
    title: { type: String, default: '' },
    text: { type: String, default: '' },
    features: { type: Array, default: () => [] },
    cardClass: { type: String, default: 'bg-surface' },
});
</script>

<template>
    <div class="max-w-6xl mx-auto px-4 sm:px-6 space-y-8 sm:space-y-12">
        <SectionTitle badge="حقيبتك" :title="title" :text="text" />
        <!-- One swipeable row on phones -->
        <ul class="flex md:grid md:grid-cols-2 lg:grid-cols-3 gap-3 md:gap-5 max-md:overflow-x-auto max-md:snap-x max-md:snap-mandatory max-md:-mx-4 max-md:px-4 max-md:scroll-px-4 max-md:pb-2">
            <li v-for="feature in features" :key="feature.title_ar" :class="['relative rounded-[5px] border border-border px-5 py-8 sm:px-7 sm:py-10 text-center max-md:w-[80%] max-md:shrink-0 max-md:snap-start', cardClass]">
                <i class="absolute top-3 start-3 w-5 h-5 border-t-2 border-s-2 border-accent-muted rounded-ss-[5px]" aria-hidden="true" />
                <i class="absolute bottom-3 end-3 w-5 h-5 border-b-2 border-e-2 border-accent-muted rounded-ee-[5px]" aria-hidden="true" />
                <span class="w-[72px] h-[72px] mx-auto rounded-[5px] bg-accent-soft text-accent inline-flex items-center justify-center">
                    <component :is="wordIcon(feature.title_ar)" class="w-8 h-8" :stroke-width="1.5" aria-hidden="true" />
                </span>
                <h3 class="mt-5 text-lg sm:text-xl font-bold text-primary-dark">{{ feature.title_ar }}</h3>
                <p class="mt-2 text-sm sm:text-[15px] text-ink-secondary leading-relaxed">{{ feature.desc_ar }}</p>
            </li>
        </ul>
    </div>
</template>
