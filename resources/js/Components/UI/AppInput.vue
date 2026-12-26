<script setup>
defineProps({
    modelValue: {
        type: [String, Number],
        default: '',
    },
    label: {
        type: String,
        default: '',
    },
    type: {
        type: String,
        default: 'text',
    },
    placeholder: {
        type: String,
        default: '',
    },
    hint: {
        type: String,
        default: '',
    },
    error: {
        type: String,
        default: '',
    },
    required: {
        type: Boolean,
        default: false,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    id: {
        type: String,
        default: undefined,
    },
    dir: {
        type: String,
        default: undefined,
    },
    inputmode: {
        type: String,
        default: undefined,
    },
    autocomplete: {
        type: String,
        default: undefined,
    },
});

defineEmits(['update:modelValue']);
</script>

<template>
    <div class="space-y-1.5">
        <label v-if="label" :for="id" class="block text-sm font-medium text-ink">
            {{ label }}
            <span v-if="required" class="text-accent">*</span>
        </label>

        <input
            :id="id"
            :type="type"
            :dir="dir"
            :inputmode="inputmode"
            :autocomplete="autocomplete"
            :value="modelValue"
            :placeholder="placeholder"
            :required="required"
            :disabled="disabled"
            @input="$emit('update:modelValue', $event.target.value)"
            :class="[
                'w-full rounded-[5px] border bg-surface px-3.5 py-2 text-[16px] text-ink placeholder:text-ink-muted transition-colors duration-150 focus:outline-none focus:ring-2 disabled:bg-surface-subtle disabled:text-ink-muted',
                error
                    ? 'border-danger focus:border-danger focus:ring-danger/15'
                    : 'border-border hover:border-border-strong focus:border-primary focus:ring-primary/15',
            ]"
        />

        <p v-if="error" class="text-xs text-danger">{{ error }}</p>
        <p v-else-if="hint" class="text-xs text-ink-muted">{{ hint }}</p>
    </div>
</template>
