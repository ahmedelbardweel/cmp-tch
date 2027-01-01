<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Compass } from 'lucide-vue-next';
import { useNames } from '../composables/useNames';
import { askForTour, endTour, isMentioned } from '../utils/tours';
import AppLayout from '../Layouts/AppLayout.vue';
import EmptyState from '../Components/UI/EmptyState.vue';
import TopStrip from '../Components/UI/TopStrip.vue';
import AppCard from '../Components/UI/AppCard.vue';
import AppButton from '../Components/UI/AppButton.vue';
import SubjectCard from '../Components/Content/SubjectCard.vue';
import AppBadge from '../Components/UI/AppBadge.vue';

const props = defineProps({
    subjects: Array,
    semester: Object,
    subscriptions: Array,
});

const page = usePage();
const { t, you, locale, nameOf } = useNames();
const firstName = computed(() => (page.props.auth?.user?.name || '').trim().split(/\s+/)[0]);

const open = computed(() => props.subjects.filter((row) => row.curriculum_id && row.files_count));
const plan = computed(() => props.subscriptions[0]);
const planNames = computed(() => [...new Set(props.subscriptions.map((s) => nameOf(s.plan)))].join(t('، ', ', ')));
const lastDay = computed(() => new Date(Math.max(...props.subscriptions.map((s) => new Date(s.ends_at))))
    .toLocaleDateString(locale.value === 'ar' ? 'ar-SA-u-ca-gregory-nu-latn' : 'en-GB', { day: 'numeric', month: 'long', year: 'numeric' }));
</script>

<template>
    <Head :title="t('الرئيسية', 'Home')" />

    <AppLayout
        :title="you(`أهلًا بك ${firstName}`, `أهلًا بكِ ${firstName}`, `Hello ${firstName}`)"
    >
        <template v-if="plan" #top>
            <TopStrip name="plan-notice" variant="success">
                <strong class="text-success max-sm:block">{{ t('اشتراكك نشط', 'Active subscription') }}<span class="max-sm:hidden">:</span></strong>
                {{ ' ' }}<span class="max-sm:text-xs max-sm:text-ink-secondary">{{ planNames }}</span> <span class="max-sm:text-xs text-ink-secondary whitespace-nowrap">{{ t(`حتى ${lastDay}`, `until ${lastDay}`) }}</span>
                <template #action>
                    <Link href="/subscriptions"><AppButton action="view" size="sm" class="max-sm:min-h-10 whitespace-nowrap">{{ t('التفاصيل', 'Details') }}</AppButton></Link>
                </template>
            </TopStrip>
        </template>

        <div v-if="isMentioned(page)" class="rounded-card border border-border bg-surface px-4 py-2.5 flex flex-wrap items-center justify-between gap-x-3 gap-y-2">
            <p class="flex items-center gap-3 text-sm text-ink"><Compass class="w-4 h-4 text-accent shrink-0" :stroke-width="1.75" aria-hidden="true" />{{ you('جولة سريعة في الموقع؟', 'جولة سريعة في الموقع؟', 'Would you like a quick tour of the site?') }}</p>
            <div class="flex items-center gap-1.5">
                <AppButton action="save" variant="secondary" size="sm" class="max-sm:min-h-10" @click="askForTour">{{ t('نعم', 'Yes, show me') }}</AppButton>
                <AppButton action="cancel" variant="ghost" size="sm" class="max-sm:min-h-10" @click="endTour()">{{ t('لا', 'No, thanks') }}</AppButton>
            </div>
        </div>

        <section data-tour="subjects" class="space-y-3">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-base font-bold text-ink">{{ t('مقرراتي', 'My subjects') }} <span v-if="semester" class="text-sm font-normal text-ink-secondary">{{ nameOf(semester) }}</span></h2>
                <Link v-if="subjects.length" href="/library" class="max-sm:min-h-10 inline-flex items-center text-sm text-ink-secondary underline underline-offset-4 hover:text-ink">{{ t('عرض الكل', 'See all') }}</Link>
            </div>
            <div v-if="open.length" class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                <SubjectCard v-for="row in open.slice(0, 6)" :key="row.id" :row="row" :href="row.curriculum_id ? `/library?curriculum_id=${row.curriculum_id}` : undefined">
                    <AppBadge v-if="row.curriculum_id && row.files_count" :variant="row.subscribed ? 'success' : 'neutral'">{{ row.subscribed ? t('مفتوحة كلها', 'All open') : t('المجاني فقط', 'Free only') }}</AppBadge>
                </SubjectCard>
            </div>
            <AppCard v-else>
                <EmptyState icon="library" :text="subjects.length ? t('لا ملفات لموادك بعد', 'No files yet') : you('اختر المواد التي تدرّسها', 'اختاري المواد التي تدرّسينها', 'Choose the subjects you teach')"><Link :href="subjects.length ? '/library' : '/library?choose=1'" class="inline-block"><AppButton action="next">{{ subjects.length ? t('فتح مقرراتي', 'Open my subjects') : t('اختيار مقرراتي', 'Choose my subjects') }}</AppButton></Link></EmptyState>
            </AppCard>
        </section>
    </AppLayout>
</template>
