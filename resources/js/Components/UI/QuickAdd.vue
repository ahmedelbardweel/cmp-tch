<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import { KINDS, quickAdd, watchAddOptions } from '../../utils/quickAdd';
import AppButton from './AppButton.vue';

// The small window behind every «+ add» option
const { t, locale } = useNames();
const input = ref(null);
const form = useForm({ name: '', choice: '' });
const kind = computed(() => KINDS[quickAdd.value?.kind]);
const texts = computed(() => kind.value?.[locale.value === 'ar' ? 'ar' : 'en'] || []);
const choices = computed(() => quickAdd.value?.choices);
const ready = computed(() => form.name.trim() && (!choices.value || form.choice));
const fieldClass =
    'w-full min-h-[44px] rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink placeholder:text-ink-muted focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/15';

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
    nextTick(() => input.value?.focus());
});

let stop;
onMounted(() => { stop = watchAddOptions((href) => router.visit(href)); });
onUnmounted(() => { stop(); quickAdd.value = null; });
</script>

<template>
    <Teleport to="body">
        <div v-if="quickAdd" class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-black/50" @mousedown.self="close" @keydown.esc="close">
            <form role="dialog" aria-modal="true" aria-labelledby="quick-add-title" class="w-full max-w-md max-h-full overflow-y-auto p-5 space-y-4 rounded-[5px] border border-border bg-surface" @submit.prevent="submit">
                <h2 id="quick-add-title" class="text-base font-bold text-ink">{{ texts[0] }}</h2>

                <label v-if="choices" class="block space-y-1.5">
                    <span class="block text-sm font-medium text-ink">{{ choices.label }}</span>
                    <select v-model="form.choice" :class="fieldClass">
                        <option value="" disabled>{{ t('اختر', 'Choose') }}</option>
                        <option v-for="row in choices.options" :key="row.id" :value="row.id">{{ row.label }}</option>
                    </select>
                </label>

                <label class="block space-y-1.5">
                    <span class="block text-sm font-medium text-ink">{{ texts[1] }}</span>
                    <input ref="input" v-model="form.name" type="text" maxlength="100" autocomplete="off" :placeholder="texts[2]" :class="fieldClass" />
                </label>

                <div v-if="quickAdd.names.length" class="space-y-2">
                    <p class="text-xs text-ink-secondary">{{ t('أو اختر من الموجود:', 'Or pick an existing one:') }}</p>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="name in quickAdd.names"
                            :key="name"
                            type="button"
                            :aria-pressed="form.name === name"
                            :class="['min-h-[40px] sm:min-h-[34px] px-3 text-xs rounded-[5px] border transition-colors cursor-pointer', form.name === name ? 'border-primary bg-primary-soft text-primary-dark font-semibold' : 'border-border text-ink hover:border-primary']"
                            @click="form.name = name"
                        >{{ name }}</button>
                    </div>
                </div>

                <p v-if="form.hasErrors" role="alert" class="text-sm text-danger">{{ Object.values(form.errors)[0] }}</p>

                <div class="flex gap-2">
                    <AppButton type="submit" :disabled="!ready || form.processing">{{ t('حفظ واختيار', 'Save and choose') }}</AppButton>
                    <AppButton variant="secondary" @click="close">{{ t('إلغاء', 'Cancel') }}</AppButton>
                </div>
            </form>
        </div>
    </Teleport>
</template>
