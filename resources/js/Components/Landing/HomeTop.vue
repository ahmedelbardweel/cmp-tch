<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';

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
    <section class="home-wrap pt-8 sm:pt-[72px] text-center">
        <div class="max-w-[820px] mx-auto">
            <h1 class="hero-in text-balance text-[36px] sm:text-[52px] xl:text-[60px] font-bold text-primary-dark leading-[1.4]">{{ title }}</h1>
            <p v-if="text" class="hero-in mt-3 sm:mt-5 text-base sm:text-[19px] text-ink-secondary leading-[1.9] max-w-[600px] mx-auto">{{ text }}</p>
            <div class="mt-6 flex flex-col sm:flex-row sm:justify-center gap-2.5 sm:gap-3">
                <Link :href="signedIn ? '/dashboard' : '/register'" class="home-btn bg-logo hover:bg-logo-hover text-on-accent">
                    {{ signedIn ? t('لوحة التحكم', 'Dashboard') : primary }}
                    <ArrowLeft class="w-[18px] h-[18px] shrink-0 ltr:rotate-180" :stroke-width="2" aria-hidden="true" />
                </Link>
                <a href="#finder" class="home-btn border border-border-strong text-ink hover:bg-surface-subtle">{{ secondary }}</a>
            </div>
        </div>
    </section>
</template>
