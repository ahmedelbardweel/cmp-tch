<script setup>
// The label, hint and error around a control that is not a plain input
defineProps({
    label: { type: String, default: '' },
    hint: { type: String, default: '' },
    error: { type: String, default: '' },
    required: { type: Boolean, default: false },
});
</script>

<template>
    <div class="space-y-1.5 min-w-0">
        <p v-if="label" class="text-sm font-medium text-ink">{{ label }} <span v-if="required" class="text-accent">*</span></p>
        <slot />
        <p v-if="error" class="text-xs text-danger">{{ error }}</p>
        <p v-else-if="hint" class="text-xs text-ink-muted leading-relaxed">{{ hint }}</p>
    </div>
</template>
