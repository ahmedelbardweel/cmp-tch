<script setup>
import { ref } from 'vue';
import { useNames } from '../../composables/useNames';

// A box to choose files or drop them on. Used once, or twice when the content has two versions.
defineProps({
    files: { type: Array, required: true },
    more: { type: Boolean, default: false },
});
const emit = defineEmits(['choose']);

const { t } = useNames();
const picker = ref(null);
const dragging = ref(false);
const sizeOf = (bytes) => (bytes < 1048576 ? `${Math.max(1, Math.round(bytes / 1024))} KB` : `${(bytes / 1048576).toFixed(1)} MB`);
</script>

<template>
    <div>
        <button
            type="button"
            :class="[
                'w-full h-full rounded-[5px] border border-dashed px-4 py-6 text-center transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary',
                dragging ? 'border-primary bg-primary-soft' : 'border-border-strong bg-surface-subtle hover:border-primary',
            ]"
            @click="picker.click()"
            @dragover.prevent="dragging = true"
            @dragleave="dragging = false"
            @drop.prevent="dragging = false; emit('choose', $event.dataTransfer.files)"
        >
            <template v-if="files.length">
                <span v-for="f in files" :key="f.name" class="block text-sm font-medium text-ink break-all">{{ f.name }} <span class="text-ink-muted font-normal" dir="ltr">({{ sizeOf(f.size) }})</span></span>
                <span class="block text-xs text-ink-secondary mt-1">{{ t('اضغط لاختيار ملف آخر', 'Click to choose another file') }}</span>
            </template>
            <template v-else>
                <span class="block text-sm font-semibold text-ink">{{ more ? t('إضافة ملف آخر', 'Add another file') : t('اضغط لاختيار الملف أو اسحبه هنا', 'Click to choose a file, or drop it here') }}</span>
                <span class="block text-xs text-ink-secondary mt-1">{{ t('PDF أو Word أو PowerPoint أو Excel أو صورة أو ZIP، حتى 25 ميجابايت', 'PDF, Word, PowerPoint, Excel, image or ZIP, up to 25 MB') }}</span>
            </template>
        </button>
        <input ref="picker" type="file" multiple class="hidden" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.png,.jpg,.jpeg" @change="emit('choose', $event.target.files)" />
    </div>
</template>
