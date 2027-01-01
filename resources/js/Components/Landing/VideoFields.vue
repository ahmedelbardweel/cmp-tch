<script setup>
import { computed } from 'vue';
import { Link2, Upload } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import AppInput from '../UI/AppInput.vue';
import FormFile from '../Form/FormFile.vue';

// One video of the home page: its title, and either a YouTube address or a file from the computer
const row = defineModel({ type: Object, required: true });
defineProps({
    titleError: { type: String, default: '' },
    urlError: { type: String, default: '' },
    // What compressing saved, e.g. "40 MB → 12 MB"
    summary: { type: String, default: '' },
});
const emit = defineEmits(['choose']);
const { t } = useNames();
const ways = computed(() => [
    { key: 'link', icon: Link2, label: t('رابط يوتيوب', 'YouTube link') },
    { key: 'file', icon: Upload, label: t('رفع فيديو', 'Upload a video') },
]);
</script>

<template>
    <div class="p-4 grid gap-4">
        <AppInput v-model="row.title" dir="rtl" :label="t('العنوان', 'Title')" placeholder="مثال: أول مرة؟ ابدأ من هنا" :error="titleError" required />
        <div role="group" :aria-label="t('مصدر الفيديو', 'Where the video is')" class="flex flex-wrap gap-2">
            <button v-for="way in ways" :key="way.key" type="button" :aria-pressed="row.way === way.key" :class="['min-h-[44px] max-sm:flex-1 px-4 rounded-full border text-sm inline-flex items-center justify-center gap-2 cursor-pointer transition-colors', row.way === way.key ? 'bg-primary text-white border-primary font-medium' : 'bg-surface border-border text-ink-secondary hover:border-primary hover:text-ink']" @click="row.way = way.key">
                <component :is="way.icon" class="w-4 h-4" :stroke-width="1.75" aria-hidden="true" />{{ way.label }}
            </button>
        </div>
        <AppInput v-if="row.way === 'link'" v-model="row.link" type="url" dir="ltr" :label="t('رابط الفيديو', 'Video address')" placeholder="https://www.youtube.com/watch?v=..." :error="urlError" required />
        <!-- Kept while the other way is shown, so the chosen file is not lost -->
        <FormFile
            v-show="row.way === 'file'"
            :label="row.stored ? t('استبدال الفيديو', 'Replace the video') : t('ملف الفيديو', 'Video file')"
            accept=".mp4,.webm,.mov"
            :current="row.stored ? t('فيديو مرفوع', 'An uploaded video') : ''"
            :hint="summary ? t(`بعد الضغط: ${summary}`, `Compressed: ${summary}`) : t('يُضغط الفيديو ثم يُرفع عند حفظ التغييرات.', 'It is compressed, then uploaded when you save.')"
            :error="row.way === 'file' ? urlError : ''"
            required
            @choose="emit('choose', $event)"
        />
    </div>
</template>
