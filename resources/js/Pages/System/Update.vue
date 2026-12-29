<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppButton from '../../Components/UI/AppButton.vue';

defineProps({
    pending: { type: Array, default: () => [] },
    canReset: { type: Boolean, default: false },
});

const { t } = useNames();
const form = useForm({});
const run = () => form.post('/system/update', { preserveScroll: true });
</script>

<template>
    <Head :title="t('تحديث الموقع', 'Site update')" />

    <AppLayout :title="t('تحديث الموقع', 'Site update')" :intro="t('افتح هذه الصفحة بعد نشر نسخة جديدة.', 'Open this page after a new version is published.')">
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

        <AppCard data-tour="reset" v-if="canReset" class="mt-4" :title="t('بدء الموقع من جديد', 'Start over')">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-ink-secondary flex-1 min-w-[220px]">{{ t('احذف كل بيانات الموقع ما عدا حسابات المديرين، وابدأ من موقع فارغ. تُغلق وحدها بعد أول دفع إلكتروني.', 'Delete everything except admin accounts and start from an empty site. Closes by itself after the first online payment.') }}</p>
                <Link href="/system/reset" class="inline-flex items-center justify-center min-h-[42px] px-4 text-sm font-medium rounded-[5px] border border-border bg-surface text-ink hover:bg-surface-subtle transition-colors">{{ t('اعرض ما سيُحذف', 'See what is deleted') }}</Link>
            </div>
        </AppCard>
    </AppLayout>
</template>
