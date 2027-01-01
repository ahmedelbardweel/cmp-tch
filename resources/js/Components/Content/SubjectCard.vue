<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import CardMenu from './CardMenu.vue';
import FilesBadge from './FilesBadge.vue';
import GradeTile from './GradeTile.vue';
import AppBadge from '../UI/AppBadge.vue';
import CardArrow from '../UI/CardArrow.vue';

// A subject of one grade. A person looks for the grade, then the subject: the grade is the large
// number and the coloured line, the subject is the title. Without files the card is quieter.
const props = defineProps({
    row: { type: Object, required: true },
    // Without a link the subject is not set up yet
    href: { type: String, default: undefined },
});

const { t, nameOf } = useNames();
// A teacher's row names its curriculum; a staff row is the curriculum itself
const curriculum = computed(() => (props.row.curriculum_id === undefined ? props.row.id : props.row.curriculum_id));
const hasFiles = computed(() => Boolean(props.row.files_count));
</script>

<template>
    <div class="relative h-full">
    <component
        :is="href ? Link : 'div'"
        :href="href"
        :class="[
            'h-full p-4 sm:p-5 flex items-stretch gap-4 rounded-card border focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30',
            hasFiles ? 'border-border bg-surface' : 'border-dashed border-border-strong',
            href ? 'group card-link' : '',
        ]"
    >
        <GradeTile :grade="row.grade" :muted="!hasFiles" />
        <span class="flex-1 min-w-0 self-center">
            <span :class="['block text-sm font-semibold leading-normal', hasFiles ? 'text-accent' : 'text-ink-muted']">{{ nameOf(row.grade) }}</span>
            <span :class="['block mt-0.5 text-base sm:text-lg font-bold leading-snug', hasFiles ? 'text-ink' : 'text-ink-secondary']">{{ nameOf(row.subject) }}</span>
            <span v-if="row.track" class="block mt-1 text-xs sm:text-sm text-ink-secondary leading-relaxed">{{ nameOf(row.track) }}</span>
            <span v-if="$slots.default" class="flex flex-wrap gap-1.5 mt-2 empty:hidden"><slot /></span>
        </span>
        <span :class="['shrink-0 flex flex-col items-end justify-between gap-3', href && $page.props.canReport ? 'pt-8' : '']">
            <FilesBadge v-if="hasFiles" :count="row.files_count" />
            <AppBadge v-else class="whitespace-nowrap">{{ t('لا ملفات بعد', 'No files yet') }}</AppBadge>
            <CardArrow v-if="href" />
        </span>
    </component>
    <CardMenu v-if="href && curriculum" kind="subject" :id="curriculum" :name="`${nameOf(row.subject)}${t('، ', ', ')}${nameOf(row.grade)}`" class="absolute top-2 end-2" />
    </div>
</template>
