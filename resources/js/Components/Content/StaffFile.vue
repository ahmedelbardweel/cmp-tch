<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Eye, Trash2 } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import AppButton from '../UI/AppButton.vue';
import AppBadge from '../UI/AppBadge.vue';
import AppTextarea from '../UI/AppTextarea.vue';
import FileTypeIcon from './FileTypeIcon.vue';

// One file with everything staff can do with it. Used in the subject page, search and approval page.
const props = defineProps({
    file: { type: Object, required: true },
    showPlace: { type: Boolean, default: false },
    hideType: { type: Boolean, default: false },
    from: { type: String, default: '' },
});

const page = usePage();
const { t, nameOf, titleOf, statusOf } = useNames();
const can = (p) => (page.props.auth?.user?.permissions || []).includes(p);
const status = computed(() =>
    props.file.status === 'draft' && props.file.review_note ? { variant: 'accent', label: t('أُعيد للتعديل', 'Sent back') } : statusOf(props.file.status),
);
const place = computed(() =>
    [nameOf(props.file.grade), nameOf(props.file.subject), nameOf(props.file.semester), titleOf(props.file.unit), titleOf(props.file.lesson)]
        .filter(Boolean)
        .join(' · '),
);

// The name of the type is left out where the page is already about it
const details = computed(() =>
    [props.hideType ? '' : nameOf(props.file.content_type), props.showPlace ? place.value : '', props.file.creator ? `${t('أضافه', 'Added by')} ${props.file.creator.name}` : '']
        .filter(Boolean)
        .join(' · '),
);
const small = 'inline-flex items-center justify-center gap-1.5 min-h-[40px] sm:min-h-[34px] px-3 text-xs font-medium rounded-[5px] border border-border bg-surface text-ink hover:border-primary transition-colors';

const busy = ref(false);
const returning = ref(false);
const note = ref('');

const setStatus = (value, extra = {}) => {
    busy.value = true;
    router.patch(`/content/${props.file.id}/status`, { status: value, ...extra }, {
        preserveScroll: true,
        onSuccess: () => { returning.value = false; note.value = ''; },
        onFinish: () => { busy.value = false; },
    });
};

const remove = () => {
    if (!confirm(t(`حذف «${props.file.title}» نهائيًا؟`, `Permanently delete "${props.file.title}"?`))) return;
    busy.value = true;
    router.delete(`/content/${props.file.id}`, { preserveScroll: true, onFinish: () => { busy.value = false; } });
};
</script>

<template>
    <article class="h-full min-w-0 rounded-[5px] border border-border bg-surface p-3.5 sm:p-4 flex flex-col gap-3">
        <div class="flex items-start justify-between gap-2">
            <FileTypeIcon :slug="file.content_type?.slug" />
            <AppBadge v-if="file.status !== 'published'" :variant="status.variant">{{ status.label }}</AppBadge>
        </div>

        <div class="flex-1 min-w-0 space-y-1">
            <h4 class="font-bold text-sm text-ink leading-relaxed break-words">{{ file.title }}</h4>
            <p class="text-xs text-ink-secondary leading-relaxed">{{ details }}</p>
            <p v-if="!file.attachments?.length" class="text-xs text-danger">{{ t('لم يُرفع ملف هنا بعد.', 'No file uploaded here yet.') }}</p>
        </div>

        <p v-if="file.review_note" class="text-sm text-ink bg-accent-soft border border-accent/25 rounded-[5px] px-3 py-2 whitespace-pre-line">
            <strong>{{ t('المطلوب تعديله:', 'Requested change:') }}</strong> {{ file.review_note }}
        </p>

        <div v-if="!returning" class="pt-3 border-t border-border-subtle flex flex-wrap items-center gap-2">
            <template v-if="can('content.review')">
                <AppButton v-if="['draft', 'in_review'].includes(file.status)" size="sm" class="max-sm:min-h-[40px]" :disabled="busy" @click="setStatus('published')">{{ t('اعتماد ونشر', 'Approve & publish') }}</AppButton>
                <AppButton v-if="file.status === 'in_review'" size="sm" variant="secondary" class="max-sm:min-h-[40px]" :disabled="busy" @click="returning = true">{{ t('إعادة للتعديل', 'Send back') }}</AppButton>
                <AppButton v-if="file.status === 'archived'" size="sm" class="max-sm:min-h-[40px]" :disabled="busy" @click="setStatus('published')">{{ t('إظهار للمعلمين', 'Show to teachers') }}</AppButton>
            </template>
            <a
                v-for="att in file.attachments"
                :key="att.id"
                :href="`/content/attachments/${att.id}/file`"
                target="_blank"
                rel="noopener"
                :title="att.original_name"
                :aria-label="`${t('معاينة', 'Preview')} ${att.original_name}`"
                :class="small"
            ><Eye class="w-3.5 h-3.5" :stroke-width="1.75" aria-hidden="true" /> <span dir="ltr">{{ att.extension?.toUpperCase() }}</span></a>
            <Link v-if="can('content.update')" :href="`/content/${file.id}/edit${from ? `?from=${from}` : ''}`" :class="small">{{ t('تعديل', 'Edit') }}</Link>
            <button v-if="can('content.review') && file.status === 'published'" type="button" :class="[small, 'cursor-pointer']" :disabled="busy" @click="setStatus('archived')">{{ t('إخفاء', 'Hide') }}</button>
            <button
                v-if="can('content.delete')"
                type="button"
                :aria-label="t('حذف', 'Delete')"
                :title="t('حذف', 'Delete')"
                :class="[small, 'ms-auto !px-0 w-10 sm:w-[34px] text-danger hover:border-danger cursor-pointer']"
                :disabled="busy"
                @click="remove"
            ><Trash2 class="w-3.5 h-3.5 text-danger" :stroke-width="1.75" aria-hidden="true" /></button>
        </div>

        <form v-if="returning" class="space-y-2" @submit.prevent="setStatus('draft', { note })">
            <AppTextarea v-model="note" :label="t('ما المطلوب تعديله؟', 'What needs to change?')" :placeholder="t('مثال: أضف نموذج الإجابة في آخر الملف', 'e.g. Add the answer key at the end')" :rows="2" />
            <div class="flex flex-wrap gap-2">
                <AppButton type="submit" size="sm" :disabled="busy || !note.trim()">{{ t('إعادة للتعديل', 'Send back') }}</AppButton>
                <AppButton size="sm" variant="secondary" @click="returning = false">{{ t('إلغاء', 'Cancel') }}</AppButton>
            </div>
        </form>
    </article>
</template>
