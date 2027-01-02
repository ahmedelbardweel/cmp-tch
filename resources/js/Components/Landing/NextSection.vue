<script setup>
import { ref } from 'vue';
import { ChevronDown } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';

// The round arrow at the foot of a section: dark in the light look, white in the dark one. A press goes to the next section.
defineProps({
    // Where it stands: on the page, on the gray band of its section, or over the picture at the top
    on: { type: String, default: 'page' }, // page, band, top
});
const { t } = useNames();
const root = ref(null);
const WHERE = {
    page: 'relative pt-6 sm:pt-8',
    band: 'relative bg-band -mt-3 sm:-mt-6 pb-5 sm:pb-6',
    top: 'absolute bottom-5 inset-x-0 pointer-events-none',
};
const go = () => {
    // The first named section that comes after this arrow in the page
    const next = [...document.querySelectorAll('main section[id]')].find((section) => root.value.compareDocumentPosition(section) & Node.DOCUMENT_POSITION_FOLLOWING);
    next?.scrollIntoView({ block: 'start', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
};
</script>

<template>
    <div ref="root" :class="['flex justify-center', WHERE[on]]">
        <button type="button" class="pointer-events-auto w-11 h-11 inline-flex items-center justify-center rounded-full cursor-pointer transition-colors bg-[#1F2929] text-white hover:bg-[#344745] dark:bg-white dark:text-[#1F2929] dark:hover:bg-[#DDE5E5]" :aria-label="t('القسم التالي', 'Next section')" @click="go">
            <ChevronDown class="w-5 h-5" :stroke-width="2" aria-hidden="true" />
        </button>
    </div>
</template>
