<script setup>
import { ref } from 'vue';
import { Upload } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import FormField from './FormField.vue';

// One file: the whole box chooses it and then shows its name
defineProps({
    label: { type: String, required: true },
    accept: { type: String, default: '' },
    hint: { type: String, default: '' },
    error: { type: String, default: '' },
    // Name of the file already saved
    current: { type: String, default: '' },
    required: { type: Boolean, default: false },
});
const emit = defineEmits(['choose']);
const { t } = useNames();
const name = ref('');
const pick = (event) => {
    const file = event.target.files?.[0] || null;
    name.value = file?.name || '';
    emit('choose', file);
};
</script>

<template>
    <FormField :label="label" :hint="hint" :error="error" :required="required">
        <label class="flex items-center gap-3 min-h-[44px] px-3 rounded-[5px] border border-dashed border-border-strong bg-surface hover:border-primary focus-within:border-primary focus-within:ring-2 focus-within:ring-primary/15 transition-colors cursor-pointer">
            <Upload class="w-4 h-4 shrink-0 text-ink-secondary" :stroke-width="1.75" aria-hidden="true" />
            <span :class="['min-w-0 flex-1 truncate text-sm', name || current ? 'text-ink' : 'text-ink-muted']">{{ name || current || t('اختر ملفًا من جهازك', 'Choose a file') }}</span>
            <span v-if="name || current" class="shrink-0 text-xs text-ink-secondary">{{ t('تغيير', 'Change') }}</span>
            <input type="file" :accept="accept" :aria-label="label" class="sr-only" @change="pick" />
        </label>
    </FormField>
</template>
