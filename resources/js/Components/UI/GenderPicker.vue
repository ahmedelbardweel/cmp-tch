<script setup>
import { useNames } from '../../composables/useNames';

// "معلم" or "معلمة": decides which wording of the files the person sees
defineProps({ modelValue: { type: String, default: '' }, busy: Boolean, name: { type: String, default: 'gender' } });
const emit = defineEmits(['update:modelValue']);

const { t } = useNames();
</script>

<template>
    <div class="grid grid-cols-2 gap-2.5" role="radiogroup" :aria-label="t('معلم أم معلمة؟', 'Man or woman teacher?')">
        <label
            v-for="[key, label] in [['male', t('معلم', 'Man')], ['female', t('معلمة', 'Woman')]]"
            :key="key"
            :class="['relative min-h-[44px] px-3 flex items-center justify-center rounded-[5px] border text-sm font-medium transition-colors cursor-pointer focus-within:ring-2 focus-within:ring-primary/30', modelValue === key ? 'border-primary bg-primary text-white' : 'border-border bg-surface text-ink hover:border-border-strong', busy ? 'opacity-60' : '']"
        >
            <input type="radio" class="absolute inset-0 opacity-0 cursor-pointer" :name="name" :value="key" :checked="modelValue === key" :disabled="busy" required @change="emit('update:modelValue', key)" />
            {{ label }}
        </label>
    </div>
</template>
