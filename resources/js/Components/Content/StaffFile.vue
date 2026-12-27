<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppButton from '../UI/AppButton.vue';
import AppBadge from '../UI/AppBadge.vue';
import AppTextarea from '../UI/AppTextarea.vue';

// One file with everything staff can do with it. Used in the subject page, search and approval page.
const props = defineProps({
    file: { type: Object, required: true },
    showPlace: { type: Boolean, default: false },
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
    <article class="rounded-[5px] border border-border bg-surface p-3.5 space-y-3">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div class="min-w-0 space-y-0.5">
                <h4 class="font-semibold text-sm text-ink break-words">{{ file.title }}</h4>
                <p v-if="showPlace" class="text-xs text-ink-secondary">{{ place }}</p>
                <p v-if="file.creator" class="text-xs text-ink-muted">{{ t('أضافه', 'Added by') }} {{ file.creator.name }}</p>
            </div>
            <div class="flex flex-wrap gap-1.5">
                <AppBadge variant="primary">{{ nameOf(file.content_type) }}</AppBadge>
                <AppBadge :variant="status.variant">{{ status.label }}</AppBadge>
            </div>
        </div>

        <p v-if="file.review_note" class="text-sm text-ink bg-accent-soft border border-accent/25 rounded-[5px] px-3 py-2 whitespace-pre-line">
            <strong>{{ t('المطلوب تعديله:', 'Requested change:') }}</strong> {{ file.review_note }}
        </p>

        <div v-if="file.attachments?.length" class="flex flex-wrap gap-2">
            <a
                v-for="att in file.attachments"
                :key="att.id"
                :href="`/content/attachments/${att.id}/file`"
                target="_blank"
                rel="noopener"
                class="inline-flex items-center gap-2 min-h-[36px] max-w-full px-3 py-1.5 rounded-[5px] border border-border bg-surface-subtle text-xs text-ink hover:border-primary transition-colors"
            >
                <span class="font-semibold text-accent" dir="ltr">{{ att.extension?.toUpperCase() }}</span>
                <span class="truncate">{{ t('معاينة', 'Preview') }} {{ file.attachments.length > 1 ? att.original_name : '' }}</span>
            </a>
        </div>
        <p v-else class="text-xs text-danger">{{ t('لم يُرفع ملف هنا بعد.', 'No file uploaded here yet.') }}</p>

        <form v-if="returning" class="space-y-2" @submit.prevent="setStatus('draft', { note })">
            <AppTextarea v-model="note" :label="t('ما المطلوب تعديله؟', 'What needs to change?')" :placeholder="t('مثال: أضف نموذج الإجابة في آخر الملف', 'e.g. Add the answer key at the end')" :rows="2" />
            <div class="flex flex-wrap gap-2">
                <AppButton type="submit" size="sm" :disabled="busy || !note.trim()">{{ t('إعادة للتعديل', 'Send back') }}</AppButton>
                <AppButton size="sm" variant="secondary" @click="returning = false">{{ t('إلغاء', 'Cancel') }}</AppButton>
            </div>
        </form>

        <div v-else class="flex flex-wrap gap-2">
            <template v-if="can('content.review')">
                <AppButton v-if="['draft', 'in_review'].includes(file.status)" size="sm" :disabled="busy" @click="setStatus('published')">{{ t('اعتماد ونشر', 'Approve & publish') }}</AppButton>
                <AppButton v-if="file.status === 'in_review'" size="sm" variant="secondary" :disabled="busy" @click="returning = true">{{ t('إعادة للتعديل', 'Send back') }}</AppButton>
                <AppButton v-if="file.status === 'archived'" size="sm" :disabled="busy" @click="setStatus('published')">{{ t('إظهار للمعلمين', 'Show to teachers') }}</AppButton>
            </template>
            <Link
                v-if="can('content.update')"
                :href="`/content/${file.id}/edit${from ? `?from=${from}` : ''}`"
                class="inline-flex items-center justify-center min-h-[36px] sm:min-h-0 px-3 py-1.5 text-xs font-medium rounded-[5px] border border-border bg-surface text-ink hover:bg-surface-subtle transition-colors"
            >{{ t('تعديل', 'Edit') }}</Link>
            <AppButton v-if="can('content.review') && file.status === 'published'" size="sm" variant="secondary" :disabled="busy" @click="setStatus('archived')">{{ t('إخفاء عن المعلمين', 'Hide from teachers') }}</AppButton>
            <AppButton v-if="can('content.delete')" size="sm" variant="ghost" :disabled="busy" @click="remove"><span class="text-danger">{{ t('حذف', 'Delete') }}</span></AppButton>
        </div>
    </article>
</template>
