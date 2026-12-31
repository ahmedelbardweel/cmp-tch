<script setup>
import { Search, X } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';

// The search of one list. It searches on Enter or the button, and the cross clears it.
const words = defineModel({ type: String, default: '' });
defineProps({ label: { type: String, required: true }, placeholder: { type: String, default: '' } });
const emit = defineEmits(['search']);
const { t } = useNames();
const clear = () => { words.value = ''; emit('search'); };
</script>

<template>
    <form role="search" class="flex gap-2 min-w-0" @submit.prevent="$emit('search')">
        <div class="relative flex-1 min-w-0">
            <Search class="absolute start-4 top-1/2 -translate-y-1/2 w-4 h-4 text-ink-muted pointer-events-none" :stroke-width="1.75" aria-hidden="true" />
            <input
                v-model="words"
                type="text"
                inputmode="search"
                enterkeyhint="search"
                :aria-label="label"
                :placeholder="placeholder"
                class="field w-full ps-10 pe-11"
            />
            <button v-if="words" type="button" :aria-label="t('مسح البحث', 'Clear search')" class="absolute end-0.5 top-1/2 -translate-y-1/2 w-10 h-10 inline-flex items-center justify-center text-ink-muted hover:text-ink cursor-pointer" @click="clear"><X class="w-4 h-4" :stroke-width="1.75" aria-hidden="true" /></button>
        </div>
        <button type="submit" class="shrink-0 min-h-[44px] px-4 sm:px-5 rounded-full bg-primary text-white text-sm font-medium hover:bg-primary-dark transition-colors cursor-pointer">{{ t('بحث', 'Search') }}</button>
    </form>
</template>
