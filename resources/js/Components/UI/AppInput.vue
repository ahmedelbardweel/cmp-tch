<script setup>
import { computed, ref, useId } from 'vue';
import { Eye, EyeOff } from 'lucide-vue-next';
import { useLocale } from '../../composables/useLocale';

const props = defineProps({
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

// The class goes to the whole field; step, min, maxlength and the like go to the input itself
defineOptions({ inheritAttrs: false });
const uid = useId();
const { locale } = useLocale();
const isPassword = computed(() => props.type === 'password');
const revealed = ref(false);
</script>

<template>
    <div :class="['space-y-1.5 min-w-0', $attrs.class]">
        <label v-if="label" :for="id || uid" class="block text-sm font-medium text-ink">
            {{ label }}
            <span v-if="required" class="text-accent">*</span>
        </label>

        <div class="relative" :dir="dir">
        <input
            v-bind="{ ...$attrs, class: undefined }"
            :id="id || uid"
            :type="isPassword && revealed ? 'text' : type"
            :dir="dir"
            :inputmode="inputmode"
            :autocomplete="autocomplete"
            :value="modelValue"
            :placeholder="placeholder"
            :required="required"
            :disabled="disabled"
            @input="$emit('update:modelValue', $event.target.value)"
            :aria-invalid="error ? 'true' : undefined"
            :class="[
                isPassword ? 'pe-11' : '',
                'w-full min-h-[44px] rounded-[5px] border bg-surface px-3.5 py-2 text-[16px] text-ink placeholder:text-ink-muted transition-colors duration-150 focus:outline-none focus:ring-2 disabled:bg-surface-subtle disabled:text-ink-muted',
                error
                    ? 'border-danger focus:border-danger focus:ring-danger/15'
                    : 'border-border hover:border-border-strong focus:border-primary focus:ring-primary/15',
            ]"
        />
        <button
            v-if="isPassword"
            type="button"
            :aria-pressed="revealed"
            :aria-label="revealed ? (locale === 'ar' ? 'إخفاء كلمة المرور' : 'Hide password') : (locale === 'ar' ? 'إظهار كلمة المرور' : 'Show password')"
            class="absolute inset-y-0 end-0 w-11 inline-flex items-center justify-center rounded-[5px] text-ink-muted hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/20 cursor-pointer"
            @click="revealed = !revealed"
        >
            <EyeOff v-if="revealed" class="w-4 h-4" :stroke-width="1.75" />
            <Eye v-else class="w-4 h-4" :stroke-width="1.75" />
        </button>
        </div>

        <p v-if="error" class="text-xs text-danger">{{ error }}</p>
        <p v-else-if="hint" class="text-xs text-ink-muted">{{ hint }}</p>
    </div>
</template>
