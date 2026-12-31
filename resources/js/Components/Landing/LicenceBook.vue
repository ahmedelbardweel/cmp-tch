<script setup>
import { computed } from 'vue';
import { Check } from 'lucide-vue-next';

const props = defineProps({
    license: { type: Object, required: true },
    // For the top of the page, where everything is glass
    glass: { type: Boolean, default: false },
});

// «8 معايير», «24 درسًا»: only what the course really holds
const facts = computed(() => [
    props.license.standards && `${props.license.standards} ${props.license.standards > 10 ? 'معيارًا' : 'معايير'}`,
    props.license.lessons && `${props.license.lessons} ${props.license.lessons > 10 ? 'درسًا' : 'دروس'}`,
].filter(Boolean));
</script>

<template>
    <div :class="['relative w-52 sm:w-72 mx-auto', glass ? 'short' : '']">
        <div :class="['book relative aspect-[3/4] overflow-hidden -rotate-3', glass ? 'rounded-[28px]' : 'rounded-ctl']">
            <img v-if="license.cover_url" :src="license.cover_url" alt="" loading="lazy" class="absolute inset-0 w-full h-full object-cover" />
            <div v-else class="absolute inset-0 p-6 flex flex-col items-center justify-between text-center">
                <span class="w-14 h-14 rounded-mini bg-white inline-flex items-center justify-center"><img src="/images/logo.png" alt="" width="40" height="40" loading="lazy" class="w-10 h-10 object-contain" /></span>
                <span class="text-3xl sm:text-[42px] font-bold text-white leading-tight">الرخصة<br />المهنية</span>
                <span class="rounded-ctl bg-logo text-on-accent text-sm sm:text-base font-bold px-4 py-1.5">تخصص الحاسب</span>
            </div>
        </div>
        <span v-for="(fact, n) in facts" :key="fact" :class="['absolute inline-flex items-center gap-1.5 h-9 px-3.5 rounded-full text-white text-sm font-semibold', glass ? 'glass' : 'border border-white/20 bg-[#2C3737]', n ? 'bottom-8 -end-6 sm:-end-14' : 'top-4 -start-6 sm:-start-12']">
            <Check class="w-4 h-4 text-[#E39A4E]" aria-hidden="true" /> {{ fact }}
        </span>
    </div>
</template>

<style scoped>
.book {
    background: #3F4F4F;
}

@media (max-width: 639px) and (max-height: 740px) {
    .short {
        width: 11rem;
    }
}
</style>
