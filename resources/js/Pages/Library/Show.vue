<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Star } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import { versionOf } from '../../utils/versions';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';

const props = defineProps({
    item: Object,
    backUrl: { type: String, default: '/library' },
    isBookmarked: Boolean,
    hasActiveSubscription: Boolean,
    itemAccess: { type: Object, default: () => ({ allowed: true, code: null, message: null }) },
});

const { locale, t, you, gender, wordingOf } = useNames();
// A person's own wording first, with a switch to the other one
const who = ref(gender.value === 'female' ? 'female' : 'male');
const version = computed(() => versionOf(props.item, who.value));
const nameOf = (obj, arKey = 'name_ar', enKey = 'name_en') =>
    obj ? (locale.value === 'ar' ? obj[arKey] : (obj[enKey] || obj[arKey])) : '';

const toggleBookmark = () => {
    router.post(`/library/content/${props.item.id}/bookmark`, {}, { preserveScroll: true });
};

const formatSize = (bytes) => {
    if (!bytes) return '0 KB';
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
};

const placeLine = computed(() => [nameOf(props.item.content_type), nameOf(props.item.subject), nameOf(props.item.grade)].filter(Boolean).join(' · '));
const details = computed(() => {
    const ar = locale.value === 'ar';
    return [
        [ar ? 'الفصل الدراسي' : 'Semester', nameOf(props.item.semester)],
        [ar ? 'العام الدراسي' : 'Academic year', nameOf(props.item.academic_year)],
        [ar ? 'المسار' : 'Track', nameOf(props.item.track)],
        [ar ? 'نوع الأسئلة' : 'Question type', nameOf(props.item.question_type)],
        [ar ? 'مستوى الصعوبة' : 'Difficulty', nameOf(props.item.difficulty_level)],
    ].filter(([, value]) => value);
});
</script>

<template>
    <Head :title="item.title" />

    <AppLayout :title="item.title" :intro="placeLine" :back="{ href: backUrl, label: locale === 'ar' ? 'العودة إلى الخدمة' : 'Back to the service' }">
        <template #actions>
            <AppButton variant="secondary" :aria-pressed="isBookmarked" @click="toggleBookmark">
                <Star :class="['w-4 h-4', isBookmarked ? 'fill-accent text-accent' : 'text-ink-muted']" :stroke-width="1.75" aria-hidden="true" />
                {{ isBookmarked ? (locale === 'ar' ? 'في المفضلة' : 'In favorites') : you('أضف إلى المفضلة', 'أضيفي إلى المفضلة', 'Add to favorites') }}
            </AppButton>
        </template>

        <div v-if="version.both" class="grid grid-cols-2 rounded-[5px] border border-border overflow-hidden sm:max-w-md" role="group" :aria-label="t('صيغة الملف', 'Wording')">
            <button
                v-for="key in ['male', 'female']"
                :key="key"
                type="button"
                :data-version="key"
                :aria-pressed="who === key"
                :class="['min-h-[42px] px-2 text-sm font-medium transition-colors cursor-pointer', who === key ? 'bg-primary text-white' : 'bg-surface text-ink-secondary hover:text-ink']"
                @click="who = key"
            >{{ wordingOf(key) }}</button>
        </div>
        <p v-else-if="version.borrowed" class="text-sm text-ink-secondary">{{ t('هذا المحتوى متوفر الآن', 'For now, this content is available') }} {{ wordingOf(version.borrowed) }}.</p>

        <!-- Download -->
        <section v-if="!itemAccess?.allowed || item.attachments?.length || !item.has_text" class="rounded-[5px] border border-border bg-surface divide-y divide-border-subtle">
            <div v-if="!itemAccess?.allowed" class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="space-y-1">
                    <p class="text-sm font-semibold text-ink">{{ locale === 'ar' ? 'هذا المحتوى للمشتركين' : 'This is for subscribers' }}</p>
                    <p class="text-sm text-ink-secondary">{{ itemAccess.message }}</p>
                </div>
                <Link href="/subscriptions" class="shrink-0">
                    <AppButton variant="accent" class="max-sm:w-full">
                        {{ hasActiveSubscription ? you('شاهد الباقات الأخرى', 'شاهدي الباقات الأخرى', 'See other plans') : you('اشترك لفتحه', 'اشتركي لفتحه', 'Subscribe to open it') }}
                    </AppButton>
                </Link>
            </div>
            <div v-for="att in version.attachments" :key="att.id" class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <AppBadge variant="neutral" class="shrink-0">{{ att.extension?.toUpperCase() }}</AppBadge>
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-ink break-words">{{ att.original_name }}</p>
                        <p class="text-xs text-ink-muted" dir="ltr">{{ formatSize(att.file_size) }}</p>
                    </div>
                </div>
                <a
                    v-if="itemAccess?.allowed"
                    :href="`/library/attachments/${att.id}/download`"
                    class="inline-flex items-center justify-center min-h-[44px] px-6 shrink-0 rounded-[5px] bg-primary text-white text-sm font-medium hover:bg-primary-hover transition-colors"
                >{{ locale === 'ar' ? 'تحميل الملف' : 'Download file' }}</a>
            </div>
            <p v-if="itemAccess?.allowed && !item.attachments?.length" class="p-5 text-sm text-ink-secondary">{{ locale === 'ar' ? 'لم يُرفع ملف هنا بعد.' : 'No file uploaded here yet.' }}</p>
        </section>

        <AppCard v-if="version.text" :title="nameOf(item.content_type)">
            <p dir="auto" class="text-base text-ink leading-loose whitespace-pre-line break-words">{{ version.text }}</p>
        </AppCard>

        <AppCard v-if="item.description" :title="locale === 'ar' ? 'نبذة' : 'About'">
            <p class="text-sm text-ink leading-relaxed whitespace-pre-line">{{ item.description }}</p>
        </AppCard>

        <AppCard :title="locale === 'ar' ? 'التفاصيل' : 'Details'">
            <dl class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-sm">
                <div v-for="[label, value] in details" :key="label">
                    <dt class="text-xs text-ink-secondary">{{ label }}</dt>
                    <dd class="font-medium text-ink mt-0.5">{{ value }}</dd>
                </div>
            </dl>
        </AppCard>
    </AppLayout>
</template>
