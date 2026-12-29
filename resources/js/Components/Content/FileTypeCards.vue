<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import { groupTypes } from '../../utils/fileTypeGroups';
import CardArrow from '../UI/CardArrow.vue';
import FileTypeIcon from './FileTypeIcon.vue';

// The services of a subject as grouped cards. Used in the teacher and staff subject pages.
const props = defineProps({
    types: { type: Array, required: true },
    files: { type: Array, required: true },
    url: { type: Function, required: true },
});

const { locale, t, nameOf, filesCount } = useNames();
const groups = computed(() => groupTypes(props.types, locale.value));
const count = (type) => props.files.filter((f) => f.content_type_id === type.id).length;
</script>

<template>
    <section v-for="group in groups" data-tour="types" :key="group.key" class="space-y-3">
        <h2 v-if="groups.length > 1" class="text-base font-bold text-ink">{{ group.name }}</h2>
        <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3">
            <Link
                v-for="type in group.types"
                :key="type.id"
                :href="url(type)"
                :class="['group card-link relative p-3.5 flex max-sm:flex-col sm:items-center gap-3 rounded-[5px] border focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30', count(type) ? 'border-border bg-surface' : 'border-dashed border-border-strong']"
            >
                <FileTypeIcon :slug="type.slug" />
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-bold text-ink leading-relaxed">{{ nameOf(type) }}</span>
                    <span class="block text-xs text-ink-secondary mt-0.5">{{ count(type) ? filesCount(count(type)) : t('بلا محتوى بعد', 'Empty') }}</span>
                </span>
                <CardArrow class="max-sm:absolute max-sm:top-3.5 max-sm:end-3.5" />
            </Link>
        </div>
    </section>
</template>
