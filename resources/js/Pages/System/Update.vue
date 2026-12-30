<script setup>
import { CircleCheck } from 'lucide-vue-next';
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
const answers = [
    [t('ما هذه الصفحة؟', 'What is this page?'), t('عندما يضيف المبرمج ميزة جديدة، قد تحتاج إلى مكان جديد لحفظ بياناتها. زر التحديث يجهّز هذا المكان.', 'When the developer adds a feature, it may need a new place for its data. The update button prepares it.')],
    [t('متى أستخدمها؟', 'When do I use it?'), t('فقط عندما يظهر لك تنبيه في لوحة التحكم. تضغط الزر مرة واحدة وتنتظر ثواني.', 'Only when the dashboard shows a notice. Press the button once and wait a few seconds.')],
    [t('هل تحذف شيئًا؟', 'Does it delete anything?'), t('لا. زر التحديث يضيف ما ينقص فقط، وتبقى ملفاتك والمشتركون كما هم.', 'No. The update only adds what is missing. Your files and subscribers stay as they are.')],
];
const run = () => form.post('/system/update', { preserveScroll: true });
</script>

<template>
    <Head :title="t('تحديث الموقع', 'Site update')" />

    <AppLayout :title="t('تحديث الموقع', 'Site update')" :intro="t('زر واحد تضغطه بعد نشر ميزة جديدة، ولا تحتاجه في العمل اليومي.', 'One button to press after a new feature is published. Not needed day to day.')">
        <AppCard>
            <div v-if="pending.length" class="space-y-4">
                <div class="space-y-1">
                    <h2 class="font-bold text-ink">{{ t('قاعدة البيانات تحتاج تحديثًا', 'The database needs an update') }}</h2>
                    <p class="text-sm text-ink-secondary">
                        {{ t('نُشرت نسخة جديدة من الموقع، وبعض صفحاتها لن تعمل قبل هذا التحديث. يضيف التحديث ما ينقص، ويستغرق ثواني.', 'A new version was published, and some of its pages will not work before this update. It adds what is missing and takes a few seconds.') }}
                    </p>
                </div>
                <AppButton :disabled="form.processing" @click="run">
                    {{ form.processing ? t('جارٍ التحديث… لا تغلق الصفحة', 'Updating… keep this page open') : t('تحديث الآن', 'Update now') }}
                </AppButton>
                <details class="text-xs text-ink-secondary">
                    <summary class="min-h-[40px] inline-flex items-center cursor-pointer">{{ t('تفاصيل للمبرمج', 'Details for the developer') }}</summary>
                    <ul class="rounded-[5px] border border-border bg-surface-subtle p-3 space-y-1" dir="ltr">
                        <li v-for="name in pending" :key="name" class="break-all">{{ name }}</li>
                    </ul>
                </details>
            </div>
            <div v-else class="flex items-center gap-3">
                <span class="shrink-0 w-11 h-11 rounded-[5px] bg-primary-soft text-success inline-flex items-center justify-center"><CircleCheck class="w-6 h-6" :stroke-width="1.75" aria-hidden="true" /></span>
                <div>
                    <h2 class="font-bold text-ink">{{ t('الموقع محدّث', 'The site is up to date') }}</h2>
                    <p class="text-sm text-ink-secondary">{{ t('لا يوجد ما تحتاج إلى فعله.', 'There is nothing to do.') }}</p>
                </div>
            </div>
        </AppCard>

        <dl data-tour="about" class="mt-4 rounded-[5px] border border-border bg-surface divide-y divide-border-subtle">
            <div v-for="[question, answer] in answers" :key="question" class="p-4 sm:px-5 grid gap-1 sm:grid-cols-[10rem_minmax(0,1fr)] sm:gap-5">
                <dt class="text-sm font-bold text-ink">{{ question }}</dt>
                <dd class="text-sm text-ink-secondary leading-relaxed">{{ answer }}</dd>
            </div>
        </dl>

        <AppCard data-tour="reset" v-if="canReset" class="mt-4" :title="t('بدء الموقع من جديد', 'Start over')">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-ink-secondary flex-1 min-w-[220px]">{{ t('احذف كل بيانات الموقع ما عدا حسابات المديرين، وابدأ من موقع فارغ. تُغلق وحدها بعد أول دفع إلكتروني.', 'Delete everything except admin accounts and start from an empty site. Closes by itself after the first online payment.') }}</p>
                <Link href="/system/reset" class="inline-flex items-center justify-center min-h-[42px] px-4 text-sm font-medium rounded-[5px] border border-border bg-surface text-ink hover:bg-surface-subtle transition-colors">{{ t('اعرض ما سيُحذف', 'See what is deleted') }}</Link>
            </div>
        </AppCard>
    </AppLayout>
</template>
