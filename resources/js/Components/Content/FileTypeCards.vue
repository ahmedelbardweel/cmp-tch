<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { Star } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import CardMenu from './CardMenu.vue';
import FileTypeIcon from './FileTypeIcon.vue';

// The services of a subject as cards, with the number of files on the icon.
// Used in the teacher and staff subject pages. With `starred`, a star lifts a service to the top.
const props = defineProps({
    types: { type: Array, required: true },
    files: { type: Array, required: true },
    url: { type: Function, required: true },
    starred: { type: Array, default: null },
});
const emit = defineEmits(['star']);

const page = usePage();
const { t, nameOf, filesCount } = useNames();
const count = (type) => props.files.filter((f) => f.content_type_id === type.id).length;
const isStarred = (type) => props.starred?.includes(type.id);
</script>

<template>
    <div data-tour="types" class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3">
        <article
            v-for="type in types"
            :key="type.id"
            :class="['card-link relative min-w-0 px-3 pt-5 pb-4 flex flex-col items-center gap-3 text-center rounded-ctl border', count(type) ? 'border-border bg-surface' : 'border-dashed border-border-strong']"
        >
            <span class="relative">
                <FileTypeIcon :slug="type.slug" />
                <span
                    v-if="count(type)"
                    class="absolute -top-2.5 -end-3 min-w-6 h-6 px-1.5 rounded-full inline-flex items-center justify-center bg-logo text-on-accent text-xs font-bold tabular-nums ring-2 ring-surface"
                    aria-hidden="true"
                >{{ count(type) }}</span>
            </span>
            <!-- The whole card opens the service -->
            <Link :href="url(type)" class="text-sm font-bold text-ink leading-relaxed break-words max-w-full after:absolute after:inset-0 after:rounded-ctl focus:outline-none focus-visible:after:ring-2 focus-visible:after:ring-primary/30">
                {{ nameOf(type) }}
                <span v-if="count(type)" class="sr-only">{{ filesCount(count(type)) }}</span>
                <span v-else class="block text-xs font-normal text-ink-secondary">{{ t('بلا محتوى بعد', 'Empty') }}</span>
            </Link>
            <CardMenu kind="service" :id="type.id" :curriculum-id="page.props.curriculum?.id" :name="nameOf(type)" class="absolute top-1 end-1" />
            <button
                v-if="starred"
                type="button"
                data-tour="star"
                :aria-pressed="isStarred(type)"
                :aria-label="isStarred(type) ? t(`إزالة ${nameOf(type)} من الأعلى`, `Unpin ${nameOf(type)}`) : t(`رفع ${nameOf(type)} إلى الأعلى`, `Move ${nameOf(type)} to the top`)"
                :title="isStarred(type) ? t('إزالة من الأعلى', 'Unpin') : t('رفع إلى الأعلى', 'Move to the top')"
                class="absolute z-10 top-1 start-1 w-10 h-10 inline-flex items-center justify-center rounded-full cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
                @click="emit('star', type)"
            >
                <Star :class="['w-[18px] h-[18px] transition-colors', isStarred(type) ? 'fill-accent text-accent' : 'text-ink-muted hover:text-accent']" :stroke-width="1.75" aria-hidden="true" />
            </button>
        </article>
    </div>
</template>
