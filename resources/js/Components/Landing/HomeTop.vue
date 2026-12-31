<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, ChevronDown } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import HomeDesk from './HomeDesk.vue';

defineProps({
    title: { type: String, default: '' },
    text: { type: String, default: '' },
    primary: { type: String, default: '' },
    secondary: { type: String, default: '' },
});

const page = usePage();
const { t } = useNames();
const signedIn = computed(() => Boolean(page.props.auth?.user));
</script>

<template>
    <!-- As tall as the screen, with the bar lying over it, on the picture of a teacher's desk -->
    <section class="home-desk relative isolate flex items-center justify-center text-center px-5 sm:px-6 pt-36 pb-14 sm:pt-24 sm:pb-20">
        <HomeDesk />
        <div class="w-full max-w-[820px]">
            <h1 class="hero-in text-balance max-w-[620px] mx-auto text-[36px] sm:text-[52px] xl:text-[60px] font-bold text-primary-dark leading-[1.4]">{{ title }}</h1>
            <p v-if="text" class="hero-in mt-3 sm:mt-5 text-base sm:text-[19px] text-ink-secondary leading-[1.9] text-balance max-w-[500px] xl:max-w-[600px] mx-auto">{{ text }}</p>
            <div class="mt-6 flex flex-col sm:flex-row sm:justify-center gap-2.5 sm:gap-3">
                <Link :href="signedIn ? '/dashboard' : '/register'" class="home-btn bg-logo hover:bg-logo-hover text-on-accent">
                    {{ signedIn ? t('لوحة التحكم', 'Dashboard') : primary }}
                    <ArrowLeft class="w-[18px] h-[18px] shrink-0 ltr:rotate-180" :stroke-width="2" aria-hidden="true" />
                </Link>
                <Link href="/plans" class="home-btn bg-logo hover:bg-logo-hover text-on-accent">{{ secondary }}</Link>
            </div>
        </div>
        <a href="#finder" class="absolute bottom-5 start-1/2 -translate-x-1/2 rtl:translate-x-1/2 w-11 h-11 inline-flex items-center justify-center rounded-full border border-border bg-surface text-ink hover:bg-surface-subtle transition-colors" :aria-label="t('انزل إلى بقية الصفحة', 'Go down the page')">
            <ChevronDown class="w-5 h-5" :stroke-width="1.75" aria-hidden="true" />
        </a>
    </section>
</template>
