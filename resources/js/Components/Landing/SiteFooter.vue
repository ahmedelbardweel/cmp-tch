<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import SocialLinks from './SocialLinks.vue';

const props = defineProps({ landing: { type: Object, default: () => ({}) } });
const page = usePage();
const { t } = useNames();
const has = (section) => (page.props.siteNav?.sections || []).includes(section);

const links = computed(() => [
    ['/#library', t('مكتبة الدروس', 'Lesson library')],
    has('license') && ['/licence', t('الرخصة المهنية', 'Licence')],
    ['/store', t('المتجر', 'Store')],
    ['/students', t('ملفات الطلاب', 'Student files')],
    has('pricing') && ['/plans', t('الباقات', 'Plans')],
    (has('about') || has('contact')) && ['/about', has('contact') ? t('تواصل معنا', 'Contact us') : t('من نحن', 'About us')],
].filter(Boolean));
</script>

<template>
    <footer class="bg-surface">
        <div class="home-wrap pt-7 pb-8 sm:pt-8">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-5 border-b border-border">
                <div>
                    <p class="text-[22px] font-bold text-primary-dark leading-snug">{{ t('معلم الحاسب', 'Computer Teacher') }}</p>
                    <p class="text-[15px] text-ink-secondary leading-relaxed">{{ t('لمعلّمي ومعلّمات الحاسب والمهارات الرقمية', 'For teachers of computing and digital skills') }}</p>
                </div>
                <nav :aria-label="t('روابط الموقع', 'Site links')" class="flex flex-col md:flex-row md:flex-wrap gap-x-5 text-[15px] font-medium text-ink">
                    <component :is="href.startsWith('/#') && page.url.split(/[?#]/)[0] === '/' ? 'a' : Link" v-for="[href, name] in links" :key="href" :href="href" class="min-h-11 inline-flex items-center hover:text-accent transition-colors">{{ name }}</component>
                </nav>
            </div>
            <div class="pt-5 flex flex-col-reverse sm:flex-row sm:items-center justify-between gap-4">
                <p class="text-sm text-ink-secondary">{{ t(landing.footer_text_ar, landing.footer_text_en || landing.footer_text_ar) }}</p>
                <SocialLinks :landing="landing" />
            </div>
        </div>
    </footer>
</template>
