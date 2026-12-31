<script setup>
import { useNames } from '../../composables/useNames';
import SectionHead from './SectionHead.vue';
import { wordIcon } from './serviceIcons';

defineProps({
    title: { type: String, default: '' },
    text: { type: String, default: '' },
    cards: { type: Array, default: () => [] },
});

const { t, titleOf } = useNames();
</script>

<template>
    <section id="library" class="home-wrap scroll-mt-16 pt-14 sm:pt-[88px]">
        <SectionHead :label="t('مكتبة الدروس', 'Lesson library')" :title="title" :text="text" />
        <ul class="mt-5 sm:mt-7 grid grid-cols-2 lg:grid-cols-3 gap-2.5 sm:gap-4">
            <li v-for="card in cards" :key="card.title_ar" class="rounded-card border border-border bg-surface p-4 sm:px-5 sm:pt-4 sm:pb-5 min-w-0">
                <span class="home-tile"><component :is="wordIcon(card.title_ar)" class="w-[18px] h-[18px]" :stroke-width="1.75" aria-hidden="true" /></span>
                <h3 class="mt-2 text-base sm:text-[20px] font-bold text-primary-dark leading-relaxed">{{ titleOf(card) }}</h3>
                <p class="mt-0.5 text-sm sm:text-[16px] text-ink-secondary leading-relaxed">{{ t(card.desc_ar, card.desc_en || card.desc_ar) }}</p>
            </li>
        </ul>
    </section>
</template>
