<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppPagination from '../../Components/UI/AppPagination.vue';
import EmptyState from '../../Components/UI/EmptyState.vue';
import FormChoice from '../../Components/Form/FormChoice.vue';
import DayBars from '../../Components/Charts/DayBars.vue';
import VisitTiles from '../../Components/Charts/VisitTiles.vue';
import { askConfirm } from '../../utils/confirm';

const props = defineProps({
    numbers: { type: Object, required: true },
    accounts: { type: Object, required: true },
    canReset: { type: Boolean, default: false },
});

const { t, locale } = useNames();
const period = computed({
    get: () => props.numbers.period,
    set: (value) => router.get('/visits', { period: value }, { preserveState: true, preserveScroll: true, replace: true }),
});
const amount = (value) => Number(value).toLocaleString('en-US');

// Every time on this page is the time in Saudi Arabia, wherever it is read
const when = (value, options) => new Date(value).toLocaleString(locale.value === 'ar' ? 'ar-SA-u-ca-gregory-nu-latn' : 'en-GB', { timeZone: 'Asia/Riyadh', ...options });
const began = computed(() => props.numbers.began && when(`${props.numbers.began}T12:00:00Z`, { day: 'numeric', month: 'long', year: 'numeric' }));

const resetting = ref(false);
const reset = async () => {
    const sure = await askConfirm(t('حذف كل الزيارات المسجلة وبدء العد من صفر؟ لا يمكن التراجع عن ذلك.', 'Delete every recorded visit and count from zero? This cannot be undone.'), 'delete', t('ابدأ من صفر', 'Start from zero'));
    if (!sure) return;
    resetting.value = true;
    router.delete('/visits', { preserveScroll: true, onFinish: () => { resetting.value = false; } });
};
</script>

<template>
    <Head :title="t('الزيارات', 'Visits')" />

    <AppLayout :title="t('الزيارات', 'Visits')" icon="chart">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-ink-secondary">{{ began ? t(`بدأ العد يوم ${began}`, `Counted since ${began}`) : t('بدأ العد الآن، ولا زيارات بعد', 'Counting has started. No visits yet') }}</p>
            <FormChoice v-model="period" data-tour="period" class="max-sm:w-full sm:w-80" :label="t('الفترة', 'Period')" :options="[['year', t('سنة', 'Year')], ['month', t('30 يومًا', '30 days')], ['week', t('7 أيام', '7 days')], ['today', t('اليوم', 'Today')]]" />
        </div>

        <VisitTiles :row="numbers.cards" data-tour="totals" />

        <AppCard data-tour="days" :title="numbers.daily.length > 7 ? t('آخر 30 يومًا', 'Last 30 days') : t('آخر 7 أيام', 'Last 7 days')">
            <DayBars :rows="numbers.daily" />
        </AppCard>

        <AppCard data-tour="accounts" :title="t('زيارات كل حساب', 'Visits of every account')" :padding="false">
            <ul v-if="accounts.data.length" class="divide-y divide-border-subtle">
                <li v-for="row in accounts.data" :key="row.id" class="px-4 sm:px-5 py-3 flex items-center justify-between gap-4">
                    <div class="min-w-0">
                        <Link :href="`/users/${row.id}`" class="text-sm font-medium text-ink hover:underline underline-offset-4 break-words">{{ row.name }}</Link>
                        <p class="text-xs text-ink-secondary">{{ t('آخر زيارة', 'Last visit') }}: <time :datetime="row.last_seen_at">{{ when(row.last_seen_at, { dateStyle: 'medium', timeStyle: 'short' }) }}</time></p>
                    </div>
                    <p class="shrink-0 text-xs text-ink-secondary"><strong class="text-lg text-ink tabular-nums">{{ amount(row.visits) }}</strong> {{ t('زيارة', 'visits') }}</p>
                </li>
            </ul>
            <EmptyState v-else icon="users" :text="t('لا زيارات من حسابات في هذه الفترة', 'No account visited in these days')" />
            <AppPagination :paginator="accounts" />
        </AppCard>

        <AppCard :title="t('كيف نعدّ', 'How it is counted')">
            <ul class="list-disc ps-5 space-y-1.5 text-sm text-ink-secondary leading-relaxed">
                <li>{{ t('تُحسب زيارة جديدة بعد غياب 30 دقيقة. التنقل بين الصفحات وتحديثها من الزيارة نفسها.', 'A new visit counts after 30 minutes away. Moving between pages and reloading are the same visit.') }}</li>
                <li>{{ t('الحساب شخص واحد ولو دخل من أكثر من جهاز.', 'An account is one person on any number of devices.') }}</li>
                <li>{{ t('من ليس له حساب نعرفه من متصفحه، فإن دخل من جهازين يُحسب شخصين.', 'Someone without an account is known by the browser, so two devices are two people.') }}</li>
                <li>{{ t('زيارات المديرين لا تُحسب. واليوم يبدأ من منتصف الليل بتوقيت السعودية.', 'Visits of admins are not counted. The day begins at midnight in Saudi Arabia.') }}</li>
            </ul>
        </AppCard>

        <AppCard v-if="canReset && began" :title="t('بدء العد من جديد', 'Start counting again')">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <p class="min-w-0 flex-1 basis-64 text-sm text-ink-secondary leading-relaxed">{{ t('اضغطه يوم إطلاق الموقع، فتُحذف زيارات التجربة نهائيًا ويبدأ العداد من صفر.', 'Press it on the day the site opens. The trial visits are deleted for good and counting starts from zero.') }}</p>
                <AppButton action="delete" class="min-h-[44px] max-sm:w-full" :loading="resetting" @click="reset">{{ t('ابدأ العد من جديد', 'Start again') }}</AppButton>
            </div>
        </AppCard>
    </AppLayout>
</template>
