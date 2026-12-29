<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppButton from '../UI/AppButton.vue';

// Offered on an empty site only: adds every grade and subject with content, plans, courses and the store
const { t } = useNames();
const filling = ref(false);
const fill = () => router.post('/setup/fill', {}, { onStart: () => { filling.value = true; }, onFinish: () => { filling.value = false; } });
</script>

<template>
    <div class="text-center pb-4 space-y-2">
        <AppButton variant="secondary" class="min-h-[44px]" :disabled="filling" @click="fill">{{ filling ? t('جارٍ الملء… لا تغلق الصفحة', 'Filling… keep this page open') : t('املأ الموقع كاملًا', 'Fill the whole site') }}</AppButton>
        <p class="text-xs text-ink-secondary">{{ t('كل المراحل والصفوف والمواد والخدمات، مع محتوى وباقات ومتجر ودورات. تعدّلها أو تحذفها متى شئت.', 'Every stage, grade, subject and service, with content, plans, a store and courses. Edit or delete them any time.') }}</p>
    </div>
</template>
