<script setup>
import { computed, defineAsyncComponent, onBeforeUnmount, onMounted, ref } from 'vue';
import { ExternalLink, Play } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import HomeSection from './HomeSection.vue';

// Every video stands in the same wide box, on a phone and on a computer.
// The explanations the owner chose, from YouTube or uploaded: the list, and the one that plays. Players are loaded on a press only.
const BrandedVideoPlayer = defineAsyncComponent(() => import('../UI/BrandedVideoPlayer.vue'));
// Already chosen for the device of the visitor, see videosForDevice
const props = defineProps({ videos: { type: Array, default: () => [] } });
const { t } = useNames();
const list = computed(() => props.videos);
const at = ref(0);
const playing = ref(false);
const now = computed(() => list.value[at.value] || list.value[0]);
const name = computed(() => now.value.title || t('تعريف بالموقع', 'About the site'));
const open = (n) => {
    at.value = n;
    playing.value = true;
};

// The first picture of an uploaded video comes from the video itself, so it waits until the section is close
const box = ref(null);
const near = ref(false);
let watcher = null;
onMounted(() => {
    if (!box.value) return;
    watcher = new IntersectionObserver(([entry]) => {
        if (!entry.isIntersecting) return;
        near.value = true;
        watcher.disconnect();
    }, { rootMargin: '300px' });
    watcher.observe(box.value);
});
onBeforeUnmount(() => watcher?.disconnect());
</script>

<template>
    <HomeSection v-if="list.length" id="video" :title="t('شاهد الموقع بالفيديو', 'See the site on video')" :text="t('شروحات قصيرة تعرّفك على الموقع وطريقة استخدامه.', 'Short explanations of the site and how to use it.')">
        <div :class="list.length > 1 ? 'grid lg:grid-cols-[1fr_1.7fr] gap-3 sm:gap-4 items-stretch' : 'max-w-4xl mx-auto'">
            <ul v-if="list.length > 1" class="max-lg:order-2 flex flex-col gap-2.5 lg:max-h-[440px] lg:overflow-y-auto lg:pe-1">
                <li v-for="(video, n) in list" :key="n">
                    <button type="button" :aria-pressed="n === at" :class="['w-full min-h-[58px] rounded-ctl border bg-surface px-4 py-3 flex items-center gap-3 text-start text-base font-semibold text-primary-dark cursor-pointer transition-colors', n === at ? 'border-logo' : 'border-border hover:bg-surface-subtle']" @click="open(n)">
                        <span :class="['w-9 h-9 shrink-0 rounded-full inline-flex items-center justify-center', n === at ? 'bg-logo text-on-accent' : 'bg-band text-accent']"><Play class="w-4 h-4 fill-current" aria-hidden="true" /></span>
                        <span class="min-w-0 flex-1 leading-relaxed">{{ video.title || t(`فيديو ${n + 1}`, `Video ${n + 1}`) }}</span>
                    </button>
                </li>
            </ul>
            <div class="min-w-0">
                <div ref="box" class="relative aspect-video rounded-[20px] overflow-hidden bg-panel">
                    <div v-if="playing && now.file" class="absolute inset-0 bg-[#141919]"><BrandedVideoPlayer :key="now.file" :src="now.file" :title="name" fill autoplay /></div>
                    <iframe v-else-if="playing" :key="now.id" :src="`https://www.youtube-nocookie.com/embed/${now.id}?autoplay=1&rel=0`" :title="name" class="absolute inset-0 w-full h-full" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen />
                    <button v-else type="button" class="group absolute inset-0 w-full h-full cursor-pointer" :aria-label="t(`تشغيل: ${name}`, `Play: ${name}`)" @click="playing = true">
                        <video v-if="now.file" :key="now.file" :src="near ? `${now.file}#t=0.5` : undefined" preload="metadata" muted playsinline tabindex="-1" aria-hidden="true" class="w-full h-full object-cover pointer-events-none" />
                        <img v-else :src="`https://i.ytimg.com/vi/${now.id}/hqdefault.jpg`" alt="" loading="lazy" class="w-full h-full object-cover" />
                        <span class="absolute inset-0 bg-[#141919]/25 group-hover:bg-[#141919]/10 transition-colors" />
                        <span class="absolute inset-0 m-auto w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-logo text-on-accent inline-flex items-center justify-center transition-transform group-hover:scale-105"><Play class="w-7 h-7 sm:w-9 sm:h-9 fill-current" aria-hidden="true" /></span>
                    </button>
                </div>
                <div v-if="now.title || now.id" class="mt-3 flex items-center justify-between gap-3">
                    <p class="min-w-0 text-base sm:text-[18px] font-bold text-primary-dark leading-relaxed">{{ now.title }}</p>
                    <a v-if="now.id" :href="`https://www.youtube.com/watch?v=${now.id}`" target="_blank" rel="noopener noreferrer" class="shrink-0 min-h-[44px] inline-flex items-center gap-2 text-[15px] font-semibold text-accent hover:underline">{{ t('على يوتيوب', 'On YouTube') }}<ExternalLink class="w-4 h-4" :stroke-width="1.75" aria-hidden="true" /></a>
                </div>
            </div>
        </div>
    </HomeSection>
</template>
