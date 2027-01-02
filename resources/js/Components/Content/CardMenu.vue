<script setup>
import { computed, nextTick, onBeforeUnmount, reactive, ref } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { EllipsisVertical, Flag } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import FormCard from '../Form/FormCard.vue';
import FormField from '../Form/FormField.vue';
import FormSection from '../Form/FormSection.vue';
import AppTextarea from '../UI/AppTextarea.vue';

// The three dots at the top of a card. They open "report a problem", which is sent with the place of the card.
// The report is hidden for visitors, and until the database has a table for the reports.
defineOptions({ inheritAttrs: false });
const props = defineProps({
    // file, service, subject, course or product (see ProblemReports::KINDS)
    kind: { type: String, required: true },
    id: { type: Number, required: true },
    name: { type: String, required: true },
    // The subject a service was opened in
    curriculumId: { type: Number, default: null },
    // What else can be done with the card: [{ label, icon, run }]
    actions: { type: Array, default: () => [] },
});

const page = usePage();
const { t, you } = useNames();

const dots = ref(null);
const list = ref(null);
const open = ref(false);
const at = reactive({});
const close = () => {
    open.value = false;
    document.removeEventListener('pointerdown', outside, true);
    for (const kind of ['scroll', 'resize']) window.removeEventListener(kind, close, true);
};
const outside = (e) => { if (!list.value?.contains(e.target) && !dots.value?.contains(e.target)) close(); };
// Over the page rather than inside the card, which would cut it off
const toggle = async () => {
    if (open.value) return close();
    const box = dots.value.getBoundingClientRect();
    const width = 224;
    at.left = `${Math.min(Math.max(8, document.documentElement.dir === 'rtl' ? box.left : box.right - width), window.innerWidth - width - 8)}px`;
    const height = 14 + 44 * (props.actions.length + (page.props.canReport ? 1 : 0));
    at.top = `${box.bottom + height + 6 > window.innerHeight ? box.top - height - 2 : box.bottom + 4}px`;
    at.width = `${width}px`;
    open.value = true;
    document.addEventListener('pointerdown', outside, true);
    for (const kind of ['scroll', 'resize']) window.addEventListener(kind, close, true);
    await nextTick();
    list.value?.querySelector('button')?.focus({ preventScroll: true });
};
const leave = () => { close(); dots.value?.focus({ preventScroll: true }); };
onBeforeUnmount(close);

const reporting = ref(false);
const form = useForm({ reason: '', message: '' });
const reasons = computed(() => [
    ['broken', t('لا يفتح أو لا يُحمّل', 'Does not open or download')],
    ['mistake', t('خطأ في المحتوى', 'A mistake in the content')],
    ['missing', t('محتوى ناقص', 'Something is missing')],
    ['other', t('مشكلة أخرى', 'Another problem')],
]);
const run = (action) => { leave(); action.run(); };
const start = () => { leave(); form.reset(); form.clearErrors(); reporting.value = true; };
const send = () => form
    .transform((data) => ({ ...data, kind: props.kind, id: props.id, curriculum_id: props.curriculumId }))
    .post('/problem-reports', { preserveScroll: true, preserveState: true, onSuccess: () => { reporting.value = false; } });
const item = 'w-full min-h-[44px] px-3 inline-flex items-center gap-2.5 rounded-full text-sm font-medium text-ink text-start hover:bg-surface-subtle cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30';
</script>

<template>
    <template v-if="page.props.canReport || actions.length">
        <button
            ref="dots"
            type="button"
            data-card-menu
            v-bind="$attrs"
            aria-haspopup="menu"
            :aria-expanded="open"
            :aria-label="t(`خيارات ${name}`, `Options of ${name}`)"
            :title="t('خيارات', 'Options')"
            class="z-10 shrink-0 w-10 h-10 inline-flex items-center justify-center rounded-full text-ink-muted hover:text-ink hover:bg-surface-subtle transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
            @click.stop.prevent="toggle"
        ><EllipsisVertical class="w-5 h-5" :stroke-width="1.75" aria-hidden="true" /></button>

        <Teleport v-if="open" to="body">
            <div ref="list" role="menu" :style="at" class="sheet window-in fixed z-50 rounded-ctl border border-border bg-surface p-1.5" @keydown.esc.stop="leave" @keydown.tab="close">
                <button v-for="action in actions" :key="action.label" type="button" role="menuitem" :class="item" @click="run(action)">
                    <component :is="action.icon" class="w-4 h-4 shrink-0 text-accent" :stroke-width="1.75" aria-hidden="true" />{{ action.label }}
                </button>
                <button v-if="page.props.canReport" type="button" role="menuitem" :class="item" @click="start">
                    <Flag class="w-4 h-4 shrink-0 text-accent" :stroke-width="1.75" aria-hidden="true" />{{ t('تقديم بلاغ عن مشكلة', 'Report a problem') }}
                </button>
            </div>
        </Teleport>

        <FormCard
            v-if="reporting"
            :title="t('تقديم بلاغ عن مشكلة', 'Report a problem')"
            :note="name"
            :submit="t('إرسال البلاغ', 'Send report')"
            :busy="form.processing"
            :busy-text="t('جارٍ الإرسال', 'Sending')"
            :disabled="!form.reason || (form.reason === 'other' && !form.message.trim())"
            :error="form.errors.kind || form.errors.id || ''"
            @submit="send"
            @cancel="reporting = false"
        >
            <FormSection>
                <FormField class="wide" :label="t('ما المشكلة؟', 'What is wrong?')" :error="form.errors.reason" required>
                    <div role="group" :aria-label="t('ما المشكلة؟', 'What is wrong?')" class="grid grid-cols-2 gap-2">
                        <button
                            v-for="[key, label] in reasons"
                            :key="key"
                            type="button"
                            :aria-pressed="form.reason === key"
                            :class="['min-h-[48px] px-3 py-2 rounded-card border text-sm font-medium leading-snug transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-accent', form.reason === key ? 'bg-primary border-primary text-white' : 'bg-surface border-border text-ink-secondary hover:text-ink hover:border-border-strong']"
                            @click="form.reason = key"
                        >{{ label }}</button>
                    </div>
                </FormField>
                <AppTextarea
                    v-model="form.message"
                    class="wide"
                    :rows="4"
                    :label="form.reason === 'other' ? t('التفاصيل', 'Details') : t('التفاصيل (اختياري)', 'Details (optional)')"
                    :required="form.reason === 'other'"
                    :placeholder="you('اكتب ما حدث، مثل: السؤال الثالث بلا إجابة', 'اكتبي ما حدث، مثل: السؤال الثالث بلا إجابة', 'e.g. Question 3 has no answer')"
                    :error="form.errors.message"
                />
            </FormSection>
        </FormCard>
    </template>
</template>
