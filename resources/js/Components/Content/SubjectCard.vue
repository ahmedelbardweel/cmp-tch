<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import FilesBadge from './FilesBadge.vue';
import AppBadge from '../UI/AppBadge.vue';
import AppIcon from '../UI/AppIcon.vue';
import CardArrow from '../UI/CardArrow.vue';

// One of the teacher's subjects. Without files it is quieter, and opens only when it is set up.
const props = defineProps({ row: { type: Object, required: true } });

const { t, nameOf, subjectName } = useNames();
const hasFiles = computed(() => props.row.curriculum_id && props.row.files_count);
</script>

<template>
    <component
        :is="row.curriculum_id ? Link : 'div'"
        :href="row.curriculum_id ? `/library?curriculum_id=${row.curriculum_id}` : undefined"
        :class="[
            'h-full p-4 flex flex-col gap-3 rounded-[5px] border focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30',
            hasFiles ? 'border-border bg-surface' : 'border-dashed border-border-strong',
            row.curriculum_id ? 'group card-link' : '',
        ]"
    >
        <span class="flex items-start justify-between gap-2">
            <span :class="['shrink-0 w-10 h-10 rounded-[5px] inline-flex items-center justify-center', hasFiles ? 'bg-primary-soft text-primary-dark' : 'bg-surface-subtle text-ink-muted']"><AppIcon name="library" size="w-5 h-5" /></span>
            <span v-if="hasFiles" class="flex flex-col items-end gap-1.5">
                <FilesBadge :count="row.files_count" />
                <AppBadge :variant="row.subscribed ? 'success' : 'neutral'" class="whitespace-nowrap">{{ row.subscribed ? t('مفتوحة كلها', 'All open') : t('المجاني فقط', 'Free only') }}</AppBadge>
            </span>
            <AppBadge v-else>{{ t('لا ملفات بعد', 'No files yet') }}</AppBadge>
        </span>
        <span class="flex-1 flex items-end justify-between gap-2">
            <span class="min-w-0">
            <span :class="['block text-sm sm:text-base font-bold', hasFiles ? 'text-ink' : 'text-ink-secondary']">{{ nameOf(row.grade) }}</span>
            <span class="block text-xs sm:text-sm text-ink-secondary leading-relaxed mt-0.5">{{ subjectName(row) }}</span>
            </span>
            <CardArrow v-if="row.curriculum_id" />
        </span>
    </component>
</template>
