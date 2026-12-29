<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppButton from '../UI/AppButton.vue';

// Adds the services of the ready list that the site does not have yet
defineProps({ count: { type: Number, required: true } });
const { t } = useNames();
const adding = ref(false);
const add = () => router.post('/edu/services', {}, { preserveScroll: true, onStart: () => { adding.value = true; }, onFinish: () => { adding.value = false; } });
</script>

<template>
    <div class="rounded-[5px] border border-border bg-surface p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-bold text-ink">{{ t('قائمة الخدمات الجاهزة', 'Ready list of services') }}</h2>
            <p class="mt-1 text-sm text-ink-secondary leading-relaxed">{{ t(`في قائمة معلم الحاسب خدمات غير مضافة، عددها ${count}. أضفها كلها بضغطة، واحذف ما لا تحتاجه.`, `${count} services of the list are not on the site. Add them all at once and delete what you do not need.`) }}</p>
        </div>
        <AppButton variant="secondary" class="min-h-[44px] shrink-0" :disabled="adding" @click="add">{{ adding ? t('جارٍ الإضافة…', 'Adding…') : t('إضافة القائمة', 'Add the list') }}</AppButton>
    </div>
</template>
