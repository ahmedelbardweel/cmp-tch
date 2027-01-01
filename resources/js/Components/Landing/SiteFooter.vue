<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Mail } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import SocialLinks from './SocialLinks.vue';

const props = defineProps({ landing: { type: Object, default: () => ({}) } });
const page = usePage();
const { t } = useNames();
const has = (section) => (page.props.siteNav?.sections || []).includes(section);
const signedIn = computed(() => Boolean(page.props.auth?.user));
const home = computed(() => page.url.split(/[?#]/)[0] === '/');

const links = computed(() => [
    has('pricing') && ['/#pricing', t('الباقات والاشتراكات', 'Plans & Subscriptions')],
    has('license') && ['/licence', t('الرخصة المهنية', 'Licence')],
    has('about') && ['/#about', t('من نحن', 'About Us')],
    ['/students', t('قسم الطلاب', 'Students')],
    page.props.storeOpen && ['/store', t('المتجر', 'Store')],
    has('faq') && ['/#faq', t('الأسئلة الشائعة', 'FAQ')],
    has('contact') && ['/#contact', t('تواصل معنا', 'Contact Us')],
    ...(signedIn.value
        ? [['/dashboard', t('لوحة التحكم', 'Dashboard')]]
        : [['/login', t('تسجيل الدخول', 'Log in')], ['/register', t('إنشاء حساب', 'Register')]]),
].filter(Boolean));
</script>

<template>
    <footer class="bg-[#1F2929] dark:bg-[#0F1313] text-white border-t border-white/10">
        <div class="home-wrap pt-12 pb-10 sm:pb-8 space-y-10">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-8">
                <div class="md:col-span-4 space-y-4">
                    <Link href="/" class="inline-flex items-center gap-1.5 select-none">
                        <img src="/images/logo.png" alt="" width="40" height="40" loading="lazy" class="h-10 w-10 object-contain shrink-0" />
                        <span>
                            <span class="block font-bold text-[#E39A4E] text-base leading-tight">{{ t('معلم الحاسب', 'Computer Teacher') }}</span>
                            <span class="block text-xs text-white/80 mt-0.5">{{ t('منصة تعليمية تقنية', 'Tech Education Platform') }}</span>
                        </span>
                    </Link>
                    <p class="text-sm text-white/85 leading-relaxed max-w-sm">{{ t(landing.hero_subtitle_ar, landing.hero_subtitle_en || landing.hero_subtitle_ar) }}</p>
                </div>

                <nav class="md:col-span-4 space-y-2.5" aria-labelledby="footer-links">
                    <h2 id="footer-links" class="text-sm font-semibold text-white">{{ t('روابط سريعة', 'Quick Links') }}</h2>
                    <ul class="grid grid-cols-2 gap-x-4 gap-y-0.5 text-sm text-white/90">
                        <li v-for="[href, name] in links" :key="href">
                            <component :is="home && href.startsWith('/#') ? 'a' : Link" :href="href" class="min-h-[44px] sm:min-h-[36px] inline-flex items-center hover:text-[#E39A4E] transition-colors">{{ name }}</component>
                        </li>
                    </ul>
                </nav>

                <div class="md:col-span-4 space-y-3">
                    <h2 class="text-sm font-semibold text-white">{{ t('التواصل والدعم', 'Contact & Support') }}</h2>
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
