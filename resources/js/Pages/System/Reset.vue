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
    admins: { type: Array, default: () => [] },
    counts: { type: Object, default: () => ({}) },
    word: { type: String, required: true },
});

const { t } = useNames();
const form = useForm({ word: '', fill: true });
const run = () => form.post('/system/reset', { preserveScroll: true, onSuccess: () => form.reset('word') });
const choices = computed(() => [
    { fill: true, label: t('املأ الموقع كاملًا', 'Fill the whole site'), text: t('كل المراحل والصفوف والمواد والخدمات، مع محتوى وباقات ومتجر ودورات.', 'Every stage, grade, subject and service, with content, plans, a store and courses.') },
    { fill: false, label: t('اتركه فارغًا', 'Leave it empty'), text: t('تضيف كل شيء بنفسك من البداية.', 'You add everything yourself.') },
]);

const rows = computed(() => [
    ['accounts', t('حسابات المعلمين والموظفين وأجهزتهم', 'Teacher and staff accounts with their devices')],
    ['sales', t('الباقات والاشتراكات والفواتير والمدفوعات والكوبونات وطلبات المتجر', 'Plans, subscriptions, invoices, payments, coupons and store orders')],
    ['files', t('ملفات المواد وتنزيلاتها', 'Subject files and downloads')],
    ['subjects', t('المواد والصفوف والخدمات والتوزيع الأسبوعي', 'Subjects, grades, services and weekly plans')],
    ['courses', t('الدورات وتقدم المعلمين فيها', 'Courses and teachers’ progress')],
    ['store', t('منتجات المتجر وأقسامه', 'Store products and categories')],
    ['news', t('الأخبار', 'News')],
    ['messages', t('رسائل التواصل وآراء المعلمين والإشعارات', 'Contact messages, reviews and notifications')],
    ['landing', t('نصوص الصفحة الرئيسية وبيانات التواصل', 'Home page texts and contact details')],
    ['log', t('سجل النشاط', 'Activity log')],
].map(([key, label]) => ({ key, label, count: props.counts[key] ?? 0 }))
    // The site has no news any more; old ones are still counted when there are some
    .filter((row) => row.key !== 'news' || row.count));
</script>

<template>
    <Head :title="t('بدء الموقع من جديد', 'Start over')" />

    <AppLayout :title="t('بدء الموقع من جديد', 'Start over')" :back="{ href: '/system/update', label: t('تحديث الموقع', 'Site update') }">
        <AppCard v-if="done">
            <div class="text-center py-6 space-y-3">
                <p class="text-sm text-ink">{{ t('في الموقع مدفوعات حقيقية، فأُغلقت هذه الصفحة لحمايتها.', 'The site has real payments, so this page is closed to protect them.') }}</p>
                <Link href="/dashboard" class="inline-block text-sm font-medium text-accent hover:underline">{{ t('العودة إلى لوحة التحكم', 'Back to the dashboard') }}</Link>
            </div>
        </AppCard>

        <form v-else class="space-y-4" @submit.prevent="run">
            <p class="rounded-[5px] border border-danger p-3 text-sm text-danger">{{ t('إذا دفع لك معلم، فسيفقد حسابه واشتراكه وفاتورته. لا يمكن التراجع بعد الحذف.', 'A teacher who paid you will lose their account, subscription and invoice. This cannot be undone.') }}</p>

            <AppCard :title="t('ما سيُحذف نهائيًا', 'What will be deleted for good')">
                <ul class="divide-y divide-border-subtle text-sm">
                    <li v-for="row in rows" :key="row.key" class="flex items-center justify-between gap-4 py-2.5">
                        <span class="text-ink">{{ row.label }}</span>
                        <span class="shrink-0 tabular-nums text-ink-secondary">{{ row.count }}</span>
                    </li>
                </ul>
            </AppCard>

            <AppCard :title="t('ما سيبقى', 'What stays')">
                <ul class="divide-y divide-border-subtle text-sm">
                    <li v-for="admin in admins" :key="admin.email" class="py-2.5">
                        <span class="block text-ink">{{ admin.name }}</span>
                        <span class="block text-xs text-ink-secondary" dir="ltr">{{ admin.email }}</span>
                    </li>
                </ul>
                <p class="mt-3 text-sm text-ink-secondary leading-relaxed">
                    {{ t('حسابات المديرين هذه بكلمات مرورها وأجهزتها، والصلاحيات، ومفاتيح الدفع. وتعود نصوص الصفحة الرئيسية إلى نصوصها الأولى.', 'These admin accounts with their passwords and devices, permissions and payment keys. The home page goes back to its first texts.') }}
                </p>
            </AppCard>

            <AppCard :title="t('بعد الحذف', 'After deleting')">
                <div class="grid gap-3 sm:grid-cols-2" role="radiogroup" :aria-label="t('بعد الحذف', 'After deleting')">
                    <label v-for="choice in choices" :key="choice.label" :class="['flex cursor-pointer items-start gap-3 rounded-[5px] border p-3', form.fill === choice.fill ? 'border-primary bg-surface-subtle' : 'border-border']">
                        <input v-model="form.fill" type="radio" name="fill" :value="choice.fill" class="mt-1 h-4 w-4 shrink-0 accent-primary" />
                        <span>
                            <span class="block text-sm font-medium text-ink">{{ choice.label }}</span>
                            <span class="mt-0.5 block text-xs leading-relaxed text-ink-secondary">{{ choice.text }}</span>
                        </span>
                    </label>
                </div>
            </AppCard>

            <AppCard :title="t('قبل أن تحذف', 'Before you delete')">
                <div class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="text-sm text-ink-secondary flex-1 min-w-[220px]">{{ t('نزّل نسخة من البيانات واحفظها في مكان آمن؛ ففيها بيانات عملائك. لا تشمل النسخة كلمات المرور ولا الملفات المرفوعة نفسها.', 'Download a copy and keep it somewhere safe: it has your customers’ data. It does not include passwords or the uploaded files themselves.') }}</p>
                        <a href="/system/reset/backup" class="inline-flex items-center justify-center min-h-[42px] px-4 text-sm font-medium rounded-[5px] border border-border bg-surface text-ink hover:bg-surface-subtle transition-colors">{{ t('تنزيل نسخة', 'Download a copy') }}</a>
                    </div>
                    <AppInput id="reset-word" v-model="form.word" :placeholder="t(`اكتب: ${word}`, `Type: ${word}`)" :label="t(`للتأكيد اكتب: ${word}`, `To confirm, type: ${word}`)" :error="form.errors.word" autocomplete="off" />
                    <AppButton action="delete" :loading="form.processing" type="submit" :disabled="form.processing || form.word.trim() !== word">
                        {{ form.processing ? t('جارٍ الحذف… لا تغلق الصفحة', 'Working… keep this page open') : form.fill ? t('احذف نهائيًا واملأ الموقع', 'Delete for good and fill the site') : t('احذف نهائيًا وابدأ من جديد', 'Delete for good and start over') }}
                    </AppButton>
                </div>
            </AppCard>
        </form>
    </AppLayout>
</template>
