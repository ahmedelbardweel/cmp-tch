<script setup>
import { ref } from 'vue';
import { ArrowDown, ArrowUp, Eye, EyeOff, GripVertical, Star } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import FormCard from '../Form/FormCard.vue';
import FileTypeIcon from './FileTypeIcon.vue';

// The teacher orders the services of a subject and hides what is not needed. Saved for every subject.
const props = defineProps({
    types: { type: Array, required: true },
    hidden: { type: Array, required: true },
    // Starred services stay first on the page whatever their place here
    starred: { type: Array, default: () => [] },
    busy: { type: Boolean, default: false },
    canReset: { type: Boolean, default: false },
});
const emit = defineEmits(['save', 'reset', 'cancel']);

const { t, you, nameOf } = useNames();
const rows = ref([...props.types]);
const off = ref([...props.hidden]);

const move = (from, to) => {
    if (to < 0 || to >= rows.value.length || from === to) return;
    const [row] = rows.value.splice(from, 1);
    rows.value.splice(to, 0, row);
};
const toggle = (id) => { off.value = off.value.includes(id) ? off.value.filter((x) => x !== id) : [...off.value, id]; };

// With a mouse a row can also be dragged; the arrows work everywhere
const dragged = ref(null);
const over = (index) => {
    if (dragged.value === null || dragged.value === index) return;
    move(dragged.value, index);
    dragged.value = index;
};
const tool = 'shrink-0 w-10 h-10 inline-flex items-center justify-center rounded-[5px] border border-border bg-surface text-ink hover:border-primary disabled:opacity-35 disabled:hover:border-border cursor-pointer disabled:cursor-default focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30';
</script>

<template>
    <FormCard
        data-tour="arranger"
        :title="t('ترتيب وإخفاء الخدمات', 'Arrange and hide services')"
        :note="you('حرّك الخدمة بالأسهم، واضغط العين لإخفائها.', 'حرّكي الخدمة بالأسهم، واضغطي العين لإخفائها.', 'Move a service with the arrows, or press the eye to hide it.')"
        :busy="busy"
        @submit="emit('save', { ids: rows.map((row) => row.id), hidden: off })"
        @cancel="emit('cancel')"
    >
        <ul class="py-4 space-y-2">
            <li
                v-for="(row, i) in rows"
                :key="row.id"
                draggable="true"
                :class="['p-2 flex items-center gap-2 sm:gap-3 rounded-[5px] border bg-surface', dragged === i ? 'border-primary' : 'border-border']"
                @dragstart="dragged = i"
                @dragenter.prevent="over(i)"
                @dragover.prevent
                @drop.prevent
                @dragend="dragged = null"
            >
                <GripVertical class="hidden sm:block shrink-0 w-4 h-4 text-ink-muted cursor-grab" :stroke-width="1.75" aria-hidden="true" />
                <FileTypeIcon :slug="row.slug" :class="['max-[379px]:hidden', off.includes(row.id) ? 'opacity-40' : '']" />
                <span :class="['flex-1 min-w-0 text-sm font-semibold leading-relaxed break-words', off.includes(row.id) ? 'text-ink-muted line-through' : 'text-ink']">
                    {{ nameOf(row) }}
                    <Star v-if="starred.includes(row.id)" class="inline-block w-3.5 h-3.5 ms-1 fill-accent text-accent" :stroke-width="1.75" role="img" :aria-label="t('في الأعلى', 'At the top')" />
                </span>
                <button type="button" :class="tool" :disabled="i === 0" :aria-label="t(`رفع ${nameOf(row)}`, `Move ${nameOf(row)} up`)" @click="move(i, i - 1)"><ArrowUp class="w-4 h-4" :stroke-width="1.75" aria-hidden="true" /></button>
                <button type="button" :class="tool" :disabled="i === rows.length - 1" :aria-label="t(`إنزال ${nameOf(row)}`, `Move ${nameOf(row)} down`)" @click="move(i, i + 1)"><ArrowDown class="w-4 h-4" :stroke-width="1.75" aria-hidden="true" /></button>
                <button
                    type="button"
                    :class="[tool, off.includes(row.id) ? '!text-ink-muted' : '']"
                    :aria-pressed="off.includes(row.id)"
                    :aria-label="off.includes(row.id) ? t(`إظهار ${nameOf(row)}`, `Show ${nameOf(row)}`) : t(`إخفاء ${nameOf(row)}`, `Hide ${nameOf(row)}`)"
                    :title="off.includes(row.id) ? t('إظهار', 'Show') : t('إخفاء', 'Hide')"
                    @click="toggle(row.id)"
                ><component :is="off.includes(row.id) ? EyeOff : Eye" class="w-4 h-4" :stroke-width="1.75" aria-hidden="true" /></button>
            </li>
        </ul>
        <template v-if="canReset" #more>
            <button type="button" class="min-h-[44px] px-2 text-sm font-medium text-ink-secondary hover:text-ink cursor-pointer" @click="emit('reset')">{{ t('إرجاع الترتيب الأصلي', 'Reset') }}</button>
        </template>
    </FormCard>
</template>
