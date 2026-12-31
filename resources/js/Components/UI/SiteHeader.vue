<script setup>
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Menu, X } from 'lucide-vue-next';
import { barClass } from '../../utils/topBar';
import { useNames } from '../../composables/useNames';
import { useLocale } from '../../composables/useLocale';
import BackButton from './BackButton.vue';
import ThemeToggle from './ThemeToggle.vue';
import Unfold from './Unfold.vue';

// The bar at the top of the home page and of every other public page.
defineProps({
    // Where the phone's back button leads: { href, label }
    back: { type: Object, default: null },
});

const page = usePage();
const bar = barClass();
const { t: word } = useLocale();
const { t } = useNames();

const path = computed(() => page.url.split(/[?#]/)[0]);
const nav = computed(() => page.props.siteNav || { sections: [] });

const links = computed(() => [
    // On the home page itself the link only scrolls
    { href: path.value === '/' ? '#library' : '/#library', name: t('مكتبة الدروس', 'Lesson library'), tag: path.value === '/' ? 'a' : Link, current: path.value === '/' },
    nav.value.sections.includes('license') && { href: '/licence', name: t('الرخصة المهنية', 'Licence') },
    { href: '/store', name: t('المتجر', 'Store') },
    { href: '/students', name: t('ملفات الطلاب', 'Student files') },
    nav.value.blog_url && { href: nav.value.blog_url, name: t('المدونة', 'Blog'), tag: 'a', out: true },
].filter(Boolean).map((link) => ({ tag: Link, current: path.value === link.href || path.value.startsWith(`${link.href}/`), ...link })));

const menuOpen = ref(false);
const account = computed(() => {
    const signedIn = Boolean(page.props.auth?.user);
    const href = signedIn ? '/dashboard' : nav.value.login_url || '/login';
    return { href, tag: href.startsWith('http') ? 'a' : Link, name: signedIn ? word('nav.dashboard') : word('nav.login') };
});
</script>

<template>
    <header :class="['w-full site-head text-ink', bar]">
        <div class="home-wrap">
            <div class="h-16 md:h-20 flex items-center justify-between gap-3 border-b border-border">
                <BackButton v-if="back" :href="back.href" :label="back.label" class="md:hidden" />
                <Link href="/" :class="['min-h-11 inline-flex items-center text-[22px] md:text-[25px] font-bold text-primary-dark whitespace-nowrap', back ? 'max-md:me-auto' : '']">{{ t('معلم الحاسب', 'Computer Teacher') }}</Link>

                <nav :aria-label="t('التنقل الرئيسي', 'Main navigation')" class="hidden md:flex items-center gap-x-5 lg:gap-x-7 text-[15px] font-medium text-ink-secondary">
                    <component
                        :is="link.tag"
                        v-for="link in links"
                        :key="link.href"
                        :href="link.href"
                        :target="link.out ? '_blank' : undefined"
                        :rel="link.out ? 'noopener noreferrer' : undefined"
                        :aria-current="link.current ? 'page' : undefined"
                        :class="['min-h-11 inline-flex items-center whitespace-nowrap transition-colors', link.current ? 'text-accent' : 'hover:text-ink']"
                    >{{ link.name }}</component>
                </nav>

                <div class="flex items-center gap-2 md:gap-3 shrink-0">
                    <ThemeToggle class="md:order-last" />
                    <component :is="account.tag" :href="account.href" class="max-md:hidden h-11 px-5 inline-flex items-center justify-center rounded-full border border-border text-[15px] font-semibold text-ink hover:bg-surface-subtle transition-colors whitespace-nowrap">{{ account.name }}</component>
                    <button type="button" class="md:hidden w-10 h-10 shrink-0 inline-flex items-center justify-center rounded-full border border-border text-ink hover:bg-surface-subtle transition-colors cursor-pointer" :aria-expanded="menuOpen" :aria-label="t('القائمة', 'Menu')" @click="menuOpen = !menuOpen">
                        <component :is="menuOpen ? X : Menu" class="w-[18px] h-[18px]" :stroke-width="1.75" aria-hidden="true" />
                    </button>
                </div>
            </div>
        </div>
        <Unfold>
            <nav v-if="menuOpen" class="md:hidden border-b border-border max-h-[70dvh] overflow-y-auto" :aria-label="t('التنقل الرئيسي', 'Main navigation')">
                <div class="px-3 py-2 grid grid-cols-2 gap-x-2">
                    <component
                        :is="link.tag"
                        v-for="link in links"
                        :key="link.href"
                        :href="link.href"
                        :target="link.out ? '_blank' : undefined"
                        :rel="link.out ? 'noopener noreferrer' : undefined"
                        :class="['min-h-[46px] px-3 flex items-center rounded-full text-[15px] font-medium hover:bg-surface-subtle', link.current ? 'text-accent' : 'text-ink']"
                        @click="menuOpen = false"
                    >{{ link.name }}</component>
                    <component :is="account.tag" :href="account.href" class="col-span-2 my-2 home-btn border border-border-strong text-ink">{{ account.name }}</component>
                </div>
            </nav>
        </Unfold>
    </header>
</template>
