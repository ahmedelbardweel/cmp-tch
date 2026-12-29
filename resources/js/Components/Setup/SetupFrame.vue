<script setup>
import { Check } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import BrandLogo from '../UI/BrandLogo.vue';
import ThemeLocaleControls from '../UI/ThemeLocaleControls.vue';

// The page around first sign-in steps: logo and skip above, where the person is, and the buttons below
defineProps({
    steps: { type: Array, required: true }, // [{ key, name }]
    at: { type: Number, required: true }, // Outside the steps, such as a welcome, no progress is shown
    skippable: { type: Boolean, default: true },
    busy: { type: Boolean, default: false },
});
const emit = defineEmits(['go', 'skip']);
const { t } = useNames();
</script>

<template>
    <div class="min-h-dvh bg-canvas flex flex-col">
        <header class="bg-surface border-b border-border">
            <div class="max-w-3xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
                <BrandLogo size="sm" />
                <div class="flex items-center gap-1.5">
                    <button v-if="skippable" type="button" :disabled="busy" class="min-h-[40px] px-2.5 text-sm text-ink-secondary hover:text-ink cursor-pointer" @click="emit('skip')">{{ t('تخطي', 'Skip') }}</button>
                    <ThemeLocaleControls />
                </div>
            </div>
        </header>

        <nav v-if="steps[at]" :aria-label="t('الخطوات', 'Steps')" class="bg-surface border-b border-border">
            <div class="max-w-3xl mx-auto px-4 sm:px-6 py-3">
                <div class="sm:hidden space-y-2">
                    <p class="text-sm text-ink-secondary">{{ t(`الخطوة ${at + 1} من ${steps.length}`, `Step ${at + 1} of ${steps.length}`) }}</p>
                    <div class="h-1.5 rounded-full bg-primary-soft overflow-hidden"><div class="h-full bg-accent motion-safe:transition-all" :style="{ width: `${((at + 1) / steps.length) * 100}%` }" /></div>
                </div>
                <ol class="hidden sm:flex gap-2">
                    <li v-for="(row, n) in steps" :key="row.key" class="flex-1">
                        <button
                            type="button"
                            :disabled="n >= at"
                            :aria-current="n === at ? 'step' : undefined"
                            :class="['w-full flex items-center gap-2 text-xs text-start enabled:cursor-pointer enabled:hover:text-ink', n === at ? 'text-ink font-semibold' : 'text-ink-secondary']"
                            @click="emit('go', n)"
                        >
                            <span :class="['w-7 h-7 rounded-full inline-flex items-center justify-center shrink-0 border', n < at ? 'bg-success-soft border-success/30 text-success' : n === at ? 'bg-accent border-accent text-white' : 'border-border text-ink-muted']">
                                <Check v-if="n < at" class="w-3.5 h-3.5" :stroke-width="2.5" aria-hidden="true" />
                                <template v-else>{{ n + 1 }}</template>
                            </span>
                            {{ row.name }}
                        </button>
                    </li>
                </ol>
            </div>
        </nav>

        <main class="flex-1 w-full max-w-3xl mx-auto px-4 sm:px-6 py-6 sm:py-8"><slot /></main>

        <footer v-if="$slots.footer && steps[at]" class="sticky bottom-0 z-10 bg-surface border-t border-border">
            <div class="max-w-3xl mx-auto px-4 sm:px-6 py-3 flex items-center justify-between gap-2"><slot name="footer" /></div>
        </footer>
    </div>
</template>
