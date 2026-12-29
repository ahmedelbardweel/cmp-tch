<script setup>
import { computed, ref, watch } from 'vue';

// A person's photo in a circle, or the first letter of their name when there is none
const props = defineProps({
    src: { type: String, default: null },
    name: { type: String, default: '' },
    size: { type: String, default: 'w-9 h-9 text-sm' },
});

const broken = ref(false);
watch(() => props.src, () => { broken.value = false; });
const letter = computed(() => [...props.name.trim()][0]?.toUpperCase() || '؟');
</script>

<template>
    <span :class="['inline-flex items-center justify-center shrink-0 rounded-full overflow-hidden bg-primary-soft text-primary-dark font-semibold select-none', size]">
        <img v-if="src && !broken" :src="src" alt="" class="w-full h-full object-cover" @error="broken = true" />
        <span v-else aria-hidden="true">{{ letter }}</span>
    </span>
</template>
