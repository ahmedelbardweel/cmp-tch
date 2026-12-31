<script setup>
import SectionHead from './SectionHead.vue';

// A section of the home page: on the page itself, or on a gray band from edge to edge
defineProps({
    band: { type: Boolean, default: false },
    // On a page of its own it needs no distance from a section above
    first: { type: Boolean, default: false },
    label: { type: String, default: '' },
    title: { type: String, default: '' },
    text: { type: String, default: '' },
});
</script>

<template>
    <section :class="['scroll-mt-16', band ? 'bg-band' : '', band && !first ? 'mt-10 sm:mt-[78px]' : '']">
        <div :class="['home-wrap', band ? 'py-7 sm:py-[54px]' : first ? 'pt-10 sm:pt-[60px]' : 'pt-10 sm:pt-[74px]']">
            <SectionHead class="max-w-3xl" :label="label" :title="title" :text="text" />
            <div class="mt-5 sm:mt-7"><slot /></div>
        </div>
    </section>
</template>
