<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Compass } from 'lucide-vue-next';
import { useNames } from '../composables/useNames';
import { askForTour, endTour, isMentioned } from '../utils/tours';
import AppLayout from '../Layouts/AppLayout.vue';
import AppCard from '../Components/UI/AppCard.vue';
import AppButton from '../Components/UI/AppButton.vue';
import AppIcon from '../Components/UI/AppIcon.vue';
import SubjectCard from '../Components/Content/SubjectCard.vue';
import TeacherFile from '../Components/Content/TeacherFile.vue';

const props = defineProps({
    subjects: Array,
    semester: Object,
    newest: Array,
    bookmarkedIds: Array,
    subscriptions: Array,
});

const page = usePage();
const { t, you, locale, nameOf } = useNames();
const firstName = computed(() => (page.props.auth?.user?.name || '').trim().split(/\s+/)[0]);

const open = computed(() => props.subjects.filter((row) => row.curriculum_id && row.files_count));
const plan = computed(() => props.subscriptions[0]);
const planNames = computed(() => [...new Set(props.subscriptions.map((s) => nameOf(s.plan)))].join(t('، ', ', ')));
const hasContentPlan = computed(() => props.subscriptions.some((s) => s.plan?.covers_content !== false));
const lastDay = computed(() => new Date(Math.max(...props.subscriptions.map((s) => new Date(s.ends_at))))
    .toLocaleDateString(locale.value === 'ar' ? 'ar-SA-u-ca-gregory-nu-latn' : 'en-GB', { day: 'numeric', month: 'long', year: 'numeric' }));
</script>

<template>
    <Head :title="t('الرئيسية', 'Home')" />

    <AppLayout
        :title="you(`أهلًا بك ${firstName}`, `أهلًا بكِ ${firstName}`, `Hello ${firstName}`)"
        :intro="you('افتح مادتك لتجد خدماتها وملفاتها، أو ابحث من أعلى الصفحة.', 'افتحي مادتك لتجدي خدماتها وملفاتها، أو ابحثي من أعلى الصفحة.', 'Open a subject to find its services and files, or search at the top.')"
    >

        <div v-if="isMentioned(page)" class="rounded-[5px] border border-border bg-surface px-4 py-2.5 flex flex-wrap items-center justify-between gap-x-3 gap-y-2">
            <p class="flex items-center gap-2.5 text-sm text-ink"><Compass class="w-4 h-4 text-accent shrink-0" :stroke-width="1.75" aria-hidden="true" />{{ you('هل تريد جولة سريعة في الموقع؟', 'هل تريدين جولة سريعة في الموقع؟', 'Would you like a quick tour of the site?') }}</p>
            <div class="flex items-center gap-1.5">
                <AppButton variant="secondary" size="sm" class="max-sm:min-h-10" @click="askForTour">{{ t('نعم، أرني', 'Yes, show me') }}</AppButton>
                <AppButton variant="ghost" size="sm" class="max-sm:min-h-10" @click="endTour()">{{ t('لا، شكرًا', 'No, thanks') }}</AppButton>
            </div>
        </div>

        <div v-if="plan" data-tour="access" class="rounded-[5px] border border-border bg-surface px-4 py-3 flex flex-wrap items-center justify-between gap-2">
            <p class="text-sm text-ink">
                <span class="text-success font-semibold">{{ t('اشتراكك نشط:', 'Active subscription:') }}</span>
                {{ planNames }} <span class="text-ink-secondary">{{ t(`حتى ${lastDay}`, `until ${lastDay}`) }}</span>
            </p>
            <Link href="/subscriptions" class="max-sm:min-h-10 inline-flex items-center text-sm text-ink-secondary underline underline-offset-4 hover:text-ink">{{ t('تفاصيل اشتراكي', 'Subscription details') }}</Link>
        </div>

        <section data-tour="subjects" class="space-y-3">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-base font-bold text-ink">{{ t('موادي', 'My subjects') }} <span v-if="semester" class="text-sm font-normal text-ink-secondary">{{ nameOf(semester) }}</span></h2>
                <Link v-if="subjects.length" href="/library" class="max-sm:min-h-10 inline-flex items-center text-sm text-ink-secondary underline underline-offset-4 hover:text-ink">{{ t('عرض الكل', 'See all') }}</Link>
            </div>
            <div v-if="open.length" class="grid grid-cols-2 lg:grid-cols-3 gap-3">
                <SubjectCard v-for="row in open.slice(0, 6)" :key="row.id" :row="row" />
            </div>
            <AppCard v-else>
                <div class="py-6 text-center space-y-3">
                    <span class="inline-flex w-11 h-11 rounded-[5px] bg-primary-soft text-primary-dark items-center justify-center"><AppIcon name="library" size="w-5 h-5" /></span>
                    <p class="text-sm text-ink">{{ subjects.length ? t('لم تُضف ملفات لموادك في هذا الفصل بعد.', 'Your subjects have no files this semester yet.') : you('ابدأ باختيار المواد التي تدرّسها، فتظهر لك هنا كل مرة.', 'ابدئي باختيار المواد التي تدرّسينها، فتظهر لكِ هنا كل مرة.', 'Start by choosing the subjects you teach. They will appear here every time.') }}</p>
                    <Link :href="subjects.length ? '/library' : '/library?choose=1'" class="inline-block"><AppButton>{{ subjects.length ? t('فتح موادي', 'Open my subjects') : t('اختيار موادي', 'Choose my subjects') }}</AppButton></Link>
                </div>
            </AppCard>
        </section>

        <section data-tour="newest" v-if="newest.length" class="space-y-3">
            <h2 class="text-base font-bold text-ink">{{ t('أحدث الملفات في موادك', 'Newest files in your subjects') }}</h2>
            <div class="grid grid-cols-2 xl:grid-cols-3 gap-3">
                <TeacherFile v-for="file in newest" :key="file.id" :file="file" :favorite="bookmarkedIds.includes(file.id)" :has-plan="hasContentPlan" show-place />
            </div>
        </section>
    </AppLayout>
</template>
