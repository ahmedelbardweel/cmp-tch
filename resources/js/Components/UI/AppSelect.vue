<script setup>
import { useId, useSlots } from 'vue';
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
    required: {
        type: Boolean,
        default: false,
    },
    hint: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['update:modelValue']);
const slots = useSlots();
const uid = useId();
// Options written by the page keep the type of their value, such as a number
const pick = (event) => {
    const option = event.target.selectedOptions[0];
    emit('update:modelValue', slots.default ? (option?._value ?? event.target.value) : event.target.value);
};
</script>

<template>
    <div class="space-y-1.5">
        <label v-if="label" :for="uid" class="block text-sm font-medium text-ink">
            {{ label }}
            <span v-if="required" class="text-accent">*</span>
        </label>

        <select
            :value="modelValue"
            :disabled="disabled"
            :required="required"
            :id="uid"
            @change="pick"
            :aria-invalid="error ? 'true' : undefined"
            class="field w-full"
        >
            <AddOption v-if="add" :kind="add" @added="$emit('update:modelValue', String($event))" />
            <slot>
            <option v-if="placeholder && !options.some((opt) => opt.value === '')" value="" disabled>{{ placeholder }}</option>
            <option v-for="opt in options" :key="opt.value" :value="opt.value">
                {{ opt.label }}
            </option>
            </slot>
        </select>

        <p v-if="error" class="text-xs text-danger">{{ error }}</p>
        <p v-else-if="hint" class="text-xs text-ink-muted">{{ hint }}</p>
    </div>
</template>
