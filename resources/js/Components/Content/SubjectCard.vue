<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppBadge from '../UI/AppBadge.vue';
import AppIcon from '../UI/AppIcon.vue';

// One of the teacher's subjects. Without files it is quieter, and opens only when it has lessons to show.
const props = defineProps({ row: { type: Object, required: true } });

const { t, nameOf, subjectName, filesCount } = useNames();
const hasFiles = computed(() => props.row.curriculum_id && props.row.files_count);
</script>

<template>
    <component
        :is="row.curriculum_id ? Link : 'div'"
        :href="row.curriculum_id ? `/library?curriculum_id=${row.curriculum_id}` : undefined"
        :class="[
            'h-full p-4 flex flex-col gap-3 rounded-[5px] border transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30',
            hasFiles ? 'border-border bg-surface' : 'border-dashed border-border-strong',
            row.curriculum_id ? 'hover:border-primary' : '',
        ]"
    >
        <span :class="['w-10 h-10 rounded-[5px] inline-flex items-center justify-center', hasFiles ? 'bg-primary-soft text-primary-dark' : 'bg-surface-subtle text-ink-muted']"><AppIcon name="library" size="w-5 h-5" /></span>
        <span class="flex-1">
            <span :class="['block text-sm sm:text-base font-bold', hasFiles ? 'text-ink' : 'text-ink-secondary']">{{ nameOf(row.grade) }}</span>
            <span class="block text-xs sm:text-sm text-ink-secondary leading-relaxed mt-0.5">{{ subjectName(row) }}</span>
        </span>
        <span v-if="hasFiles" class="flex flex-wrap items-center gap-2">
            <span class="text-xs font-medium text-ink">{{ filesCount(row.files_count) }}</span>
            <AppBadge :variant="row.subscribed ? 'success' : 'neutral'">{{ row.subscribed ? t('مفتوحة كلها', 'All open') : t('المجاني فقط', 'Free ones only') }}</AppBadge>
        </span>
        <span v-else class="text-xs text-ink-secondary">
            <span v-if="row.curriculum_id" class="underline underline-offset-4">{{ t('عرض الدروس', 'See lessons') }}</span>
            <template v-else>{{ t('لا ملفات بعد', 'No files yet') }}</template>
        </span>
    </component>
</template>
