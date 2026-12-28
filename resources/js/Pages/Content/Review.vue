<script setup>
import { computed, reactive } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppPagination from '../../Components/UI/AppPagination.vue';
import StaffFile from '../../Components/Content/StaffFile.vue';

const props = defineProps({
    tab: String,
    counts: Object,
    items: Object,
    stages: Array,
    filters: Object,
});

const { t, nameOf } = useNames();
const tabs = computed(() => [
    ['waiting', t('بانتظار الاعتماد', 'Waiting for approval')],
    ['returned', t('أُعيدت للتعديل', 'Sent back')],
    ['draft', t('المسودات', 'Drafts')],
    ['published', t('المنشورة', 'Published')],
    ['hidden', t('المخفية عن المعلمين', 'Hidden from teachers')],
]);

const filter = reactive({ search: props.filters?.search || '', stage_id: props.filters?.stage_id || '' });
const activeFilters = () => Object.fromEntries(Object.entries(filter).filter(([, v]) => v));
const apply = () => router.get('/content/review', { tab: props.tab, ...activeFilters() }, { preserveState: true });
const hasFilters = computed(() => Boolean(props.filters?.search || props.filters?.stage_id));
</script>

<template>
    <Head :title="t('اعتماد الملفات', 'File approval')" />

    <AppLayout :title="t('اعتماد الملفات', 'File approval')" :intro="t('عاين الملف، ثم انشره للمعلمين أو أعده لمن أضافه.', 'Preview a file, then publish it or send it back.')">
        <template #toolbar>
        <nav class="w-full flex flex-wrap gap-2">
            <Link
                v-for="[key, label] in tabs"
                :key="key"
                :href="`/content/review?tab=${key}`"
                :aria-current="tab === key ? 'page' : undefined"
                :class="[
                    'min-h-[42px] px-3.5 inline-flex items-center gap-2 rounded-[5px] border text-sm font-medium transition-colors',
                    tab === key ? 'bg-primary border-primary text-white' : 'bg-surface border-border text-ink-secondary hover:text-ink hover:border-primary',
                ]"
            >
                {{ label }}
                <span class="text-xs tabular-nums opacity-85">{{ counts[key] }}</span>
            </Link>
        </nav>
        <form class="w-full flex flex-col sm:flex-row gap-2" role="search" @submit.prevent="apply">
            <input v-model="filter.search" type="search" :aria-label="t('ابحث باسم الملف', 'Search files')" :placeholder="t('ابحث باسم الملف، مثال: بايثون', 'Search files, e.g. Python')" class="flex-1 min-w-0 min-h-[42px] rounded-[5px] border border-border bg-surface px-3 text-[16px] text-ink placeholder:text-ink-muted focus:outline-none focus:border-primary" />
            <select v-model="filter.stage_id" :aria-label="t('المرحلة', 'Stage')" class="min-h-[42px] rounded-[5px] border border-border bg-surface px-3 text-[16px] text-ink focus:outline-none focus:border-primary" @change="apply">
                <option value="">{{ t('جميع المراحل', 'All stages') }}</option>
                <option v-for="s in stages" :key="s.id" :value="s.id">{{ nameOf(s) }}</option>
            </select>
            <AppButton type="submit" variant="secondary">{{ t('بحث', 'Search') }}</AppButton>
        </form>
        </template>

        <div v-if="items.data.length" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
            <StaffFile v-for="file in items.data" :key="file.id" :file="file" show-place from="review" />
        </div>
        <AppCard v-else>
            <p class="text-sm text-ink-secondary text-center py-8">
                {{ hasFilters
                    ? t('لا توجد ملفات مطابقة للبحث.', 'No matching files.')
                    : tab === 'waiting' ? t('لا توجد ملفات بانتظار الاعتماد.', 'Nothing is waiting for approval.') : t('لا توجد ملفات هنا.', 'No files here.') }}
            </p>
        </AppCard>

        <AppPagination :paginator="items" />
    </AppLayout>
</template>
