<script setup>
import { computed } from 'vue';
import { Check, FolderOpen, Smartphone } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';

// The phone app. A store without an address yet says «soon» and is not a link.
const props = defineProps({ app: { type: Object, default: () => ({}) } });
const { t } = useNames();
const stores = computed(() => [
    { key: 'google', name: 'Google Play', href: props.app.app_google },
    { key: 'apple', name: 'App Store', href: props.app.app_apple },
]);
const points = computed(() => [
    [FolderOpen, t('ملفاتك معك', 'Your files with you'), t('افتح ملفات مادّتك من جوالك.', 'Open the files of your subject.')],
    [Smartphone, t('مصمم للجوال', 'Made for the phone'), t('واجهة سهلة وسريعة.', 'Simple and quick.')],
]);
</script>

<template>
    <section id="phone-app" class="home-wrap scroll-mt-16 pt-10 sm:pt-[74px]">
        <div class="home-dots relative overflow-hidden rounded-[20px] bg-panel text-white grid lg:grid-cols-[1.2fr_1fr] gap-8 px-5 sm:px-10 lg:px-14 pt-9 sm:pt-12 lg:py-14">
            <div class="flex flex-col justify-center items-center text-center min-w-0">
                <h2 class="text-[28px] sm:text-[40px] font-bold leading-snug text-balance">{{ app.app_title || t('مكتبتك في جيبك أينما كنت', 'Your library in your pocket') }}</h2>
                <p class="mt-3 text-[15px] sm:text-[18px] text-white/85 leading-[1.9] max-w-lg">{{ app.app_text || t('مع تطبيق معلم الحاسب تصل إلى ملفات دروسك من جوالك في أي وقت.', 'With the Computer Teacher app, your lesson files are on your phone at any time.') }}</p>
                <ul class="mt-6 w-full max-w-lg grid sm:grid-cols-2 gap-2.5 sm:gap-3">
                    <li v-for="[icon, name, text] in points" :key="name" class="rounded-ctl border border-white/15 bg-white/[0.07] p-4">
                        <component :is="icon" class="w-5 h-5 mx-auto text-[#E39A4E]" :stroke-width="1.75" aria-hidden="true" />
                        <p class="mt-2 text-[17px] font-bold">{{ name }}</p>
                        <p class="text-[15px] text-white/80 leading-relaxed">{{ text }}</p>
                    </li>
                </ul>
                <div class="mt-6 w-full max-w-lg flex flex-col sm:flex-row justify-center gap-2.5 sm:gap-3">
                    <component
                        :is="store.href ? 'a' : 'span'"
                        v-for="store in stores"
                        :key="store.key"
                        :href="store.href || undefined"
                        :target="store.href ? '_blank' : undefined"
                        :rel="store.href ? 'noopener noreferrer' : undefined"
                        :class="['min-h-[60px] sm:min-w-[190px] px-6 rounded-full inline-flex items-center justify-center gap-3 transition-colors', store.href ? 'bg-white text-[#1F2929] hover:bg-[#E9EEEE]' : 'border border-white/25 text-white']"
                    >
                        <svg v-if="store.key === 'google'" viewBox="0 0 24 24" class="w-6 h-6 shrink-0" aria-hidden="true"><path fill="#34A853" d="M4 2.6v18.8L13.4 12z" /><path fill="#4285F4" d="m4 2.6 9.4 9.4 3-3z" /><path fill="#EA4335" d="m4 21.4 12.4-6.4-3-3z" /><path fill="#FBBC04" d="M16.4 9 13.4 12l3 3 5-3z" /></svg>
                        <svg v-else viewBox="0 0 24 24" fill="currentColor" class="w-6 h-6 shrink-0" aria-hidden="true"><path d="M16.4 12.7c0-2.3 1.9-3.4 2-3.5-1.1-1.6-2.8-1.8-3.4-1.8-1.400-.1-2.800.9-3.500.9s-1.800-.8-3-.8c-1.500 0-3 .9-3.800 2.300-1.600 2.800-.4 7 1.200 9.300.8 1.100 1.700 2.400 2.900 2.300 1.200 0 1.600-.7 3-.7s1.800.7 3 .7 2-1.100 2.800-2.200c.9-1.300 1.200-2.500 1.300-2.600-.1 0-2.500-1-2.500-3.900zM14.200 5.900c.6-.8 1.100-1.900 1-2.900-.9 0-2.100.6-2.700 1.400-.6.700-1.100 1.800-1 2.800 1 .1 2.100-.5 2.700-1.300z" /></svg>
                        <span class="text-start leading-tight"><span class="block text-xs opacity-80">{{ store.href ? t('متوفر على', 'Get it on') : t('قريبًا على', 'Coming to') }}</span><span dir="ltr" class="block text-[17px] font-bold">{{ store.name }}</span></span>
                    </component>
                </div>
            </div>

            <div class="relative grid place-items-center max-lg:h-[300px] max-lg:items-start" aria-hidden="true">
                <div class="phone relative w-[230px] sm:w-[250px] aspect-[9/18.5] rounded-[40px] border-[9px] border-[#10161A] bg-white -rotate-6 grid place-items-center overflow-hidden">
                    <span class="absolute top-0 inset-x-0 mx-auto w-24 h-6 rounded-b-2xl bg-[#10161A]" />
                    <img src="/images/brand/logo-lg-light.webp" alt="" width="960" height="365" loading="lazy" class="w-[84%] h-auto max-lg:-mt-40" />
                </div>
                <span class="absolute max-lg:top-16 lg:bottom-24 start-1 sm:start-[14%] lg:start-0 xl:start-6 inline-flex items-center gap-2 h-11 px-4 rounded-full bg-white text-[#1F2929] text-sm font-bold rotate-3"><Check class="w-4 h-4 text-[#A65E18]" />{{ t('تحديثات مستمرة', 'Always updated') }}</span>
            </div>
        </div>
    </section>
</template>

<style scoped>
.phone {
    box-shadow: 0 30px 50px -20px rgb(0 0 0 / 0.55);
}
</style>
