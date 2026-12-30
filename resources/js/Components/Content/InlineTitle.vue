<script setup>
import { nextTick, onMounted, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppButton from '../UI/AppButton.vue';

// One-field form for adding or renaming a unit or a lesson.
const props = defineProps({
    url: { type: String, required: true },
    method: { type: String, default: 'post' },
    value: { type: String, default: '' },
    label: { type: String, required: true },
    placeholder: { type: String, default: '' },
    extra: { type: Object, default: () => ({}) },
    // Adding several in a row keeps the field open
    keepOpen: { type: Boolean, default: false },
});
const emit = defineEmits(['close']);

const { t } = useNames();
const input = ref(null);
const form = useForm({ title_ar: props.value });

// The new one lands at the end of the list, away from the field, so its name is confirmed here
const added = ref('');

const submit = () => {
    if (!form.title_ar.trim()) return;
    form.transform((data) => ({ ...data, ...props.extra })).submit(props.method, props.url, {
        preserveScroll: true,
        onSuccess: () => {
            if (!props.keepOpen) return emit('close');
            added.value = form.title_ar.trim();
            form.title_ar = '';
            nextTick(() => input.value?.focus());
        },
    });
};

onMounted(() => input.value?.focus());
</script>

<template>
    <form class="flex flex-col sm:flex-row sm:items-center gap-2 w-full" @submit.prevent="submit">
        <div class="flex-1 min-w-0">
            <input
                ref="input"
                v-model="form.title_ar"
                type="text"
                maxlength="200"
                :aria-label="label"
                :placeholder="placeholder || label"
                class="w-full min-h-[42px] rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink placeholder:text-ink-muted focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/15"
                @keydown.esc="emit('close')"
            />
            <p v-if="added && !form.errors.title_ar" class="text-xs text-success mt-1" role="status">{{ t(`أُضيف «${added}». اكتب التالي أو اضغط «إغلاق».`, `"${added}" was added. Type the next one or press Close.`) }}</p>
            <p v-if="form.errors.title_ar" class="text-xs text-danger mt-1">{{ form.errors.title_ar }}</p>
        </div>
        <div class="flex gap-2">
            <AppButton action="save" :loading="form.processing" type="submit" :disabled="form.processing || !form.title_ar.trim()">{{ t('حفظ', 'Save') }}</AppButton>
            <AppButton action="cancel" @click="emit('close')">{{ keepOpen ? t('إغلاق', 'Close') : t('إلغاء', 'Cancel') }}</AppButton>
        </div>
    </form>
</template>
