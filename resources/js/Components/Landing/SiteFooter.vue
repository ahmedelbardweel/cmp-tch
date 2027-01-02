<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Mail } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import BrandLogo from '../UI/BrandLogo.vue';
import SocialLinks from './SocialLinks.vue';

const props = defineProps({ landing: { type: Object, default: () => ({}) } });
const page = usePage();
const { t } = useNames();
const has = (section) => (page.props.siteNav?.sections || []).includes(section);
const signedIn = computed(() => Boolean(page.props.auth?.user));
const home = computed(() => page.url.split(/[?#]/)[0] === '/');

const groups = computed(() => [
    ['site', t('الموقع', 'The site'), [
        ['/', t('الرئيسية', 'Home')],
        ['/#services', t('خدمات الموقع', 'Services')],
        has('license') && ['/licence', t('الرخصة المهنية', 'Licence')],
        has('pricing') && ['/#pricing', t('الأسعار', 'Prices')],
        has('about') && ['/about', t('من نحن', 'About Us')],
        page.props.storeOpen && ['/store', t('المتجر', 'Store')],
    ].filter(Boolean)],
    ['help', t('ادعم واسأل', 'Help'), [
        has('faq') && ['/#faq', t('الأسئلة الشائعة', 'FAQ')],
        ['/#reviews', t('آراء المعلمين', 'Opinions')],
        has('contact') && ['/#contact', t('تواصل معنا', 'Contact Us')],
        ['/students', t('قسم الطلاب', 'Students')],
        signedIn.value ? ['/dashboard', t('لوحة التحكم', 'Dashboard')] : ['/login', t('تسجيل الدخول', 'Log in')],
        props.landing.blog_url && [props.landing.blog_url, t('المدونة', 'Blog')],
    ].filter(Boolean)],
]);
</script>

<template>
    <footer class="bg-[#1F2929] dark:bg-[#0F1313] text-white border-t border-white/10">
        <div class="home-wrap pt-10 pb-24 sm:pt-8 sm:pb-5 space-y-10 sm:space-y-6">
            <div class="grid grid-cols-2 md:grid-cols-12 gap-8">
                <div class="col-span-2 md:col-span-4 space-y-4">
                    <!-- The footer is dark in both modes -->
                    <Link href="/" class="dark inline-flex"><BrandLogo size="lg" /></Link>
                    <p class="text-sm text-white/85 leading-relaxed max-w-sm">{{ t(landing.hero_subtitle_ar, landing.hero_subtitle_en || landing.hero_subtitle_ar) }}</p>
                </div>

                <nav v-for="[key, title, links] in groups" :key="key" class="col-span-1 md:col-span-2 space-y-2.5" :aria-labelledby="`footer-${key}`">
                    <h2 :id="`footer-${key}`" class="text-base font-bold text-white after:block after:mt-1.5 after:w-7 after:h-0.5 after:rounded-full after:bg-[#D98A3A]">{{ title }}</h2>
                    <ul class="text-sm text-white/90">
                        <li v-for="[href, name] in links" :key="href">
                            <component :is="href.startsWith('http') || (home && href.startsWith('/#')) ? 'a' : Link" :href="href" :target="href.startsWith('http') ? '_blank' : undefined" :rel="href.startsWith('http') ? 'noopener noreferrer' : undefined" class="min-h-[44px] sm:min-h-[36px] inline-flex items-center hover:text-[#E39A4E] transition-colors">{{ name }}</component>
                        </li>
                    </ul>
                </nav>

                <div class="col-span-2 md:col-span-4 space-y-3">
                    <h2 class="text-base font-bold text-white after:block after:mt-1.5 after:w-7 after:h-0.5 after:rounded-full after:bg-[#D98A3A]">{{ t('التواصل والدعم', 'Contact & Support') }}</h2>
                    <p class="text-sm text-white/80 leading-relaxed">{{ t('للاستفسارات أو الدعم الفني أو تفعيل الاشتراكات، يسعدنا تواصلك معنا عبر البريد الإلكتروني.', 'For inquiries, technical support, or subscription assistance, reach out via email.') }}</p>
                    <a v-if="landing.contact_email" :href="`mailto:${landing.contact_email}`" class="min-h-[44px] max-w-full inline-flex items-center gap-2 px-4 py-2.5 rounded-full border border-white/20 bg-white/5 text-white hover:bg-white/10 transition-colors">
                        <Mail class="w-4 h-4 text-[#E39A4E] shrink-0" :stroke-width="1.8" aria-hidden="true" />
                        <span dir="ltr" class="text-sm truncate">{{ landing.contact_email }}</span>
                    </a>
                    <SocialLinks :landing="landing" />
                </div>
            </div>

            <p class="pt-6 border-t border-white/10 text-center sm:text-start text-xs text-white/65">© {{ new Date().getFullYear() }} {{ t(landing.footer_text_ar, landing.footer_text_en || landing.footer_text_ar) }}</p>
        </div>
    </footer>
</template>
