<script setup>
import { computed, ref } from 'vue';
import { ChevronDown, CirclePlay, ClipboardCheck, Clock, FileText, Lock } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import FileFacts from '../Content/FileFacts.vue';
import { clock, sumSeconds } from '../../utils/duration';

// The lessons of one standard as teachers see them, with its tests and files at the end.
// Without a title it is the plain list of a course that has no standards.
const props = defineProps({
    title: { type: String, default: '' },
    lessons: { type: Array, required: true },
    items: { type: Array, default: () => [] },
    itemsLocked: Boolean,
    completed: { type: Object, required: true }, // Set of lesson ids
    currentId: { type: Number, default: null },
    open: Boolean,
});
defineEmits(['toggle', 'lesson', 'tick']);
const { t, titleOf } = useNames();

const done = computed(() => props.lessons.filter((l) => props.completed.has(l.id)));
const total = computed(() => sumSeconds(props.lessons, (l) => l.seconds));
const left = computed(() => total.value - sumSeconds(done.value, (l) => l.seconds));
const percent = computed(() => (props.lessons.length ? Math.round((done.value.length / props.lessons.length) * 100) : 0));

const groups = computed(() => [
    { kind: 'test', icon: ClipboardCheck, label: t('الاختبارات', 'Tests'), items: props.items.filter((i) => i.kind === 'test') },
    { kind: 'file', icon: FileText, label: t('الملفات', 'Files'), items: props.items.filter((i) => i.kind === 'file') },
].filter((g) => g.items.length));
const shown = ref('');
const shownGroup = computed(() => groups.value.find((g) => g.kind === shown.value));
</script>

<template>
    <section class="rounded-card border border-border bg-surface overflow-hidden">
        <h3 v-if="title">
            <button type="button" class="w-full px-3.5 sm:px-4 py-3 text-start space-y-2 hover:bg-surface-subtle focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/30 cursor-pointer" :aria-expanded="open" @click="$emit('toggle')">
                <span class="flex items-center gap-3">
                    <span class="flex-1 min-w-0 text-sm font-bold text-ink leading-relaxed">{{ title }}</span>
                    <ChevronDown class="w-5 h-5 shrink-0 text-ink-muted transition-transform" :class="open ? 'rotate-180' : ''" aria-hidden="true" />
                </span>
                <template v-if="lessons.length">
                    <span class="flex items-center gap-3">
                        <span class="flex-1 h-1.5 rounded-full bg-surface-subtle border border-border-subtle overflow-hidden"><span class="block h-full bg-logo transition-all duration-300" :style="{ width: `${percent}%` }" /></span>
                        <span class="text-xs font-semibold text-ink-secondary tabular-nums" dir="ltr">{{ done.length }}/{{ lessons.length }}</span>
                    </span>
                    <span class="flex flex-wrap gap-x-4 gap-y-1 text-xs font-normal text-ink-secondary">
                        <span class="inline-flex items-center gap-1.5"><CirclePlay class="w-3.5 h-3.5" aria-hidden="true" />{{ t(`الدروس: ${lessons.length}`, `Lessons: ${lessons.length}`) }}</span>
                        <span v-if="total" class="inline-flex items-center gap-1.5"><Clock class="w-3.5 h-3.5" aria-hidden="true" /><span dir="ltr" class="tabular-nums">{{ clock(total) }}</span></span>
                        <span v-if="total && left && left < total" class="text-accent font-medium">{{ t('باقي', 'Left') }} <span dir="ltr" class="tabular-nums">{{ clock(left) }}</span></span>
                    </span>
                </template>
            </button>
        </h3>

        <div v-if="open || !title" :class="title ? 'border-t border-border' : ''">
            <ol class="divide-y divide-border-subtle">
                <li v-for="(lesson, i) in lessons" :key="lesson.id" class="flex items-center gap-3 ps-3.5 sm:ps-4 transition-colors" :class="currentId === lesson.id ? 'bg-primary-soft' : 'hover:bg-surface-subtle'">
                    <Lock v-if="lesson.locked" class="w-5 h-5 p-0.5 text-ink-muted shrink-0" :aria-label="t('للمشتركين', 'Subscribers only')" />
                    <label v-else class="shrink-0 -m-2.5 p-2.5 cursor-pointer">
                        <input type="checkbox" class="block w-5 h-5 rounded-[5px] border-border accent-[#C87828] cursor-pointer" :checked="completed.has(lesson.id)" :aria-label="t(`أنهيت درس ${titleOf(lesson)}`, `Finished ${titleOf(lesson)}`)" @change="$emit('tick', lesson.id)" />
                    </label>
                    <button type="button" class="flex-1 min-w-0 min-h-[46px] pe-3.5 sm:pe-4 py-2 flex items-center gap-3 text-start focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/30 cursor-pointer" :aria-current="currentId === lesson.id ? 'true' : undefined" @click="$emit('lesson', lesson.id)">
                        <span class="flex-1 min-w-0 text-sm leading-relaxed" :class="currentId === lesson.id ? 'font-semibold text-primary-dark' : completed.has(lesson.id) ? 'text-ink-secondary' : 'font-medium text-ink'">{{ i + 1 }}. {{ titleOf(lesson) }}</span>
                        <span v-if="lesson.seconds" dir="ltr" class="shrink-0 text-xs text-ink-secondary tabular-nums">{{ clock(lesson.seconds) }}</span>
                    </button>
                </li>
            </ol>

            <div v-if="groups.length" class="p-3 space-y-2" :class="lessons.length ? 'border-t border-border' : ''">
                <div class="grid gap-2" :class="groups.length > 1 ? 'grid-cols-2' : 'grid-cols-1'">
                    <button
                        v-for="group in groups"
                        :key="group.kind"
                        type="button"
                        class="min-h-[42px] px-3 inline-flex items-center justify-center gap-2 rounded-full border text-sm font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30 cursor-pointer"
                        :class="shown === group.kind ? 'border-primary bg-primary-soft text-primary-dark' : 'border-border bg-surface text-ink hover:bg-surface-subtle'"
                        :aria-expanded="shown === group.kind"
                        @click="shown = shown === group.kind ? '' : group.kind"
                    >
                        <component :is="group.icon" class="w-4 h-4 text-accent" aria-hidden="true" />
                        {{ group.label }}
                        <ChevronDown class="w-4 h-4 text-ink-muted transition-transform" :class="shown === group.kind ? 'rotate-180' : ''" aria-hidden="true" />
                    </button>
                </div>
                <ul v-if="shownGroup" class="rounded-ctl border border-border divide-y divide-border-subtle">
                    <li v-for="item in shownGroup.items" :key="item.id">
                        <!-- A locked one goes to the plans, so it opens here and not in a new tab -->
                        <a :href="`/courses/items/${item.id}`" :target="itemsLocked ? undefined : '_blank'" rel="noopener" class="min-h-[44px] px-3 py-2 flex items-center gap-3 text-sm text-ink hover:bg-surface-subtle">
                            <component :is="itemsLocked ? Lock : shownGroup.icon" class="w-4 h-4 shrink-0" :class="itemsLocked ? 'text-ink-muted' : 'text-accent'" aria-hidden="true" />
                            <span class="min-w-0 space-y-1"><span class="block break-words">{{ item.title }}</span><FileFacts :size="item.size" :downloads="item.downloads" /></span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </section>
</template>
