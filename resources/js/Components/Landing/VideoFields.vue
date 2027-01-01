<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { Monitor, MonitorSmartphone, Smartphone, Trash2, Video } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import { youtubeId } from '../../utils/homeVideo';
import AppInput from '../UI/AppInput.vue';
import FormFile from '../Form/FormFile.vue';

// The place of one video of the home page: who sees it, its picture, and a file or a YouTube address, the way a lesson takes them
const row = defineModel({ type: Object, required: true });
const props = defineProps({
    titleError: { type: String, default: '' },
    urlError: { type: String, default: '' },
    // What compressing saved
    summary: { type: String, default: '' },
    disabled: { type: Boolean, default: false },
});
const emit = defineEmits(['choose', 'remove']);
const { t } = useNames();

const place = computed(() => ({
    computer: { icon: Monitor, name: t('فيديو الكمبيوتر', 'Computer video'), note: t('يظهر لمن يفتح الموقع من الكمبيوتر.', 'Shown on computers.') },
    phone: { icon: Smartphone, name: t('فيديو الجوال', 'Phone video'), note: t('يظهر لمن يفتح الموقع من الجوال.', 'Shown on phones.') },
    all: { icon: MonitorSmartphone, name: t('فيديو إضافي', 'Another video'), note: t('يظهر على كل الأجهزة.', 'Shown on every device.') },
})[row.value.device]);

const local = ref(''); // The chosen file, shown before it is sent
const tall = ref(false);
const fileField = ref(0); // A new number empties the file field
const setLocal = (address) => {
    if (local.value) URL.revokeObjectURL(local.value);
    local.value = address;
    tall.value = false;
};
onBeforeUnmount(() => setLocal(''));

const youtube = computed(() => youtubeId(row.value.link));
const film = computed(() => (row.value.link ? '' : local.value || row.value.stored));
const filled = computed(() => Boolean(row.value.link || film.value));

const choose = (file) => {
    setLocal(file ? URL.createObjectURL(file) : '');
    if (file) row.value.link = '';
    emit('choose', file);
};
// A file and a link never stand together: the last one given is the video
const typeLink = (link) => {
    row.value.link = link;
    if (!link || !film.value && !local.value) return;
    clearFile();
};
const clearFile = () => {
    setLocal('');
    fileField.value++;
    row.value.stored = '';
    emit('choose', null);
};
const clear = () => {
    if (row.value.device === 'all') return emit('remove');
    row.value.link = '';
    row.value.title = '';
    clearFile();
};
</script>

<template>
    <div role="group" :aria-label="place.name" class="rounded-ctl border border-border">
        <div class="flex items-center gap-3 px-4 py-3 border-b border-border-subtle bg-surface-subtle rounded-t-ctl">
            <span class="w-10 h-10 shrink-0 rounded-full bg-primary text-white inline-flex items-center justify-center"><component :is="place.icon" class="w-5 h-5" :stroke-width="1.75" aria-hidden="true" /></span>
            <span class="min-w-0 flex-1">
                <span class="block text-sm sm:text-base font-bold text-ink">{{ place.name }}</span>
                <span class="block text-xs text-ink-secondary leading-relaxed">{{ place.note }}</span>
            </span>
            <button v-if="filled || row.device === 'all'" type="button" :disabled="disabled" class="w-11 h-11 shrink-0 rounded-full inline-flex items-center justify-center text-danger hover:bg-danger/10 transition-colors cursor-pointer disabled:opacity-50" :aria-label="t(`إزالة ${place.name}`, `Remove: ${place.name}`)" @click="clear"><Trash2 class="w-4 h-4" :stroke-width="1.75" aria-hidden="true" /></button>
        </div>
        <div class="p-4 grid gap-4">
            <div class="aspect-video rounded-ctl overflow-hidden bg-panel text-white/70 flex items-center justify-center">
                <video v-if="film" :key="film" :src="`${film}#t=0.5`" preload="metadata" controls muted playsinline class="w-full h-full object-contain" @loadedmetadata="tall = $event.target.videoHeight > $event.target.videoWidth" />
                <img v-else-if="youtube" :src="`https://i.ytimg.com/vi/${youtube}/hqdefault.jpg`" alt="" class="w-full h-full object-contain" />
                <span v-else class="flex flex-col items-center gap-2 text-sm"><Video class="w-7 h-7" :stroke-width="1.5" aria-hidden="true" />{{ t('لا يوجد فيديو بعد', 'No video yet') }}</span>
            </div>
            <p v-if="film && tall" role="alert" class="rounded-ctl border border-logo bg-band p-3 text-sm text-ink leading-relaxed">{{ t('هذا الفيديو مصوّر بالطول، فيظهر داخل الإطار العريض بهوامش على الجانبين. الأفضل فيديو مصوّر بالعرض.', 'This video is tall, so it plays in the wide frame with margins at its sides. A wide video suits it better.') }}</p>
            <FormFile
                :key="fileField"
                :label="row.stored ? t('استبدال الفيديو', 'Replace the video') : t('رفع فيديو', 'Upload a video')"
                accept=".mp4,.webm,.mov"
                :current="row.stored ? t('فيديو مرفوع', 'An uploaded video') : ''"
                :hint="summary ? t(`بعد الضغط: ${summary}`, `Compressed: ${summary}`) : ''"
                :error="row.link ? '' : urlError"
                @choose="choose"
            />
            <AppInput :model-value="row.link" type="url" dir="ltr" :label="t('أو رابط يوتيوب', 'Or a YouTube link')" placeholder="https://youtu.be/..." :error="row.link ? urlError : ''" @update:model-value="typeLink" />
            <AppInput v-model="row.title" dir="rtl" :label="t('عنوان الفيديو (اختياري)', 'Title (optional)')" placeholder="مثال: أول مرة؟ ابدأ من هنا" :error="titleError" />
        </div>
    </div>
</template>
