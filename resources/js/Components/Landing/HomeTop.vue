<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, ChevronDown } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import HomeDesk from './HomeDesk.vue';
import TypedTitle from './TypedTitle.vue';

const props = defineProps({
    title: { type: String, default: '' },
    text: { type: String, default: '' },
    primary: { type: String, default: '' },
    secondary: { type: String, default: '' },
    license: { type: Boolean, default: false },
});

const page = usePage();
const { t } = useNames();
const signedIn = computed(() => Boolean(page.props.auth?.user));
// From the sign-in page a new teacher reaches the page that makes an account
const loginUrl = computed(() => page.props.siteNav?.login_url || '/login');

// The owner's title comes first, a part at a time, then what the site holds
const lines = computed(() => [
    ...props.title.split(/[،,.؛\n]+/).map((part) => part.trim()).filter(Boolean),
    t('تحضير وعروض', 'Plans and slides'),
    t('واختبارات جاهزة', 'And ready tests'),
    t('لمواد الحاسب', 'For computing'),
    ...(props.license ? [t('وللرخصة المهنية', 'And the licence')] : []),
    t('ابدأ بحساب مجاني', 'Start for free'),
]);
</script>

<template>
    <!-- As tall as the screen, with the bar lying over it, on the picture of a teacher's desk -->
    <section class="home-desk relative isolate flex items-center justify-center text-center px-5 sm:px-6 pt-36 pb-14 sm:pt-24 sm:pb-20">
        <HomeDesk />
        <div class="w-full max-w-[820px]">
            <TypedTitle :title="title" :lines="lines" />
            <p v-if="text" class="hero-in mt-3 sm:mt-5 text-base sm:text-[19px] lg:text-[21px] xl:text-[clamp(24px,1.5vw,30px)] text-ink-secondary leading-[1.9] text-balance max-w-[500px] lg:max-w-[540px] xl:max-w-[740px] mx-auto">{{ text }}</p>
            <div class="home-top-actions mt-6 xl:mt-8 flex flex-col sm:flex-row sm:justify-center gap-2.5 sm:gap-3">
                <component :is="!signedIn && loginUrl.startsWith('http') ? 'a' : Link" :href="signedIn ? '/dashboard' : loginUrl" class="home-btn bg-logo hover:bg-logo-hover text-on-accent">
                    {{ signedIn ? t('لوحة التحكم', 'Dashboard') : primary }}
                    <ArrowLeft class="w-[18px] h-[18px] shrink-0 ltr:rotate-180" :stroke-width="2" aria-hidden="true" />
                </component>
                <Link href="/plans" class="home-btn bg-logo hover:bg-logo-hover text-on-accent">{{ secondary }}</Link>
            </div>
        </div>
        <a href="#paths" class="absolute bottom-5 start-1/2 -translate-x-1/2 rtl:translate-x-1/2 w-11 h-11 inline-flex items-center justify-center rounded-full border border-border bg-surface text-ink hover:bg-surface-subtle transition-colors" :aria-label="t('انزل إلى بقية الصفحة', 'Go down the page')">
            <ChevronDown class="w-5 h-5" :stroke-width="1.75" aria-hidden="true" />
        </a>
    </section>
</template>
