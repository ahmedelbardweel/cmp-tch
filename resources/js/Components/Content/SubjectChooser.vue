<script setup>
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Check } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import AppCard from '../UI/AppCard.vue';
import AppIcon from '../UI/AppIcon.vue';
import AppButton from '../UI/AppButton.vue';

// A teacher picks grades and subjects once; the library then opens on them.
const props = defineProps({
    stages: { type: Array, default: () => [] },
    available: { type: Array, default: () => [] },
    chosen: { type: Array, default: () => [] },
});
const emit = defineEmits(['close']);

const { t, nameOf, subjectName } = useNames();
const keyOf = (r) => `${r.grade_id}-${r.subject_id}-${r.academic_track_id || ''}`;
const picked = ref(new Map(props.chosen.map((r) => [keyOf(r), r])));

// One group per stage, with a tile for every grade and subject taught this year
const groups = computed(() =>
    props.stages
        .map((stage) => ({
            stage,
            tiles: (stage.grades || []).flatMap((grade) => props.available.filter((r) => r.grade_id === grade.id).map((row) => ({ key: keyOf(row), grade, row }))),
        }))
        .filter((g) => g.tiles.length),
);
const pickedIn = (group) => group.tiles.filter((tile) => picked.value.has(tile.key)).length;
const pickedText = computed(() => {
    const n = picked.value.size;
    if (!n) return t('لم تختر أي مادة بعد', 'Nothing chosen yet');
    if (n === 1) return t('اخترت مادة واحدة', '1 subject chosen');
    if (n === 2) return t('اخترت مادتين', '2 subjects chosen');
    return t(`اخترت ${n} ${n <= 10 ? 'مواد' : 'مادة'}`, `${n} subjects chosen`);
});

const toggle = (row) => {
    const next = new Map(picked.value);
    const key = keyOf(row);
    next.has(key) ? next.delete(key) : next.set(key, row);
    picked.value = next;
};

const form = useForm({});
const save = () =>
    form
        .transform(() => ({
            subjects: [...picked.value.values()].map((r) => ({ grade_id: r.grade_id, subject_id: r.subject_id, academic_track_id: r.academic_track_id || null })),
        }))
        .put('/library/subjects', { preserveScroll: true, onSuccess: () => emit('close') });
</script>

<template>
    <AppCard>
        <div v-if="groups.length" class="space-y-6">
            <!-- Stays in view while scrolling a long list -->
            <div class="sticky top-16 z-10 -mx-4 sm:-mx-5 -mt-4 sm:-mt-5 px-4 sm:px-5 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 bg-surface border-b border-border rounded-t-[5px]">
                <div>
                    <p class="text-sm font-medium text-ink" aria-live="polite">{{ pickedText }}</p>
                    <p v-if="form.hasErrors" class="text-xs text-danger">{{ Object.values(form.errors)[0] }}</p>
                </div>
                <div class="flex items-center gap-2 max-sm:[&>*]:flex-1 max-sm:[&_button]:w-full">
                    <AppButton :disabled="form.processing || (!picked.size && !chosen.length)" @click="save">{{ t('حفظ موادي', 'Save my subjects') }}</AppButton>
                    <slot name="cancel" />
                </div>
            </div>

            <fieldset v-for="group in groups" :key="group.stage.id" class="min-w-0">
                <legend class="w-full mb-3 flex items-center gap-2">
                    <span class="text-base font-bold text-ink">{{ nameOf(group.stage) }}</span>
                    <span v-if="pickedIn(group)" class="px-2 py-0.5 rounded-[5px] bg-primary-soft text-primary-dark text-xs font-medium">{{ t(`المختار: ${pickedIn(group)}`, `${pickedIn(group)} chosen`) }}</span>
                    <span class="flex-1 border-t border-border-subtle" aria-hidden="true" />
                </legend>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-2.5 sm:gap-3">
                    <button
                        v-for="tile in group.tiles"
                        :key="tile.key"
                        type="button"
                        :aria-pressed="picked.has(tile.key)"
                        :class="[
                            'relative min-h-[92px] p-3 flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-3 text-start rounded-[5px] border transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30',
                            picked.has(tile.key) ? 'bg-primary-soft border-primary' : 'bg-surface border-border hover:border-primary',
                        ]"
                        @click="toggle(tile.row)"
                    >
                        <span
                            :class="[
                                'w-9 h-9 sm:w-10 sm:h-10 shrink-0 rounded-[5px] inline-flex items-center justify-center transition-colors',
                                picked.has(tile.key) ? 'bg-primary text-white' : 'bg-surface-subtle text-ink-secondary',
                            ]"
                        ><AppIcon name="library" size="w-5 h-5" /></span>
                        <span class="min-w-0 sm:flex-1 sm:pe-7">
                            <span class="block text-sm font-bold text-ink">{{ nameOf(tile.grade) }}</span>
                            <span class="block text-xs text-ink-secondary leading-relaxed mt-0.5">{{ subjectName(tile.row) }}</span>
                        </span>
                        <span
                            :class="[
                                'absolute top-3 sm:top-1/2 sm:-translate-y-1/2 end-3 w-5 h-5 rounded-[5px] border inline-flex items-center justify-center',
                                picked.has(tile.key) ? 'bg-primary border-primary text-white' : 'bg-surface border-border-strong',
                            ]"
                            aria-hidden="true"
                        ><Check v-if="picked.has(tile.key)" class="w-3.5 h-3.5" :stroke-width="3" /></span>
                    </button>
                </div>
            </fieldset>
        </div>
        <p v-else class="text-sm text-ink-secondary text-center py-6">{{ t('لم تُضف مواد لهذا العام بعد. تظهر هنا بعد أن يضيفها مدير المحتوى.', 'No subjects have been added this year yet.') }}</p>
    </AppCard>
</template>
