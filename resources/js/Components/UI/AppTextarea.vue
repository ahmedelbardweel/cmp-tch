<script setup>
import { useId } from 'vue';

const uid = useId();
defineProps({
    modelValue: {
        type: String,
        default: '',
    },
    label: {
        type: String,
        default: '',
    },
    placeholder: {
        type: String,
        default: '',
    },
    rows: {
        type: Number,
        default: 3,
    },
    error: {
        type: String,
        default: '',
    },
    id: {
        type: String,
        default: undefined,
    },
    required: {
        type: Boolean,
        default: false,
    },
    hint: {
        type: String,
        default: '',
    },
    dir: {
        type: String,
        default: undefined,
    },
});

defineEmits(['update:modelValue']);
</script>

<template>
    <div class="space-y-1.5">
        <label v-if="label" :for="id || uid" class="block text-sm font-medium text-ink">
            {{ label }}
            <span v-if="required" class="text-accent">*</span>
        </label>

        <textarea
            :id="id || uid"
            :rows="rows"
            :required="required"
            :aria-invalid="error ? 'true' : undefined"
            :dir="dir"
            :value="modelValue"
            :placeholder="placeholder"
            @input="$emit('update:modelValue', $event.target.value)"
            :class="[
                'w-full rounded-[5px] border bg-surface px-3.5 py-2 text-[16px] text-ink placeholder:text-ink-muted transition-colors duration-150 focus:outline-none focus:ring-2',
                error
                    ? 'border-danger focus:border-danger focus:ring-danger/15'
                    : 'border-border hover:border-border-strong focus:border-primary focus:ring-primary/15',
            ]"
        />

        <p v-if="error" class="text-xs text-danger">{{ error }}</p>
        <p v-else-if="hint" class="text-xs text-ink-muted">{{ hint }}</p>
    </div>
</template>
