<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import { groupTypes } from '../../utils/fileTypeGroups';
import AppLayout from '../../Layouts/AppLayout.vue';
import FileTypeIcon from '../../Components/Content/FileTypeIcon.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppButton from '../../Components/UI/AppButton.vue';

const props = defineProps({ types: Array, ready: Boolean });

const { t, locale, nameOf } = useNames();
const groups = computed(() => groupTypes(props.types, locale.value));
// The form keeps the order of the types
const rowOf = (type) => form.types.find((row) => row.id === type.id);
const form = useForm({
    types: props.types.map((type) => ({ id: type.id, free_scope: type.free_scope || 'none', for_students: Boolean(type.for_students) })),
});
const scopes = [
    ['none', t('لا شيء، للمشتركين فقط', 'Nothing, subscribers only')],
    ['lesson', t('الدرس الأول من الوحدة الأولى', 'First lesson of the first unit')],
    ['unit', t('الوحدة الأولى كاملة', 'The whole first unit')],
    ['all', t('جميع الملفات', 'All files')],
];
const save = () => form.put('/content-access', { preserveScroll: true });
</script>

<template>
    <Head :title="t('المجاني والطلاب', 'Free & Students')" />

    <AppLayout :title="t('المجاني والطلاب', 'Free & Students')" :intro="t('ما يُفتح للمعلم دون اشتراك، وما يراه الطلاب.', 'What teachers get without a plan, and what students see.')">
        <AppCard v-if="!ready">
            <p class="text-sm text-ink">{{ t('حدّث قاعدة البيانات أولاً من صفحة «تحديث الموقع» لتظهر هذه الإعدادات.', 'Update the database first to use these settings.') }}</p>
        </AppCard>
        <AppCard
            v-else
            :title="t('ما يحصل عليه كل زائر', 'Who gets what')"
            :subtitle="t('اختر لكل نوع ما يحمّله المعلم بدون اشتراك في كل مادة وفصل، وهل يظهر للطلاب. المشترك يحصل على ما تشمله باقته.', 'For each type, choose what teachers download for free in every subject and semester, and whether students see it.')"
        >
            <form class="space-y-4" @submit.prevent="save">
                <details v-for="(group, g) in groups" :key="group.key" :open="g === 0" class="group rounded-[5px] border border-border">
                    <summary class="min-h-[48px] px-4 flex items-center justify-between gap-3 cursor-pointer font-bold text-sm text-ink">
                        {{ group.name }}
                        <span class="text-xs font-normal text-ink-muted tabular-nums">{{ group.types.length }}</span>
                    </summary>
                    <div class="px-4 divide-y divide-border-subtle border-t border-border-subtle">
                        <div v-for="type in group.types" :key="type.id" class="py-3 grid grid-cols-1 sm:grid-cols-3 gap-2 sm:gap-4 sm:items-center">
                            <p :id="`type-${type.id}`" class="flex items-center gap-3 font-semibold text-sm text-ink"><FileTypeIcon :slug="type.slug" box="w-9 h-9" icon="w-4 h-4" /> {{ nameOf(type) }}</p>
                            <select v-model="rowOf(type).free_scope" :aria-labelledby="`type-${type.id}`" class="w-full min-h-[42px] rounded-[5px] border border-border bg-surface px-3 text-[16px] text-ink focus:outline-none focus:border-primary">
                                <option v-for="[value, label] in scopes" :key="value" :value="value">{{ label }}</option>
                            </select>
                            <label class="flex items-center gap-3 min-h-[42px] text-sm text-ink cursor-pointer">
                                <input v-model="rowOf(type).for_students" type="checkbox" class="w-5 h-5 shrink-0" />
                                {{ t('يظهر للطلاب', 'Shown to students') }}
                            </label>
                        </div>
                    </div>
                </details>
                <p class="text-xs text-ink-secondary">{{ t('صفحة الطلاب مفتوحة للجميع بلا تسجيل، فلا تُظهر فيها الاختبارات ونماذج الإجابة. ويمكن استثناء أي ملف من صفحة تعديله.', 'The student page is open to everyone, so keep tests and answer keys out of it. Any file can be an exception from its edit page.') }}</p>
                <p v-if="form.hasErrors" class="text-xs text-danger">{{ Object.values(form.errors)[0] }}</p>
                <AppButton type="submit" :disabled="form.processing">{{ t('حفظ', 'Save') }}</AppButton>
            </form>
        </AppCard>
    </AppLayout>
</template>
