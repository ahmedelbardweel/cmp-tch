<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppButton from '../../Components/UI/AppButton.vue';

defineProps({ pending: { type: Array, default: () => [] } });

const { t } = useNames();
const form = useForm({});
const run = () => form.post('/system/update', { preserveScroll: true });
</script>

<template>
    <Head :title="t('تحديث الموقع', 'Site update')" />

    <AppLayout :title="t('تحديث الموقع', 'Site update')">
        <AppCard>
            <div v-if="pending.length" class="space-y-4">
                <div class="space-y-1">
                    <h2 class="font-bold text-ink">{{ t('قاعدة البيانات تحتاج تحديثًا', 'The database needs an update') }}</h2>
                    <p class="text-sm text-ink-secondary">
                        {{ t('نُشرت نسخة جديدة من الموقع، وبعض صفحاتها لن تعمل قبل هذا التحديث. يضيف التحديث ما ينقص، ويستغرق ثواني.', 'A new version was published, and some of its pages will not work before this update. It adds what is missing and takes a few seconds.') }}
                    </p>
                </div>
                <ul class="rounded-[5px] border border-border bg-surface-subtle p-3 space-y-1 text-xs text-ink-secondary" dir="ltr">
                    <li v-for="name in pending" :key="name" class="break-all">{{ name }}</li>
                </ul>
                <AppButton :disabled="form.processing" @click="run">
                    {{ form.processing ? t('جارٍ التحديث… لا تغلق الصفحة', 'Updating… keep this page open') : t('تحديث الآن', 'Update now') }}
                </AppButton>
            </div>
            <p v-else class="text-sm text-ink text-center py-6">{{ t('الموقع محدّث، ولا يوجد ما تحتاج إلى فعله.', 'The site is up to date. Nothing to do.') }}</p>
        </AppCard>
    </AppLayout>
</template>
