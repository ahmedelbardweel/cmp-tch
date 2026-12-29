<script setup>
import { onMounted, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import { r2ErrorMessage, uploadDirectToR2 } from '../../utils/r2DirectUpload';
import AppButton from '../UI/AppButton.vue';
import AppInput from '../UI/AppInput.vue';
import UploadProgressBar from '../UI/UploadProgressBar.vue';

// Adds a test or a file to a standard: a link, or an uploaded file.
const props = defineProps({
    standardId: { type: Number, required: true },
    kind: { type: String, required: true },
});
const emit = defineEmits(['close']);
const { locale, t } = useNames();
const isTest = props.kind === 'test';

const form = useForm({ kind: props.kind, title: '', url: '', file: null });
const sending = ref(false);
const progress = ref(null);
const uploadError = ref('');

const root = ref(null);
onMounted(() => {
    root.value?.scrollIntoView({ block: 'nearest' });
    root.value?.querySelector('input')?.focus({ preventScroll: true });
});

const choose = (event) => {
    form.file = event.target.files?.[0] || null;
    if (form.file && !form.title) form.title = form.file.name.replace(/\.[^.]+$/, '').slice(0, 200);
};

const submit = async () => {
    if (sending.value || form.processing) return;
    uploadError.value = '';
    let file = form.file;
    const direct = {};
    if (file) {
        sending.value = true;
        try {
            const sent = await uploadDirectToR2(file, 'course-attachments', (p) => { progress.value = p; });
            if (sent.usedR2) {
                direct.r2_key = sent.key;
                direct.r2_name = sent.filename;
                file = null;
            }
        } catch {
            uploadError.value = r2ErrorMessage(locale.value);
            return;
        } finally {
            sending.value = false;
            progress.value = null;
        }
    }
    form.transform((data) => ({ ...data, file, ...direct })).post(`/courses-management/standards/${props.standardId}/items`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
};
</script>

<template>
    <form ref="root" class="scroll-mt-20 p-4 rounded-[5px] border border-border bg-surface space-y-3" @submit.prevent="submit">
        <h4 class="text-sm font-semibold text-ink">{{ isTest ? t('اختبار جديد', 'New test') : t('ملف جديد', 'New file') }}</h4>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <AppInput v-model="form.title" :label="t('الاسم', 'Name')" :placeholder="isTest ? t('مثال: نموذج 1', 'e.g. Model 1') : t('مثال: ملخص المعيار', 'e.g. Standard summary')" :error="form.errors.title" required />
            <AppInput v-model="form.url" dir="ltr" :label="isTest ? t('رابط الاختبار (فورمز أو غيره)', 'Test link (Forms or other)') : t('رابط الملف', 'File link')" placeholder="https://forms.gle/..." :error="form.errors.url" />
            <div class="space-y-1.5">
                <label class="block text-sm font-medium text-ink">
                    {{ t('أو ارفع ملفًا', 'Or upload a file') }}
                    <input type="file" accept=".pdf,.doc,.docx,.ppt,.pptx,.zip" class="mt-1.5 font-normal w-full rounded-[5px] border border-border bg-surface px-3 py-2 text-[16px] text-ink file:me-3 file:rounded-[5px] file:border-0 file:bg-primary file:px-3 file:py-1 file:text-xs file:text-white cursor-pointer" @change="choose" />
                </label>
                <p v-if="form.errors.file" class="text-xs text-danger">{{ form.errors.file }}</p>
            </div>
        </div>
        <p v-if="uploadError" class="text-xs text-danger font-medium">{{ uploadError }}</p>
        <UploadProgressBar :processing="sending || form.processing" :progress="progress || form.progress" />
        <div class="flex items-center gap-2">
            <AppButton type="submit" class="min-h-[42px]" :disabled="sending || form.processing">{{ t('حفظ', 'Save') }}</AppButton>
            <AppButton variant="secondary" class="min-h-[42px]" @click="emit('close')">{{ t('إلغاء', 'Cancel') }}</AppButton>
        </div>
    </form>
</template>
