<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Download, Eye, Trash2 } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import ActionBar from '../UI/ActionBar.vue';
import AppButton from '../UI/AppButton.vue';
import AppBadge from '../UI/AppBadge.vue';
import AppTextarea from '../UI/AppTextarea.vue';
import CardMenu from './CardMenu.vue';
import FileFacts from './FileFacts.vue';
import FileTypeIcon from './FileTypeIcon.vue';
import { askConfirm } from '../../utils/confirm';

// One file with everything staff can do with it. Used in the subject page, search and approval page.
const props = defineProps({
    file: { type: Object, required: true },
    showPlace: { type: Boolean, default: false },
    hideType: { type: Boolean, default: false },
    from: { type: String, default: '' },
});

const page = usePage();
const { t, nameOf, statusOf } = useNames();
const can = (p) => (page.props.auth?.user?.permissions || []).includes(p);
const status = computed(() =>
    props.file.status === 'draft' && props.file.review_note ? { variant: 'accent', label: t('أُعيد للتعديل', 'Sent back') } : statusOf(props.file.status),
);
const place = computed(() =>
    [nameOf(props.file.grade), nameOf(props.file.subject), nameOf(props.file.semester)]
        .filter(Boolean)
        .join(' · '),
);

// The name of the type is left out where the page is already about it
const details = computed(() =>
    [props.hideType ? '' : nameOf(props.file.content_type), props.showPlace ? place.value : '', props.file.creator ? `${t('أضافه', 'Added by')} ${props.file.creator.name}` : '']
        .filter(Boolean)
        .join(' · '),
);

// The choice on the file, or the rule of its service where none was made
const free = computed(() => props.file.free_access ?? (props.file.content_type?.free_scope ? props.file.content_type.free_scope === 'all' : null));
// Office files cannot be shown in a browser
const views = (att) => ['pdf', 'png', 'jpg', 'jpeg'].includes(att.extension?.toLowerCase());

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

const remove = async () => {
    if (!await askConfirm(t(`حذف «${props.file.title}» نهائيًا؟`, `Permanently delete "${props.file.title}"?`))) return;
    busy.value = true;
    router.delete(`/content/${props.file.id}`, { preserveScroll: true, onFinish: () => { busy.value = false; } });
};
</script>

<template>
    <article class="relative h-full min-w-0 rounded-card border border-border bg-surface p-4 sm:p-4 flex flex-col gap-3">
        <CardMenu kind="file" :id="file.id" :name="file.title" class="absolute top-2 end-2" />
        <div class="flex items-start justify-between gap-2 pe-8">
            <FileTypeIcon :slug="file.content_type?.slug" />
            <span class="flex flex-wrap justify-end gap-1.5">
                <AppBadge v-if="free !== null" :variant="free ? 'success' : 'neutral'">{{ free ? t('مجاني', 'Free') : t('للمشتركين', 'Subscribers') }}</AppBadge>
                <AppBadge v-if="file.status !== 'published'" :variant="status.variant">{{ status.label }}</AppBadge>
            </span>
        </div>

        <div class="flex-1 min-w-0 space-y-1">
            <h4 class="font-bold text-sm text-ink leading-relaxed break-words">{{ file.title }}</h4>
            <p class="text-xs text-ink-secondary leading-relaxed">{{ details }}</p>
            <p v-if="file.description" class="text-xs text-ink-secondary leading-relaxed line-clamp-3">{{ file.description }}</p>
            <p v-if="file.has_text" class="text-xs font-medium text-ink-secondary">{{ t('نص مكتوب', 'Written text') }}</p>
            <p v-else-if="!file.attachments?.length" class="text-xs text-danger">{{ t('بلا ملف ولا نص بعد.', 'No file or text yet.') }}</p>
        </div>

        <p v-if="file.review_note" class="text-sm text-ink bg-accent-soft border border-accent/25 rounded-ctl px-3 py-2 whitespace-pre-line">
            <strong>{{ t('المطلوب تعديله:', 'Requested change:') }}</strong> {{ file.review_note }}
        </p>

        <div v-if="!returning" class="pt-3 border-t border-border-subtle space-y-2.5"><FileFacts v-for="att in file.attachments" :key="att.id" :size="att.file_size" :downloads="att.downloads" :format="file.attachments.length > 1 ? [att.audience && (att.audience === 'female' ? t('معلمة', 'Women') : t('معلم', 'Men')), att.extension?.toUpperCase()].filter(Boolean).join(' ') : ''" /><ActionBar wide>
            <template v-if="can('content.review')">
                <AppButton action="publish" :loading="busy" v-if="['draft', 'in_review'].includes(file.status)" size="sm" @click="setStatus('published')">{{ t('اعتماد ونشر', 'Approve & publish') }}</AppButton>
                <AppButton action="back" :loading="busy" v-if="file.status === 'in_review'" size="sm" @click="returning = true">{{ t('إعادة للتعديل', 'Send back') }}</AppButton>
                <AppButton action="show" :loading="busy" v-if="file.status === 'archived'" size="sm" @click="setStatus('published')">{{ t('إظهار للمعلمين', 'Show to teachers') }}</AppButton>
            </template>
            <a
                v-for="att in file.attachments"
                :key="att.id"
                :href="`/content/attachments/${att.id}/file${views(att) ? '' : '?download=1'}`"
                :target="views(att) ? '_blank' : undefined"
                rel="noopener"
                :title="att.original_name"
                :aria-label="`${views(att) ? t('فتح', 'Open') : t('تنزيل', 'Download')} ${att.original_name}`"
            ><component :is="views(att) ? Eye : Download" class="w-3.5 h-3.5" :stroke-width="1.75" aria-hidden="true" /> <span v-if="att.audience">{{ att.audience === 'female' ? t('معلمة', 'Women') : t('معلم', 'Men') }}</span><span dir="ltr">{{ att.extension?.toUpperCase() }}</span></a>
            <Link v-if="file.has_text && !file.attachments?.length" :href="`/library/content/${file.id}`"><Eye class="w-3.5 h-3.5" :stroke-width="1.75" aria-hidden="true" /> {{ t('معاينة', 'Preview') }}</Link>
            <Link v-if="can('content.update')" :href="`/content/${file.id}/edit${from ? `?from=${from}` : ''}`">{{ t('تعديل', 'Edit') }}</Link>
            <button v-if="can('content.review') && file.status === 'published'" type="button" class="cursor-pointer" :disabled="busy" @click="setStatus('archived')">{{ t('إخفاء', 'Hide') }}</button>
            <button
                v-if="can('content.delete')"
                type="button"
                :aria-label="t('حذف', 'Delete')"
                :title="t('حذف', 'Delete')"
                class="is-icon is-danger cursor-pointer"
                :disabled="busy"
                @click="remove"
            ><Trash2 class="w-3.5 h-3.5 text-danger" :stroke-width="1.75" aria-hidden="true" /></button>
        </ActionBar></div>

        <form v-if="returning" class="space-y-2" @submit.prevent="setStatus('draft', { note })">
            <AppTextarea v-model="note" :label="t('ما المطلوب تعديله؟', 'What needs to change?')" :placeholder="t('مثال: أضف نموذج الإجابة في آخر الملف', 'e.g. Add the answer key at the end')" :rows="2" />
            <div class="flex flex-wrap gap-2">
                <AppButton action="back" type="submit" size="sm" :disabled="busy || !note.trim()">{{ t('إعادة للتعديل', 'Send back') }}</AppButton>
                <AppButton action="cancel" size="sm" @click="returning = false">{{ t('إلغاء', 'Cancel') }}</AppButton>
            </div>
        </form>
    </article>
</template>
