<script setup>
import { onMounted, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import { r2ErrorMessage, uploadDirectToR2 } from '../../utils/r2DirectUpload';
import FormCard from '../Form/FormCard.vue';
import FormSection from '../Form/FormSection.vue';
import FormFile from '../Form/FormFile.vue';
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
    root.value?.$el.scrollIntoView({ block: 'nearest' });
    root.value?.$el.querySelector('input')?.focus({ preventScroll: true });
});

const choose = (file) => {
    form.file = file;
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
    <FormCard ref="root" class="scroll-mt-20" :title="isTest ? t('اختبار جديد', 'New test') : t('ملف جديد', 'New file')" :busy="sending || form.processing" :error="uploadError" @submit="submit" @cancel="emit('close')">
        <FormSection>
            <AppInput v-model="form.title" class="wide" :label="t('الاسم', 'Name')" :placeholder="isTest ? t('مثال: نموذج 1', 'e.g. Model 1') : t('مثال: ملخص المعيار', 'e.g. Standard summary')" :error="form.errors.title" required />
            <FormFile :label="t('رفع ملف', 'Upload a file')" accept=".pdf,.doc,.docx,.ppt,.pptx,.zip" :error="form.errors.file" @choose="choose" />
            <AppInput v-model="form.url" dir="ltr" :label="t('أو رابط', 'Or a link')" placeholder="https://forms.gle/..." :error="form.errors.url" />
        </FormSection>
        <template #status><UploadProgressBar :processing="sending || form.processing" :progress="progress || form.progress" /></template>
    </FormCard>
</template>
