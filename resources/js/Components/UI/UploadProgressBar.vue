<script setup>
import { computed } from 'vue';
import { useLocale } from '../../composables/useLocale';

const props = defineProps({
    processing: { type: Boolean, default: false },
    progress: { type: Object, default: null },
    label: { type: String, default: '' },
});

const { locale } = useLocale();

const percentage = computed(() => {
    const raw = props.progress?.percentage ?? 0;
    return Math.min(100, Math.max(0, Math.round(raw)));
});

const formatMb = (bytes) => {
    if (!bytes || bytes <= 0) return '';
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
};

const sizeSummary = computed(() => {
    const loaded = props.progress?.loaded;
    const total = props.progress?.total;
    if (!total || total <= 0) return '';
    return `${formatMb(loaded || 0)} / ${formatMb(total)}`;
});
</script>

<template>
    <div
        v-if="processing && progress"
        class="p-3.5 rounded-[5px] border border-accent/35 bg-canvas space-y-2"
        role="progressbar"
        :aria-valuenow="percentage"
        aria-valuemin="0"
        aria-valuemax="100"
    >
        <div class="flex items-center justify-between gap-2 text-xs sm:text-sm">
            <span class="font-medium text-ink">
                {{
                    label ? label : percentage < 100
                        ? (locale === 'ar' ? 'جاري رفع الملف...' : 'Uploading file...')
                        : (locale === 'ar' ? 'اكتمل الرفع — جاري الحفظ والمعالجة...' : 'Upload complete — saving...')
                }}
            </span>
            <div class="flex items-center gap-2 shrink-0">
                <span v-if="sizeSummary" class="text-[11px] text-ink-muted font-mono" dir="ltr">{{ sizeSummary }}</span>
                <span class="font-bold text-accent tabular-nums">{{ percentage }}%</span>
            </div>
        </div>

        <div class="w-full h-2.5 rounded-[4px] bg-surface-subtle border border-border-subtle overflow-hidden">
            <div
                class="h-full bg-[#A65E18] transition-all duration-150 ease-out"
                :style="{ width: `${percentage}%` }"
            />
        </div>
    </div>
</template>
