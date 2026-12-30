<script setup>
import { computed } from 'vue';
import { ChevronDown } from 'lucide-vue-next';
import { sectionsOf } from '../../utils/sections';
import { useNames } from '../../composables/useNames';

// The files of one service. Files with a section are under its name, in a fold with a number.
const props = defineProps({
    files: { type: Array, required: true },
    grid: { type: String, default: 'grid grid-cols-2 xl:grid-cols-3 gap-3' },
});

const { filesCount } = useNames();
const parts = computed(() => sectionsOf(props.files));
</script>

<template>
    <div class="space-y-3">
        <div v-if="parts.loose.length" :class="grid">
            <slot v-for="file in parts.loose" :key="file.id" :file="file" />
        </div>
        <details
            v-for="(section, i) in parts.named"
            :key="section.name"
            data-tour="section"
            class="group/section rounded-[5px] border border-border bg-surface"
            :open="i === 0"
        >
            <summary class="min-h-[56px] px-3.5 sm:px-4 py-2.5 flex items-center gap-3 cursor-pointer list-none rounded-[5px] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30 [&::-webkit-details-marker]:hidden">
                <span class="shrink-0 w-8 h-8 rounded-[5px] inline-flex items-center justify-center bg-primary text-white text-sm font-bold tabular-nums" aria-hidden="true">{{ i + 1 }}</span>
                <h2 class="flex-1 min-w-0 text-sm sm:text-base font-bold text-ink leading-relaxed break-words">{{ section.name }}</h2>
                <span class="shrink-0 text-xs font-medium text-ink-secondary">{{ filesCount(section.files.length) }}</span>
                <ChevronDown class="shrink-0 w-4 h-4 text-ink-muted transition-transform group-open/section:rotate-180" :stroke-width="1.75" aria-hidden="true" />
            </summary>
            <div class="p-3.5 sm:p-4 border-t border-border-subtle bg-canvas rounded-b-[5px] space-y-3">
                <slot name="actions" :section="section" />
                <div :class="grid">
                    <slot v-for="file in section.files" :key="file.id" :file="file" />
                </div>
            </div>
        </details>
    </div>
</template>
