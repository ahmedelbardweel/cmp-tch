<script setup>
import { useNames } from '../../composables/useNames';
import SectionHead from './SectionHead.vue';

// Only what the owner approved; while there is none the section is not there
defineProps({ reviews: { type: Array, default: () => [] } });
const { locale, t } = useNames();
</script>

<template>
    <section id="reviews" class="home-wrap scroll-mt-16 pt-10 sm:pt-[74px] space-y-6">
        <SectionHead :label="t('من زملائك', 'From your colleagues')" :title="t('آراء المعلمين', 'What teachers say')" />
        <div class="reviews-row md:grid md:grid-cols-2 lg:grid-cols-3 gap-3 md:gap-5 max-md:flex max-md:overflow-x-auto max-md:snap-x max-md:snap-mandatory max-md:-mx-4 max-md:px-4 max-md:scroll-px-4" tabindex="0" role="region" :aria-label="locale === 'ar' ? 'آراء المعلمين' : 'Teacher reviews'">
            <div
                v-for="rev in reviews"
                :key="rev.id"
                :class="['bg-surface', 'border border-border rounded-card p-5 md:p-6 flex flex-col justify-between gap-5 max-md:w-[85%] max-md:shrink-0 max-md:snap-start']"
            >
                <div class="space-y-3">
                    <div class="flex items-center gap-0.5 text-base">
                        <span
                            v-for="s in 5"
                            :key="s"
                            :class="s <= rev.rating ? 'text-accent' : 'text-border-strong'"
                        >
                            ★
                        </span>
                    </div>
                    <p class="text-sm text-ink-secondary leading-relaxed">
                        «{{ rev.content }}»
                    </p>
                </div>

                <div class="pt-3 border-t border-border-subtle">
                    <div class="font-semibold text-sm text-ink">{{ rev.author_name }}</div>
                    <div v-if="rev.author_title" class="text-xs text-ink-muted mt-0.5">{{ rev.author_title }}</div>
                </div>
            </div>
        </div>
    </section>
</template>
