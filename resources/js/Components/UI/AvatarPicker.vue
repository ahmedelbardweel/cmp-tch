<script setup>
import { computed, onUnmounted, ref, watch } from 'vue';
import { Camera, LoaderCircle } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import PhotoButton from './PhotoButton.vue';
import PhotoEditor from './PhotoEditor.vue';
import UserAvatar from './UserAvatar.vue';

// The person's photo with a camera on it: pressing it adds, changes or deletes. The page decides when to send it.
const props = defineProps({
    src: { type: String, default: null },
    name: { type: String, default: '' },
    hint: { type: String, default: '' },
    error: { type: String, default: '' },
    busy: { type: Boolean, default: false },
    size: { type: String, default: 'w-24 h-24 text-3xl' },
});
const emit = defineEmits(['choose', 'remove']);

const { t } = useNames();
const picked = ref(null);
const unreadable = ref(false);
// The new photo shows at once, while it is being sent
const sending = ref('');
const forget = () => {
    if (sending.value) URL.revokeObjectURL(sending.value);
    sending.value = '';
};
watch(() => props.busy, (busy) => { if (!busy) forget(); });
onUnmounted(forget);
const shown = computed(() => (props.busy && sending.value) || props.src);

const choose = (file) => {
    unreadable.value = false;
    picked.value = file;
};
const done = (photo) => {
    picked.value = null;
    forget();
    sending.value = URL.createObjectURL(photo);
    emit('choose', photo);
};
const fail = () => {
    picked.value = null;
    unreadable.value = true;
};
</script>

<template>
    <div class="space-y-2">
        <div class="flex items-center gap-4">
            <PhotoButton
                :src="src"
                round
                :busy="busy"
                :label="src ? t('تعديل الصورة', 'Edit photo') : t('إضافة صورة', 'Add a photo')"
                class="group relative shrink-0 rounded-full cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 focus-visible:ring-offset-2 focus-visible:ring-offset-surface"
                @choose="choose"
                @remove="emit('remove')"
            >
                <UserAvatar :src="shown" :name="name" :size="`${size} border border-border transition-opacity group-hover:opacity-85`" />
                <span v-if="busy" class="absolute inset-0 rounded-full bg-[#141919]/50 text-white flex items-center justify-center"><LoaderCircle class="w-6 h-6 animate-spin" :stroke-width="1.75" aria-hidden="true" /></span>
                <span v-else class="absolute -bottom-1 -end-1 sm:bottom-0 sm:end-0 w-8 h-8 sm:w-9 sm:h-9 rounded-full border-2 border-surface bg-accent text-on-accent flex items-center justify-center transition-colors group-hover:bg-accent-hover"><Camera class="w-4 h-4" :stroke-width="1.75" aria-hidden="true" /></span>
            </PhotoButton>
            <div v-if="$slots.default || hint" class="min-w-0 space-y-1.5">
                <slot />
                <p v-if="hint" class="text-sm text-ink-secondary leading-relaxed">{{ hint }}</p>
            </div>
        </div>
        <p v-if="unreadable || error" role="alert" class="text-xs text-danger">{{ unreadable ? t('تعذر فتح هذه الصورة. اختر صورة JPG أو PNG.', 'This image could not be opened. Choose a JPG or PNG.') : error }}</p>
        <PhotoEditor v-if="picked" :file="picked" @done="done" @close="picked = null" @unreadable="fail" />
    </div>
</template>
