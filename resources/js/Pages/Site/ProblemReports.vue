<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { Mail, MapPin, Phone } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import AppLayout from '../../Layouts/AppLayout.vue';
import ActionBar from '../../Components/UI/ActionBar.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppPagination from '../../Components/UI/AppPagination.vue';
import EmptyState from '../../Components/UI/EmptyState.vue';
import { askConfirm } from '../../utils/confirm';

// What people reported from the three dots on a card, with a link to the very place
defineProps({
    reports: Object,
    counts: Object,
    status: String,
    reasons: Object,
});

const { t, locale } = useNames();
const tabs = [['all', t('الكل', 'All')], ['new', t('جديدة', 'New')], ['solved', t('محلولة', 'Solved')]];
const show = (status) => router.get('/problem-reports', status === 'all' ? {} : { status }, { preserveState: true, preserveScroll: true, replace: true });
const mark = (report, status) => router.patch(`/problem-reports/${report.id}`, { status }, { preserveScroll: true });
const remove = async (report) => {
    if (await askConfirm(t('حذف هذا البلاغ؟', 'Delete this report?'))) router.delete(`/problem-reports/${report.id}`, { preserveScroll: true });
};
const date = (value) => new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-SA-u-ca-gregory-nu-latn' : 'en-US', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value));
const last = (place) => place.split(' ← ').at(-1);
const before = (place) => place.split(' ← ').slice(0, -1).join(' ← ');
const contact = 'min-h-[40px] px-3 rounded-full border border-border bg-canvas hover:bg-surface-subtle text-xs text-ink-secondary hover:text-ink inline-flex items-center gap-1.5 transition min-w-0';
</script>

<template>
    <Head :title="t('بلاغات المشاكل', 'Problem reports')" />

    <AppLayout :title="t('بلاغات المشاكل', 'Problem reports')">
        <template #toolbar>
            <div class="w-full flex flex-wrap items-center gap-2">
                <button
                    v-for="[key, label] in tabs"
                    :key="key"
                    type="button"
                    :aria-pressed="status === key"
                    :class="['min-h-[40px] px-3.5 rounded-full text-sm font-medium border transition inline-flex items-center gap-2 cursor-pointer', status === key ? 'bg-primary text-white border-primary' : 'bg-canvas text-ink-secondary border-border hover:bg-surface-subtle hover:text-ink']"
                    @click="show(key)"
                >
                    {{ label }}
                    <span :class="['px-1.5 py-0.5 rounded-full text-xs tabular-nums', status === key ? 'bg-white/20 text-white' : 'bg-surface border border-border-subtle text-ink-muted']">{{ counts[key] }}</span>
                </button>
            </div>
        </template>

        <div v-if="reports.data.length" class="space-y-3">
            <article v-for="report in reports.data" :key="report.id" :class="['rounded-card border bg-surface p-4 sm:p-5 space-y-4', report.status === 'new' ? 'border-accent/50' : 'border-border']">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 space-y-1">
                        <p class="text-xs text-ink-secondary leading-relaxed">{{ before(report.place) }}</p>
                        <h2 class="text-base font-bold text-ink leading-relaxed break-words">{{ last(report.place) }}</h2>
                    </div>
                    <AppBadge class="shrink-0" :variant="report.status === 'new' ? 'warning' : 'success'">{{ report.status === 'new' ? t('جديد', 'New') : t('تم الحل', 'Solved') }}</AppBadge>
                </div>

                <div class="rounded-ctl border border-accent/25 bg-accent-soft px-3.5 py-3 space-y-1">
                    <p class="text-sm font-bold text-ink">{{ reasons[report.reason]?.[locale === 'ar' ? 0 : 1] }}</p>
                    <p v-if="report.message" class="text-sm text-ink leading-relaxed whitespace-pre-line break-words">{{ report.message }}</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <p class="text-sm text-ink-secondary me-1"><span class="font-semibold text-ink">{{ report.user?.name || t('حساب محذوف', 'Deleted account') }}</span> · {{ date(report.created_at) }}</p>
                    <a v-if="report.user?.email" :href="`mailto:${report.user.email}`" dir="ltr" :class="contact"><Mail class="w-3.5 h-3.5 shrink-0 text-accent" :stroke-width="1.75" aria-hidden="true" /><span class="break-all">{{ report.user.email }}</span></a>
                    <a v-if="report.user?.phone" :href="`tel:${report.user.phone}`" dir="ltr" :class="contact"><Phone class="w-3.5 h-3.5 shrink-0 text-accent" :stroke-width="1.75" aria-hidden="true" />{{ report.user.phone }}</a>
                </div>

                <div class="pt-3 border-t border-border-subtle">
                    <ActionBar>
                        <Link :href="report.path"><MapPin class="w-3.5 h-3.5" :stroke-width="1.75" aria-hidden="true" /> {{ t('فتح مكان المشكلة', 'Open the place') }}</Link>
                        <Link v-if="report.kind === 'file'" :href="`/content/${report.target_id}/edit`">{{ t('تعديل الملف', 'Edit the file') }}</Link>
                        <AppButton v-if="report.status === 'new'" action="publish" size="sm" @click="mark(report, 'solved')">{{ t('تم الحل', 'Solved') }}</AppButton>
                        <AppButton v-else action="back" size="sm" @click="mark(report, 'new')">{{ t('إعادة إلى الجديدة', 'Back to new') }}</AppButton>
                        <AppButton action="delete" size="sm" @click="remove(report)">{{ t('حذف', 'Delete') }}</AppButton>
                    </ActionBar>
                </div>
            </article>
            <AppPagination :paginator="reports" />
        </div>
        <AppCard v-else><EmptyState icon="message" :text="t('لا توجد بلاغات', 'No reports')" /></AppCard>
    </AppLayout>
</template>
