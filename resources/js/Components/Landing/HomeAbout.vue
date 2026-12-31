<script setup>
import { computed } from 'vue';
import { Eye, LayoutGrid, TrendingUp } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import HomeSection from './HomeSection.vue';

const props = defineProps({ landing: { type: Object, required: true }, first: { type: Boolean, default: false } });
const { t, titleOf } = useNames();
const field = (base) => t(props.landing[`${base}_ar`], props.landing[`${base}_en`] || props.landing[`${base}_ar`]) || '';
const points = computed(() => (Array.isArray(props.landing.about_points) ? props.landing.about_points : []));
const ICONS = [Eye, LayoutGrid, TrendingUp];
</script>

<template>
    <HomeSection id="about" :first="first" :label="t('من نحن', 'About us')" :title="field('about_title')" :text="field('about_body')">
        <ul v-if="points.length" class="grid gap-3 sm:gap-4 md:grid-cols-3">
            <li v-for="(point, n) in points" :key="n" class="rounded-card border border-border bg-surface p-4 sm:p-5 min-w-0">
                <div class="flex items-center gap-3">
                    <span class="home-tile text-accent"><component :is="ICONS[n % 3]" class="w-[18px] h-[18px]" :stroke-width="1.75" aria-hidden="true" /></span>
                    <h3 class="text-lg sm:text-[20px] font-bold text-primary-dark leading-snug">{{ titleOf(point) }}</h3>
                </div>
                <p class="mt-2.5 text-[15px] sm:text-[16px] text-ink-secondary leading-[1.85]">{{ t(point.desc_ar, point.desc_en || point.desc_ar) }}</p>
            </li>
        </ul>
    </HomeSection>
</template>
