<script setup>
import { ref, watch } from 'vue';
import AppIcon from '../UI/AppIcon.vue';

// The cover of a course. Without an image it shows one in the site's colours, so all cards keep one shape.
const props = defineProps({
    src: { type: String, default: null },
    small: { type: Boolean, default: false },
});

const broken = ref(false);
watch(() => props.src, () => { broken.value = false; });
</script>

<template>
    <span class="block aspect-video overflow-hidden bg-primary-soft">
        <img v-if="src && !broken" :src="src" alt="" loading="lazy" class="w-full h-full object-cover" @error="broken = true" />
        <span v-else class="w-full h-full flex items-center justify-center">
            <span :class="['rounded-[5px] bg-surface border border-border text-accent inline-flex items-center justify-center', small ? 'w-9 h-9' : 'w-14 h-14']">
                <AppIcon name="course" :size="small ? 'w-4 h-4' : 'w-7 h-7'" />
            </span>
        </span>
    </span>
</template>
