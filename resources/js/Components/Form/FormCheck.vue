<script setup>
// A yes or no question in a row of its own
const on = defineModel({ type: Boolean, default: false });
defineProps({
    label: { type: String, required: true },
    hint: { type: String, default: '' },
    disabled: { type: Boolean, default: false },
});
</script>

<template>
    <label class="flex items-start gap-3 min-h-[44px] px-3.5 py-2.5 rounded-[5px] border border-border bg-surface text-sm text-ink transition-colors hover:border-border-strong has-[:checked]:border-primary/50 has-[:checked]:bg-primary-soft cursor-pointer">
        <input v-model="on" type="checkbox" :disabled="disabled" class="mt-0.5 w-5 h-5 shrink-0 accent-primary cursor-pointer" />
        <span class="min-w-0 leading-6">
            {{ label }}
            <span v-if="hint" class="block text-xs text-ink-secondary leading-relaxed">{{ hint }}</span>
        </span>
    </label>
</template>
