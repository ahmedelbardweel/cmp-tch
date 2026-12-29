<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppButton from '../UI/AppButton.vue';

// Offered on an empty site only: adds a few items that explain how it works
const { t } = useNames();
const filling = ref(false);
const fill = () => router.post('/setup/example', {}, { onStart: () => { filling.value = true; }, onFinish: () => { filling.value = false; } });
</script>

<template>
    <div class="text-center pb-4 space-y-2">
        <AppButton variant="secondary" class="min-h-[44px]" :disabled="filling" @click="fill">{{ filling ? t('جارٍ الإضافة…', 'Adding…') : t('املأ الموقع بمثال', 'Fill with an example') }}</AppButton>
        <p class="text-xs text-ink-secondary">{{ t('مثال صغير يشرح لك العملية من العام إلى النشر.', 'A small example of the way from the year to publishing.') }}</p>
    </div>
</template>
