<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Minus, Plus } from 'lucide-vue-next';
import { useNames } from '../composables/useNames';
import PublicLayout from '../Layouts/PublicLayout.vue';
import ContactSection from '../Components/Landing/ContactSection.vue';
import HomeFinder from '../Components/Landing/HomeFinder.vue';
import HomeLicense from '../Components/Landing/HomeLicense.vue';
import HomePaths from '../Components/Landing/HomePaths.vue';
import HomePlans from '../Components/Landing/HomePlans.vue';
import HomeReviews from '../Components/Landing/HomeReviews.vue';
import HomeServices from '../Components/Landing/HomeServices.vue';
import HomeStore from '../Components/Landing/HomeStore.vue';
import HomeTop from '../Components/Landing/HomeTop.vue';
import SectionHead from '../Components/Landing/SectionHead.vue';
import Unfold from '../Components/UI/Unfold.vue';

const props = defineProps({
    landing: { type: Object, required: true },
    reviews: { type: Array, default: () => [] },
    license: { type: Object, default: null },
    subjects: { type: Array, default: () => [] },
    services: { type: Array, default: () => [] },
    products: { type: Array, default: () => [] },
    plans: { type: Array, default: () => [] },
});

const page = usePage();
const { t } = useNames();
const signedIn = computed(() => Boolean(page.props.auth?.user));
const field = (base) => t(props.landing[`${base}_ar`], props.landing[`${base}_en`] || props.landing[`${base}_ar`]) || '';

// The bar is clear while it and its fade lie over the picture, and white over the sections under it
const top = ref(null);
const overTop = ref(true);
let watcher = null;
onMounted(() => {
    watcher = new IntersectionObserver(([entry]) => { overTop.value = entry.isIntersecting; }, { rootMargin: '-150px 0px 0px 0px' });
    watcher.observe(top.value.$el);
});
onUnmounted(() => watcher?.disconnect());
// The first answer is open, as an example of what a press does
const openFaq = ref(0);
</script>

<template>
    <Head :title="t('معلم الحاسب', 'Computer Teacher')" />

    <PublicLayout :landing="landing" :over="overTop">
        <HomeTop ref="top" :license="Boolean(license)" :title="field('hero_title')" :text="field('hero_subtitle')" :primary="field('hero_cta_primary') || t('أنشئ حسابًا مجانيًا', 'Create a free account')" :secondary="field('hero_cta_secondary') || t('الاشتراكات', 'Subscriptions')" />
        <HomeFinder v-if="subjects.length" :subjects="subjects" />
        <div v-else id="finder" />
        <HomePaths :license="Boolean(license)" />
        <HomeServices v-if="services.length" :services="services" />
        <HomeLicense v-if="license" :license="license" />
        <HomeStore v-if="products.length" :products="products" />
        <HomePlans v-if="plans.length" :title="field('pricing_title')" :text="field('pricing_subtitle')" :plans="plans" />
        <HomeReviews v-if="reviews.length" :reviews="reviews" />

        <section v-if="landing.show_faq && landing.faqs?.length" id="faq" class="home-wrap scroll-mt-16 pt-10 sm:pt-[74px]">
            <SectionHead class="text-center" :label="t('قبل أن تبدأ', 'Before you start')" :title="field('faq_title')" :text="t('المجاني، والتعديل، وتغطية المواد في مكان واحد.', 'What is free, editing, and the subjects covered, in one place.')" />
            <!-- One answer open at a time -->
            <div class="mt-6 sm:mt-9 max-w-3xl mx-auto space-y-3">
                <div v-for="(faq, i) in landing.faqs" :key="faq.q_ar" class="rounded-card border border-border bg-surface overflow-hidden">
                    <h3>
                        <button
                            :id="`faq-q-${i}`"
                            type="button"
                            class="w-full min-h-[56px] px-4 sm:px-6 py-3.5 flex items-center justify-between gap-4 text-start text-base sm:text-[18px] font-bold text-primary-dark leading-relaxed transition-colors hover:bg-surface-subtle focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/30 cursor-pointer"
                            :aria-expanded="openFaq === i"
                            :aria-controls="`faq-a-${i}`"
                            @click="openFaq = openFaq === i ? -1 : i"
                        >
                            {{ t(faq.q_ar, faq.q_en || faq.q_ar) }}
                            <span class="w-9 h-9 shrink-0 rounded-full border border-border bg-surface inline-flex items-center justify-center text-ink-secondary" aria-hidden="true">
                                <component :is="openFaq === i ? Minus : Plus" class="w-[18px] h-[18px]" :stroke-width="2" />
                            </span>
                        </button>
                    </h3>
                    <Unfold>
                        <div v-show="openFaq === i" :id="`faq-a-${i}`" role="region" :aria-labelledby="`faq-q-${i}`" class="px-4 sm:px-6 py-4 border-t border-border-subtle text-[15px] sm:text-[16px] text-ink-secondary leading-[1.85]">{{ t(faq.a_ar, faq.a_en || faq.a_ar) }}</div>
                    </Unfold>
                </div>
            </div>
        </section>

        <ContactSection v-if="landing.show_contact ?? true" :landing="landing" />

        <div class="home-wrap pt-10 sm:pt-[74px] pb-9 sm:pb-[68px]">
            <section v-if="landing.show_cta && field('cta_title')" class="rounded-[20px] bg-panel px-5 py-6 sm:px-9 sm:py-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <h2 class="text-[27px] sm:text-[38px] font-bold text-white leading-snug">{{ field('cta_title') }}</h2>
                    <p v-if="field('cta_subtitle')" class="mt-1 text-[15px] sm:text-[17px] text-[#D3DCDC] leading-relaxed">{{ field('cta_subtitle') }}</p>
                </div>
                <Link :href="signedIn ? '/dashboard' : '/register'" class="home-btn shrink-0 bg-[#EEF2F3] hover:bg-white text-[#242E2E]">
                    {{ signedIn ? t('لوحة التحكم', 'Dashboard') : t('أنشئ حسابًا مجانيًا', 'Create a free account') }}
                    <ArrowLeft class="w-[18px] h-[18px] shrink-0 ltr:rotate-180" :stroke-width="2" aria-hidden="true" />
                </Link>
            </section>
        </div>
    </PublicLayout>
</template>
