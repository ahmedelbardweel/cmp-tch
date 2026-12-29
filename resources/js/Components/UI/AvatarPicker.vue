<script setup>
import { ref } from 'vue';
import { useNames } from '../../composables/useNames';
import { squareImage } from '../../utils/shrinkImage';
import UserAvatar from './UserAvatar.vue';

// Shows the photo and the buttons that change it. The page decides when to send it.
defineProps({
    src: { type: String, default: null },
    name: { type: String, default: '' },
    hint: { type: String, default: '' },
    error: { type: String, default: '' },
    busy: { type: Boolean, default: false },
    size: { type: String, default: 'w-18 h-18 text-2xl' },
});
const emit = defineEmits(['choose', 'remove']);

const { t } = useNames();
const unreadable = ref(false);

const onChange = async (event) => {
    const file = event.target.files?.[0];
    event.target.value = '';
    if (!file) return;
    const photo = await squareImage(file);
    unreadable.value = !photo;
    if (photo) emit('choose', photo);
};
const button = 'inline-flex items-center justify-center min-h-[40px] px-3 text-xs font-medium rounded-[5px] transition-colors cursor-pointer';
</script>

<template>
    <div class="space-y-1.5">
        <div class="flex items-center gap-3.5">
            <UserAvatar :src="src" :name="name" :size="`${size} border border-border`" />
            <div class="min-w-0 space-y-1.5">
                <slot />
                <div class="flex flex-wrap items-center gap-1.5">
                    <label :class="[button, 'relative border border-border bg-surface text-ink hover:bg-surface-subtle focus-within:ring-2 focus-within:ring-primary/30', busy ? 'opacity-50 pointer-events-none' : '']">
                        {{ busy ? t('جارٍ الحفظ...', 'Saving...') : src ? t('تغيير الصورة', 'Change photo') : t('اختيار صورة', 'Choose a photo') }}
                        <input type="file" accept="image/*" class="sr-only" :disabled="busy" @change="onChange" />
                    </label>
                    <button v-if="src && !busy" type="button" :class="[button, 'text-ink-secondary hover:text-ink hover:bg-surface-subtle']" @click="emit('remove')">{{ t('حذف الصورة', 'Remove') }}</button>
                </div>
                <p v-if="hint" class="text-xs text-ink-secondary leading-relaxed">{{ hint }}</p>
            </div>
        </div>
        <p v-if="unreadable || error" role="alert" class="text-xs text-danger">{{ unreadable ? t('تعذر فتح هذه الصورة. اختر صورة JPG أو PNG.', 'This image could not be opened. Choose a JPG or PNG.') : error }}</p>
    </div>
</template>
