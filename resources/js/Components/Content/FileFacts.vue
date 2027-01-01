<script setup>
import { computed } from 'vue';
import { Download, HardDrive } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import { sizeName } from '../../utils/fileFormats';

// Beside every download: how large the file is, and how often it was downloaded.
// What is not known is left out: the size of an outside link, and the number until the database is updated.
const props = defineProps({
    size: { type: Number, default: null },
    downloads: { type: Number, default: null },
    // Named when there are several files together
    format: { type: String, default: '' },
});
const { locale, t } = useNames();

/** تنزيل واحد، تنزيلان، 3 تنزيلات، 11 تنزيلًا */
const times = computed(() => {
    const n = props.downloads;
    const shown = Number(n).toLocaleString('en-US');
    if (locale.value !== 'ar') return n === 1 ? '1 download' : `${shown} downloads`;
    if (n === 0) return 'لم يُنزّل بعد';
    if (n === 1) return 'تنزيل واحد';
    if (n === 2) return 'تنزيلان';
    const rest = n % 100;
    if (rest >= 3 && rest <= 10) return `${shown} تنزيلات`;
    return rest >= 11 ? `${shown} تنزيلًا` : `${shown} تنزيل`;
});
</script>

<template>
    <span v-if="size || downloads !== null" data-file-facts class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs font-normal text-ink-secondary">
        <span v-if="format" class="font-semibold text-ink">{{ format }}</span>
        <span v-if="size" class="inline-flex items-center gap-1.5 whitespace-nowrap"><HardDrive class="w-3.5 h-3.5 shrink-0 text-accent" :stroke-width="1.75" aria-hidden="true" /><span class="sr-only">{{ t('الحجم', 'Size') }}</span><span dir="ltr" class="tabular-nums">{{ sizeName(size) }}</span></span>
        <span v-if="downloads !== null" class="inline-flex items-center gap-1.5 whitespace-nowrap tabular-nums"><Download class="w-3.5 h-3.5 shrink-0 text-accent" :stroke-width="1.75" aria-hidden="true" />{{ times }}</span>
    </span>
</template>
