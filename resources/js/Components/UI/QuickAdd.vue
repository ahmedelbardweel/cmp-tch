<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import { KINDS, quickAdd, watchAddOptions } from '../../utils/quickAdd';
import FormCard from '../Form/FormCard.vue';
import FormSection from '../Form/FormSection.vue';
import AppInput from './AppInput.vue';
import AppSelect from './AppSelect.vue';

// The small window behind every «+ add» option
const { t, locale } = useNames();
const root = ref(null);
const form = useForm({ name: '', choice: '' });
const kind = computed(() => KINDS[quickAdd.value?.kind]);
const texts = computed(() => kind.value?.[locale.value === 'ar' ? 'ar' : 'en'] || []);
const choices = computed(() => quickAdd.value?.choices);
const ready = computed(() => form.name.trim() && (!choices.value || form.choice));
const close = () => {
    const select = quickAdd.value?.select;
    quickAdd.value = null;
    nextTick(() => select?.focus());
};

const submit = () => {
    if (!ready.value || form.processing) return;
    const { extra, added } = quickAdd.value;
    form.transform(() => ({
        name_en: null,
        ...kind.value.extra,
        ...extra,
        ...(choices.value ? { [choices.value.field]: form.choice } : {}),
        [kind.value.field]: form.name.trim(),
    })).post(kind.value.url, {
        preserveScroll: true,
        onSuccess: (page) => {
            const id = page.props.flash?.added;
            if (!id) return;
            added(id);
            close();
        },
    });
};

watch(quickAdd, (now) => {
    if (!now) return;
    // Not reset(): after a save it would bring the saved name back
    form.name = '';
    form.choice = now.choices?.options.length === 1 ? now.choices.options[0].id : '';
    form.clearErrors();
    nextTick(() => root.value?.$el.querySelector('input')?.focus());
});

let stop;
onMounted(() => { stop = watchAddOptions((href) => router.visit(href)); });
onUnmounted(() => { stop(); quickAdd.value = null; });
</script>

<template>
    <Teleport to="body"><Transition name="leave">
        <div v-if="quickAdd" class="fade-in fixed inset-0 z-[60] flex items-center justify-center p-4 bg-black/50" @mousedown.self="close" @keydown.esc="close">
            <FormCard
                inline
                ref="root"
                role="dialog"
                aria-modal="true"
                :aria-label="texts[0]"
                class="sheet window-in w-full max-w-md max-h-full overflow-y-auto"
                :title="texts[0]"
                :submit="t('حفظ واختيار', 'Save and choose')"
                :busy="form.processing"
                :disabled="!ready"
                :error="Object.values(form.errors)[0]"
                @submit="submit"
                @cancel="close"
            >
                <FormSection>
                    <AppSelect v-if="choices" v-model="form.choice" class="wide" :label="choices.label">
                        <option value="" disabled>{{ t('اختر', 'Choose') }}</option>
                        <option v-for="row in choices.options" :key="row.id" :value="row.id">{{ row.label }}</option>
                    </AppSelect>
                    <AppInput v-model="form.name" class="wide" maxlength="100" autocomplete="off" :label="texts[1]" :placeholder="texts[2]" />
                    <div v-if="quickAdd.names.length" class="wide space-y-2">
                        <p class="text-xs text-ink-secondary">{{ t('أو اختر من الموجود:', 'Or pick an existing one:') }}</p>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="name in quickAdd.names"
                                :key="name"
                                type="button"
                                :aria-pressed="form.name === name"
                                :class="['min-h-[40px] px-3.5 text-sm rounded-full border transition-colors cursor-pointer', form.name === name ? 'border-primary bg-primary text-white font-medium' : 'border-border text-ink-secondary hover:border-primary hover:text-ink']"
                                @click="form.name = name"
                            >{{ name }}</button>
                        </div>
                    </div>
                </FormSection>
            </FormCard>
        </div>
    </Transition></Teleport>
</template>
