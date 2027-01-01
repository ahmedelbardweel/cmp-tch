<script setup>
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Menu, X } from 'lucide-vue-next';
import { barClass } from '../../utils/topBar';
import { useLocale } from '../../composables/useLocale';
import BackButton from './BackButton.vue';
import ThemeToggle from './ThemeToggle.vue';
import Unfold from './Unfold.vue';

// The bar at the top of the landing page and of every other public page.
defineProps({
    // Where the phone's back button leads: { href, label }
    back: { type: Object, default: null },
    // The bar lies over the picture of the home page: clear, with light words
    over: { type: Boolean, default: false },
});

const page = usePage();
const bar = barClass();
const { locale, t } = useLocale();

const path = computed(() => page.url.split(/[?#]/)[0]);
const nav = computed(() => page.props.siteNav || { sections: [] });
const sectionLabels = {
    pricing: ['الباقات والاشتراكات', 'Plans & Pricing'],
    about: ['من نحن', 'About Us'],
    license: ['الرخصة المهنية', 'Licence'],
    faq: ['الأسئلة الشائعة', 'FAQ'],
    contact: ['تواصل معنا', 'Contact Us'],
};
const label = (names) => names[locale.value === 'ar' ? 0 : 1];

const links = computed(() => [
    // On the landing page itself a section link only scrolls
    // «About us» is only on a page of its own
    ...nav.value.sections.map((id) => (id === 'about' ? { href: '/about', label: label(sectionLabels[id]), section: true } : { href: path.value === '/' ? `#${id}` : `/#${id}`, label: label(sectionLabels[id]), plain: path.value === '/', section: true })),
    { href: '/students', label: label(['الطلاب', 'Students']) },
    ...(page.props.storeOpen ? [{ href: '/store', label: label(['المتجر', 'Store']) }] : []),
]);
// The plans and the licence also have a page of their own
const OWN = { '/#pricing': '/plans', '/#license': '/licence' };
const isCurrent = (href) => path.value === (OWN[href] || href) || path.value.startsWith(`${href}/`);

const plansHref = computed(() => links.value.find((link) => link.href.endsWith('#pricing')));
const menuOpen = ref(false);

const loginUrl = computed(() => nav.value.login_url || '/login');
</script>

<template>
    <header
        :class="['w-full site-head border-b border-border text-ink', bar, over && !menuOpen ? 'dark site-head-over' : '']"
    >
        <div class="home-wrap h-16 flex items-center justify-between gap-2 sm:gap-4">
            <BackButton v-if="back" :href="back.href" :label="back.label" class="md:hidden" />
            <Link href="/" :class="['inline-flex items-center gap-1.5 select-none min-w-0', back ? 'max-md:me-auto' : '']">
                <img src="/images/logo.png" alt="" width="40" height="40" class="h-8 w-8 sm:h-10 sm:w-10 object-contain shrink-0" />
                <span
                    class="font-semibold text-sm sm:text-base tracking-tight leading-none pt-1 text-accent whitespace-nowrap truncate"
                >
                    {{ t('brand.name') }}
                </span>
            </Link>

            <nav
                :aria-label="locale === 'ar' ? 'التنقل الرئيسي' : 'Main Navigation'"
                class="hidden md:flex items-center gap-x-4 lg:gap-x-5 text-sm text-ink-secondary"
            >
                <component
                    :is="link.plain ? 'a' : Link"
                    v-for="link in links"
                    :key="link.href"
                    :href="link.href"
                    :aria-current="isCurrent(link.href) ? 'page' : undefined"
                    :class="[
                        'transition whitespace-nowrap',
                        // A tablet has room for the pages only
                        link.section ? 'max-lg:hidden' : '',
                        isCurrent(link.href) ? 'text-accent font-semibold' : 'hover:text-ink',
                    ]"
                >
                    {{ link.label }}
                </component>
                <a
                    v-if="nav.blog_url"
                    :href="nav.blog_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="hover:text-ink transition"
                >
                    {{ label(['المدونة', 'Blog']) }}
                </a>
            </nav>

            <div class="flex items-center gap-1 sm:gap-1.5 shrink-0">
                <ThemeToggle />
                <component
                    :is="!page.props.auth?.user && loginUrl.startsWith('http') ? 'a' : Link"
                    :href="page.props.auth?.user ? '/dashboard' : loginUrl"
                    class="h-10 px-3 sm:px-4 inline-flex items-center justify-center text-sm font-medium rounded-full border border-border bg-surface text-ink-secondary hover:text-ink hover:bg-surface-subtle transition whitespace-nowrap shrink-0"
                >
                    {{ page.props.auth?.user ? t('nav.dashboard') : t('nav.login') }}
                </component>
                <component :is="plansHref.plain ? 'a' : Link" v-if="plansHref && !page.props.auth?.user" :href="plansHref.href" class="max-sm:hidden h-10 px-4 inline-flex items-center justify-center text-sm font-semibold rounded-full bg-logo hover:bg-logo-hover text-on-accent transition whitespace-nowrap shrink-0">
                    {{ label(['اشترك', 'Subscribe']) }}
                </component>
                <button type="button" class="md:hidden w-10 h-10 shrink-0 inline-flex items-center justify-center rounded-full border border-border bg-surface text-ink-secondary hover:text-ink hover:bg-surface-subtle transition cursor-pointer" :aria-expanded="menuOpen" :aria-label="label(['القائمة', 'Menu'])" @click="menuOpen = !menuOpen">
                    <component :is="menuOpen ? X : Menu" class="w-5 h-5" :stroke-width="1.75" aria-hidden="true" />
                </button>
            </div>
        </div>
        <Unfold>
            <nav v-if="menuOpen" class="md:hidden border-t border-border-subtle px-3 py-2 grid grid-cols-2 gap-x-2 max-h-[70dvh] overflow-y-auto" :aria-label="label(['التنقل الرئيسي', 'Main navigation'])">
                <component
                    :is="link.plain ? 'a' : Link"
                    v-for="link in links"
                    :key="link.href"
                    :href="link.href"
                    :class="['min-h-[46px] px-3 flex items-center rounded-full text-[15px] font-medium hover:bg-surface-subtle', isCurrent(link.href) ? 'text-accent' : 'text-ink']"
                    @click="menuOpen = false"
                >
                    {{ link.label }}
                </component>
                <a v-if="nav.blog_url" :href="nav.blog_url" target="_blank" rel="noopener noreferrer" class="min-h-[46px] px-3 flex items-center rounded-full text-[15px] font-medium text-ink hover:bg-surface-subtle">{{ label(['المدونة', 'Blog']) }}</a>
            </nav>
        </Unfold>
    </header>
</template>
