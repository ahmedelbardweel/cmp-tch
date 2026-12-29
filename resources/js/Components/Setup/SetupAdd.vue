<script setup>
import { useForm } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppButton from '../UI/AppButton.vue';

// One field and a button that add a name to a list, then wait for the next one
const props = defineProps({
    url: { type: String, required: true },
    label: { type: String, required: true },
    placeholder: { type: String, default: '' },
    data: { type: Object, default: () => ({}) },
});

const { t } = useNames();
const form = useForm({ name_ar: '' });
const add = () => {
    if (!form.name_ar.trim() || form.processing) return;
    form.transform((values) => ({ ...props.data, ...values })).post(props.url, { preserveScroll: true, onSuccess: () => form.reset() });
};
</script>

<template>
    <form class="space-y-1.5" @submit.prevent="add">
        <div class="flex gap-2">
            <input
                v-model="form.name_ar"
                type="text"
                dir="auto"
                :aria-label="label"
                :placeholder="placeholder"
                :aria-invalid="form.errors.name_ar ? 'true' : undefined"
                class="flex-1 min-w-0 min-h-[44px] rounded-[5px] border border-border bg-surface px-3.5 text-[16px] text-ink placeholder:text-ink-muted hover:border-border-strong focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/15 transition-colors"
            />
            <AppButton type="submit" variant="secondary" class="min-h-[44px] shrink-0" :disabled="form.processing">{{ form.processing ? t('جارٍ الإضافة...', 'Adding...') : `+ ${label}` }}</AppButton>
        </div>
        <p v-for="message in form.errors" :key="message" role="alert" class="text-xs text-danger">{{ message }}</p>
    </form>
</template>
