<script setup>
import { onMounted, onUnmounted, ref } from 'vue';

defineProps({ src: { type: String, required: true } });

// The still picture shows at once. The film comes after it, and not on phones, slow plans or for who asks for less motion.
const ready = ref(false);
let later = null;
onMounted(() => {
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (window.innerWidth >= 768 && !navigator.connection?.saveData && !calm) later = setTimeout(() => { ready.value = true; }, 1200);
});
onUnmounted(() => clearTimeout(later));
</script>

<template>
    <div class="absolute inset-0 bg-[#1B2222]" aria-hidden="true">
        <img src="/images/hero-poster.webp" srcset="/images/hero-poster-768.webp 768w, /images/hero-poster.webp 1600w" sizes="100vw" width="1600" height="900" alt="" fetchpriority="high" class="absolute inset-0 w-full h-full object-cover" />
        <video v-if="ready" :src="src" autoplay muted loop playsinline class="absolute inset-0 w-full h-full object-cover" />
        <!-- Darker under the words, so they stay easy to read -->
        <div class="absolute inset-0 bg-[#1B2222]/75 lg:bg-transparent lg:bg-gradient-to-l from-[#1B2222]/80 via-[#1B2222]/55 to-[#1B2222]/30" />
        <div class="absolute inset-0 bg-gradient-to-b from-[#141919]/30 via-transparent to-[#141919]/80" />
    </div>
</template>
