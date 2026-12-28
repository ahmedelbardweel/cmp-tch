<script setup>
import AddOption from './AddOption.vue';

defineProps({
    modelValue: {
        type: [String, Number],
        default: '',
    },
    label: {
        type: String,
        default: '',
    },
    options: {
        type: Array,
        default: () => [],
    },
    placeholder: {
        type: String,
        default: 'اختر...',
    },
    error: {
        type: String,
        default: '',
    },
    // Kind of the «+ add» option (see utils/quickAdd.js); the new item is chosen when it is saved
    add: {
        type: String,
        default: '',
    },
    disabled: {
        type: Boolean,
        default: false,
    },
});

defineEmits(['update:modelValue']);
</script>

<template>
    <div class="space-y-1.5">
        <label v-if="label" class="block text-sm font-medium text-ink">
            {{ label }}
        </label>

        <select
            :value="modelValue"
            :disabled="disabled"
            @change="$emit('update:modelValue', $event.target.value)"
            :class="[
                'w-full rounded-[5px] border bg-surface px-3.5 py-2 text-[16px] text-ink transition-colors duration-150 focus:outline-none focus:ring-2 disabled:bg-surface-subtle',
                error
                    ? 'border-danger focus:border-danger focus:ring-danger/15'
                    : 'border-border hover:border-border-strong focus:border-primary focus:ring-primary/15',
            ]"
        >
            <AddOption v-if="add" :kind="add" @added="$emit('update:modelValue', String($event))" />
            <option v-if="placeholder" value="" disabled>{{ placeholder }}</option>
            <option v-for="opt in options" :key="opt.value" :value="opt.value">
                {{ opt.label }}
            </option>
        </select>

        <p v-if="error" class="text-xs text-danger">{{ error }}</p>
    </div>
</template>
