<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { Minus, Plus } from 'lucide-vue-next';
import { useNames } from '../composables/useNames';
import PublicLayout from '../Layouts/PublicLayout.vue';
import ContactSection from '../Components/Landing/ContactSection.vue';
import HomeApp from '../Components/Landing/HomeApp.vue';
import HomeFeatures from '../Components/Landing/HomeFeatures.vue';
import HomeFinder from '../Components/Landing/HomeFinder.vue';
import HomeLicencePanel from '../Components/Landing/HomeLicencePanel.vue';
import HomePaths from '../Components/Landing/HomePaths.vue';
import HomePlans from '../Components/Landing/HomePlans.vue';
import HomeReviews from '../Components/Landing/HomeReviews.vue';
import HomeTop from '../Components/Landing/HomeTop.vue';
import HomeVideo from '../Components/Landing/HomeVideo.vue';
import NextSection from '../Components/Landing/NextSection.vue';
import SectionHead from '../Components/Landing/SectionHead.vue';
import Unfold from '../Components/UI/Unfold.vue';
import { videosForDevice } from '../utils/homeVideo';

const props = defineProps({
    landing: { type: Object, required: true },
    reviews: { type: Array, default: () => [] },
    license: { type: Object, default: null },
    subjects: { type: Array, default: () => [] },
    services: { type: Array, default: () => [] },
    plans: { type: Array, default: () => [] },
});

const { t } = useNames();
// The videos and the phone app, chosen in the settings of the page
const extra = computed(() => props.landing.home_extra || {});
const videos = computed(() => ((extra.value.show_video ?? true) ? videosForDevice(extra.value.videos) : []));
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
        <HomeTop ref="top" :license="Boolean(license)" :title="field('hero_title')" :text="field('hero_subtitle')" :primary="field('hero_cta_primary') || t('تسجيل الدخول', 'Sign in')" :secondary="field('hero_cta_secondary') || t('الاشتراكات', 'Subscriptions')" />
        <div class="home-zoom">
            <!-- Each part has a background other than the one before it (.home-part), and an arrow to the one after it -->
            <div class="home-part">
                <HomePaths :license="Boolean(license)" />
                <NextSection />
            </div>
            <div v-if="videos.length" class="home-part">
                <HomeVideo :videos="videos" />
                <NextSection />
            </div>
            <div class="home-part">
                <HomeFeatures :services="services" />
                <NextSection />
            </div>
            <div v-if="subjects.length" class="home-part">
                <HomeFinder :subjects="subjects" />
                <NextSection />
            </div>
            <div v-if="extra.show_app ?? true" class="home-part">
                <HomeApp :app="extra" />
                <NextSection />
            </div>
            <div v-if="license" class="home-part">
                <HomeLicencePanel :license="license" />
                <NextSection />
            </div>
            <div v-if="plans.length" class="home-part">
                <HomePlans :title="field('pricing_title')" :text="field('pricing_subtitle')" :plans="plans" />
                <NextSection />
            </div>
            <div v-if="landing.show_reviews ?? true" class="home-part">
                <HomeReviews :reviews="reviews" />
                <NextSection />
            </div>

            <div v-if="landing.show_faq && landing.faqs?.length" class="home-part">
                <section id="faq" class="home-wrap scroll-mt-16 pt-10 sm:pt-[74px]">
                    <SectionHead :title="field('faq_title')" :text="t('المجاني، والتعديل، وتغطية المواد في مكان واحد.', 'What is free, editing, and the subjects covered, in one place.')" />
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
                <NextSection v-if="landing.show_contact ?? true" />
            </div>
            <div v-if="landing.show_contact ?? true" class="home-part">
                <ContactSection :landing="landing" />
            </div>
        </div>
    </PublicLayout>
</template>
