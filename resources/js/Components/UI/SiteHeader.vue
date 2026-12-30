<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import BackButton from './BackButton.vue';
import ThemeToggle from './ThemeToggle.vue';

// The bar at the top of the landing page and of every other public page.
defineProps({
    // Light text on a dark shade, for lying over the landing page picture
    overlay: { type: Boolean, default: false },
    // Where the phone's back button leads: { href, label }
    back: { type: Object, default: null },
});

const page = usePage();
const { locale, t } = useLocale();

const path = computed(() => page.url.split(/[?#]/)[0]);
const nav = computed(() => page.props.siteNav || { sections: [] });
const sectionLabels = {
    pricing: ['الباقات والاشتراكات', 'Plans & Pricing'],
    about: ['من نحن', 'About Us'],
    reviews: ['آراء المعلمين', 'Reviews'],
    faq: ['الأسئلة الشائعة', 'FAQ'],
    contact: ['تواصل معنا', 'Contact Us'],
};
const label = (names) => names[locale.value === 'ar' ? 0 : 1];

const links = computed(() => [
    // On the landing page itself a section link only scrolls
    ...nav.value.sections.map((id) => ({ href: path.value === '/' ? `#${id}` : `/#${id}`, label: label(sectionLabels[id]), plain: path.value === '/', section: true })),
    { href: '/students', label: label(['الطلاب', 'Students']) },
    { href: '/store', label: label(['المتجر', 'Store']) },
]);
const isCurrent = (href) => path.value === href || path.value.startsWith(`${href}/`);

const loginUrl = computed(() => nav.value.login_url || '/login');
</script>

<template>
    <header
        :class="[
            'w-full transition-all duration-300',
            overlay ? 'bg-gradient-to-b from-black/90 via-black/65 to-transparent' : 'bg-surface/95 backdrop-blur shadow-xs',
        ]"
    >
        <div class="max-w-6xl mx-auto px-3 sm:px-6 h-16 flex items-center justify-between gap-2 sm:gap-4">
            <BackButton v-if="back" :href="back.href" :label="back.label" class="md:hidden" />
            <Link href="/" :class="['inline-flex items-center gap-1.5 select-none min-w-0', back ? 'max-md:me-auto' : '']">
                <img src="/images/logo.png" alt="" width="40" height="40" class="h-8 w-8 sm:h-10 sm:w-10 object-contain shrink-0" />
                <span
                    :class="[
                        'font-semibold text-sm sm:text-base tracking-tight leading-none pt-1 transition-colors whitespace-nowrap truncate',
                        overlay ? 'text-[#E39A4E]' : 'text-accent',
                    ]"
                >
                    {{ t('brand.name') }}
                </span>
            </Link>

            <nav
                :aria-label="locale === 'ar' ? 'التنقل الرئيسي' : 'Main Navigation'"
                :class="['hidden md:flex items-center gap-x-4 lg:gap-x-6 text-sm transition-colors', overlay ? 'text-white/85' : 'text-ink-secondary']"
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
                        isCurrent(link.href) ? 'text-accent font-semibold' : overlay ? 'hover:text-white' : 'hover:text-ink',
                    ]"
                >
                    {{ link.label }}
                </component>
                <a
                    v-if="nav.blog_url"
                    :href="nav.blog_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    :class="overlay ? 'hover:text-white transition' : 'hover:text-ink transition'"
                >
                    {{ label(['المدونة', 'Blog']) }}
                </a>
            </nav>

            <div class="flex items-center gap-1 sm:gap-1.5 shrink-0">
                <ThemeToggle :force-dark="overlay" />
                <component
                    :is="!page.props.auth?.user && loginUrl.startsWith('http') ? 'a' : Link"
                    :href="page.props.auth?.user ? '/dashboard' : loginUrl"
                    :class="[
                        'h-9 sm:h-8 px-2.5 sm:px-3 inline-flex items-center justify-center text-xs font-medium rounded-[5px] border transition whitespace-nowrap shrink-0',
                        overlay
                            ? 'border-[#2D3838] bg-[#1B2222]/85 text-[#D1D8D8] hover:text-white hover:bg-[#242E2E]'
                            : 'border-border bg-surface text-ink-secondary hover:text-ink hover:bg-surface-subtle',
                    ]"
                >
                    {{ page.props.auth?.user ? t('nav.dashboard') : t('nav.login') }}
                </component>
            </div>
        </div>
    </header>
</template>
