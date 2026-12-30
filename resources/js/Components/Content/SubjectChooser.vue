<script setup>
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Check } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import AppCard from '../UI/AppCard.vue';
import AppIcon from '../UI/AppIcon.vue';
import AppButton from '../UI/AppButton.vue';
import AppSelect from '../UI/AppSelect.vue';

// A teacher picks grades and subjects once; the library then opens on them.
const props = defineProps({
    stages: { type: Array, default: () => [] },
    available: { type: Array, default: () => [] },
    chosen: { type: Array, default: () => [] },
    // On the first sign-in the page has its own title and buttons
    simple: { type: Boolean, default: false },
});
const emit = defineEmits(['close']);

const { t, you, nameOf, subjectName } = useNames();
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

// Filters only shorten the list. What was picked stays picked while it is out of sight.
const stageId = ref('');
const subjectId = ref('');
const inStage = computed(() => groups.value.filter((g) => !stageId.value || g.stage.id === stageId.value));
const subjects = computed(() => [...new Map(inStage.value.flatMap((g) => g.tiles.map(({ row }) => [row.subject_id, row.subject]))).values()]);
const shown = computed(() =>
    inStage.value
        .map((g) => ({ ...g, tiles: g.tiles.filter(({ row }) => !subjectId.value || row.subject_id === Number(subjectId.value)) }))
        .filter((g) => g.tiles.length),
);
const chooseStage = (id) => {
    stageId.value = id;
    if (!subjects.value.some((s) => s.id === Number(subjectId.value))) subjectId.value = '';
};
const filtered = computed(() => Boolean(stageId.value || subjectId.value));
const shownTiles = computed(() => shown.value.flatMap((g) => g.tiles));
const allShownPicked = computed(() => shownTiles.value.every((tile) => picked.value.has(tile.key)));
const toggleShown = () => {
    const next = new Map(picked.value);
    const remove = allShownPicked.value;
    shownTiles.value.forEach(({ key, row }) => (remove ? next.delete(key) : next.set(key, row)));
    picked.value = next;
};

const pickedIn = (group) => group.tiles.filter((tile) => picked.value.has(tile.key)).length;
const pickedText = computed(() => {
    const n = picked.value.size;
    if (!n) return you('لم تختر أي مادة بعد', 'لم تختاري أي مادة بعد', 'Nothing chosen yet');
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
            start: props.simple || undefined,
            subjects: [...picked.value.values()].map((r) => ({ grade_id: r.grade_id, subject_id: r.subject_id, academic_track_id: r.academic_track_id || null })),
        }))
        .put('/library/subjects', { preserveScroll: true, onSuccess: () => emit('close') });

defineExpose({ save, pickedText, count: computed(() => picked.value.size), saving: computed(() => form.processing) });
</script>

<template>
    <AppCard>
        <div v-if="groups.length" class="space-y-6">
            <p v-if="!simple" class="flex items-start gap-2.5 text-sm text-ink-secondary leading-relaxed">
                <AppIcon name="question" size="w-4 h-4" class="shrink-0 mt-1 text-primary" />
                <span>{{ you('لماذا تختار؟ لتظهر لك ملفات موادك فقط في «الرئيسية» و«موادي» بدل كل مواد الموقع. وتستطيع فتح أي مادة أخرى متى شئت.', 'لماذا تختارين؟ لتظهر لكِ ملفات موادك فقط في «الرئيسية» و«موادي» بدل كل مواد الموقع. وتستطيعين فتح أي مادة أخرى متى شئتِ.', 'Why choose? So Home and My Subjects show only the files of your subjects, not the whole site. You can still open any other subject.') }}</span>
            </p>

            <!-- Shortens the list to the stage and subject the teacher looks for -->
            <div data-tour="filter" :class="simple ? '' : 'rounded-[5px] border border-border bg-surface-subtle p-3 sm:p-4 space-y-3'">
                <div v-if="!simple">
                    <p class="text-sm font-bold text-ink">{{ you('اعرض المواد التي تدرّسها فقط', 'اعرضي المواد التي تدرّسينها فقط', 'Show only what you teach') }}</p>
                    <p class="text-xs text-ink-secondary leading-relaxed mt-0.5">{{ you('تقصّر القائمة لتجد مادتك أسرع. واختيارك لا يتغير حتى لو اختفى من القائمة.', 'تقصّر القائمة لتجدي مادتك أسرع. واختيارك لا يتغير حتى لو اختفى من القائمة.', 'This shortens the list so you find your subject faster. What you picked stays picked even when it is hidden.') }}</p>
                </div>
                <div :class="['grid grid-cols-1 gap-3 lg:items-end', simple ? '' : 'lg:grid-cols-[1fr_260px]']">
                    <div role="group" :aria-label="t('المرحلة', 'Stage')" class="space-y-1.5">
                        <p class="text-sm font-medium text-ink">{{ t('المرحلة', 'Stage') }}</p>
                        <div class="grid grid-cols-2 sm:flex gap-2">
                            <button
                                v-for="option in [{ id: '', name: t('كل المراحل', 'All stages') }, ...groups.map((g) => ({ id: g.stage.id, name: nameOf(g.stage), count: pickedIn(g) }))]"
                                :key="option.id"
                                type="button"
                                :aria-pressed="stageId === option.id"
                                :class="['min-h-[42px] px-3 rounded-[5px] border text-sm font-medium inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer', stageId === option.id ? 'bg-primary border-primary text-white' : 'bg-surface border-border text-ink hover:border-primary']"
                                @click="chooseStage(option.id)"
                            >{{ option.name }}<span v-if="option.count" class="text-xs tabular-nums" :aria-label="t('المختار', 'Chosen')">({{ option.count }})</span></button>
                        </div>
                    </div>
                    <AppSelect v-if="!simple" v-model="subjectId" :label="t('المادة', 'Subject')" placeholder="" :options="[{ value: '', label: t('كل المواد', 'All subjects') }, ...subjects.map((s) => ({ value: s.id, label: nameOf(s) }))]" />
                </div>
            </div>

            <!-- Stays in view while scrolling a long list -->
            <p v-if="simple && form.hasErrors" role="alert" class="text-xs text-danger">{{ Object.values(form.errors)[0] }}</p>
            <div v-if="!simple" class="sticky top-16 z-10 -mx-4 sm:-mx-5 px-4 sm:px-5 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 bg-surface border-y border-border">
                <div>
                    <p class="text-sm font-medium text-ink" aria-live="polite">{{ pickedText }}</p>
                    <p v-if="form.hasErrors" class="text-xs text-danger">{{ Object.values(form.errors)[0] }}</p>
                </div>
                <div class="flex items-center gap-2 max-sm:[&>*]:flex-1 max-sm:[&_button]:w-full">
                    <AppButton :disabled="form.processing || (!picked.size && !chosen.length)" @click="save">{{ t('حفظ موادي', 'Save my subjects') }}</AppButton>
                    <AppButton v-if="filtered" variant="secondary" @click="toggleShown">{{ allShownPicked ? t('إزالة الكل', 'Clear all') : t('اختيار الكل', 'Choose all') }}</AppButton>
                    <slot name="cancel" />
                </div>
            </div>

            <fieldset v-for="group in shown" :key="group.stage.id" class="min-w-0">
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
                            'relative min-h-[92px] p-3 flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-3 text-start rounded-[5px] border focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30',
                            picked.has(tile.key) ? 'bg-primary-soft border-primary cursor-pointer' : 'card-link bg-surface border-border',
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
