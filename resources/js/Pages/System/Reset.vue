<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppInput from '../../Components/UI/AppInput.vue';

const props = defineProps({
    done: { type: Boolean, default: false },
    counts: { type: Object, default: () => ({}) },
    word: { type: String, required: true },
});

const { t } = useNames();
const form = useForm({ word: '', with_sales: false });
const run = () => form.post('/system/reset', { preserveScroll: true, onSuccess: () => form.reset() });

const rows = computed(() => [
    ['files', t('ملفات الدروس وتنزيلاتها ومفضلتها', 'Lesson files, downloads and favourites')],
    ['subjects', t('المواد والوحدات والدروس والتوزيع الأسبوعي واختيارات المعلمين لموادهم', 'Subjects, units, lessons, weekly plans and teachers’ chosen subjects')],
    ['courses', t('دورات التطوير المهني وتقدم المعلمين فيها', 'Courses and teachers’ progress')],
    ['news', t('الأخبار', 'News')],
    ['messages', t('رسائل التواصل وآراء المعلمين والإشعارات', 'Contact messages, reviews and notifications')],
    ['store', t('منتجات المتجر وأقسامه', 'Store products and categories')],
    ['log', t('سجل النشاط', 'Activity log')],
].map(([key, label]) => ({ key, label, count: props.counts[key] ?? 0 })));
</script>

<template>
    <Head :title="t('بدء الموقع من جديد', 'Start over')" />

    <AppLayout :title="t('بدء الموقع من جديد', 'Start over')">
        <AppCard v-if="done">
            <div class="text-center py-6 space-y-3">
                <p class="text-sm text-ink">{{ t('اكتمل الحذف، والموقع الآن ببيانات معلم الحاسب. لا تعمل هذه الصفحة مرة ثانية.', 'Done. The site has the computer teacher content. This page does not run twice.') }}</p>
                <Link href="/content" class="inline-block text-sm font-medium text-accent hover:underline">{{ t('افتح ملفات الدروس', 'Open lesson files') }}</Link>
            </div>
        </AppCard>

        <form v-else class="space-y-4" @submit.prevent="run">
            <AppCard :title="t('ما سيُحذف نهائيًا', 'What will be deleted for good')">
                <ul class="divide-y divide-border-subtle text-sm">
                    <li v-for="row in rows" :key="row.key" class="flex items-center justify-between gap-4 py-2.5">
                        <span class="text-ink">{{ row.label }}</span>
                        <span class="shrink-0 tabular-nums text-ink-secondary">{{ row.count }}</span>
                    </li>
                </ul>
                <label class="mt-3 flex items-start gap-3 rounded-[5px] border border-border p-3 text-sm cursor-pointer">
                    <input v-model="form.with_sales" type="checkbox" class="mt-1 h-4 w-4 accent-[var(--color-accent)]">
                    <span class="flex-1">
                        <span class="block text-ink">{{ t('احذف أيضًا الاشتراكات والفواتير والمدفوعات وطلبات المتجر والكوبونات', 'Also delete subscriptions, invoices, payments, store orders and coupons') }}</span>
                        <span class="block text-ink-secondary">{{ t('اتركها دون تحديد إذا دفع لك أحد؛ فالحذف يوقف اشتراكه ويمحو فاتورته.', 'Leave this off if anyone has paid you: it ends their subscription and erases the invoice.') }}</span>
                    </span>
                    <span class="shrink-0 tabular-nums text-ink-secondary">{{ counts.sales ?? 0 }}</span>
                </label>
            </AppCard>

            <AppCard :title="t('ما سيبقى', 'What stays')">
                <p class="text-sm text-ink-secondary leading-relaxed">
                    {{ t('الحسابات وكلمات المرور والأجهزة والصلاحيات، والباقات، ومفاتيح الدفع، وإعدادات الصفحة الرئيسية. بعد الحذف تُضاف مواد الحاسب ودروسها وملفات جاهزة ودورات وأخبار.', 'Accounts, passwords, devices, permissions, plans, payment keys and home page settings. Computing subjects, lessons, ready files, courses and news are then added.') }}
                </p>
            </AppCard>

            <AppCard :title="t('قبل أن تحذف', 'Before you delete')">
                <div class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="text-sm text-ink-secondary flex-1 min-w-[220px]">{{ t('نزّل نسخة من البيانات واحفظها في مكان آمن؛ ففيها بيانات عملائك. لا تشمل النسخة الملفات المرفوعة نفسها.', 'Download a copy and keep it somewhere safe: it has your customers’ data. It does not include the uploaded files themselves.') }}</p>
                        <a href="/system/reset/backup" class="inline-flex items-center justify-center min-h-[42px] px-4 text-sm font-medium rounded-[5px] border border-border bg-surface text-ink hover:bg-surface-subtle transition-colors">{{ t('تنزيل نسخة', 'Download a copy') }}</a>
                    </div>
                    <AppInput id="reset-word" v-model="form.word" :label="t(`للتأكيد اكتب: ${word}`, `To confirm, type: ${word}`)" :error="form.errors.word" autocomplete="off" />
                    <AppButton type="submit" variant="danger" :disabled="form.processing || form.word.trim() !== word">
                        {{ form.processing ? t('جارٍ الحذف… لا تغلق الصفحة', 'Working… keep this page open') : t('احذف نهائيًا وابدأ من جديد', 'Delete for good and start over') }}
                    </AppButton>
                </div>
            </AppCard>
        </form>
    </AppLayout>
</template>
