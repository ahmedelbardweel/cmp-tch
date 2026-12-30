<script setup>
import { useNames } from '../../composables/useNames';

// A Saudi mobile number with the country code beside it
defineProps({ modelValue: { type: String, default: '' }, error: { type: String, default: '' } });
const emit = defineEmits(['update:modelValue']);
const { t } = useNames();
</script>

<template>
    <div class="space-y-1.5">
        <label for="saudi-phone" class="block text-sm font-medium text-ink">
            {{ t('رقم الجوال السعودي', 'Saudi Mobile Number') }}
            <span class="text-accent">*</span>
        </label>
        <div dir="ltr" class="flex items-stretch">
            <span class="inline-flex items-center gap-1.5 px-3 min-h-[44px] rounded-s-[5px] border border-e-0 border-border bg-surface-subtle text-sm font-semibold text-ink-secondary select-none shrink-0">
                <span>🇸🇦</span>
                <span class="font-mono">+966</span>
            </span>
            <input
                id="saudi-phone"
                :value="modelValue"
                type="tel"
                inputmode="tel"
                autocomplete="tel-national"
                placeholder="501234567"
                maxlength="12"
                @input="emit('update:modelValue', $event.target.value)"
                required
                :aria-invalid="error ? 'true' : undefined"
                :class="[
                    'w-full min-h-[44px] rounded-e-[5px] border bg-surface px-3.5 py-2 text-[16px] text-ink placeholder:text-ink-muted transition-colors duration-150 focus:outline-none focus:ring-2 font-mono',
                    error
                        ? 'border-danger focus:border-danger focus:ring-danger/15'
                        : 'border-border hover:border-border-strong focus:border-primary focus:ring-primary/15',
                ]"
            />
        </div>
        <p v-if="error" class="text-xs text-danger">{{ error }}</p>
        <p v-else class="text-xs sm:text-sm text-ink-secondary leading-relaxed">
            {{ t('أدخل 9 أرقام تبدأ بـ 5 — مثال:', 'Enter 9 digits starting with 5 — e.g.') }}
            <span class="font-mono font-medium text-ink" dir="ltr">501234567</span>
        </p>
    </div>
</template>
