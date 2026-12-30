<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ChevronDown } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import { groupTypes } from '../../utils/fileTypeGroups';
import AppLayout from '../../Layouts/AppLayout.vue';
import FileTypeIcon from '../../Components/Content/FileTypeIcon.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import FormCard from '../../Components/Form/FormCard.vue';
import FormCheck from '../../Components/Form/FormCheck.vue';
import FormChoice from '../../Components/Form/FormChoice.vue';

const props = defineProps({ types: Array, ready: Boolean });

const { t, locale, nameOf } = useNames();
const groups = computed(() => groupTypes(props.types, locale.value));
// The form keeps the order of the types
const rowOf = (type) => form.types.find((row) => row.id === type.id);
const form = useForm({
    types: props.types.map((type) => ({ id: type.id, free_scope: type.free_scope || 'none', for_students: Boolean(type.for_students) })),
});
const scopes = [
    ['none', t('للمشتركين', 'Subscribers')],
    ['all', t('مجانية', 'Free')],
];
const save = () => form.put('/content-access', { preserveScroll: true });
</script>

<template>
    <Head :title="t('المجاني والطلاب', 'Free & Students')" />

    <AppLayout :title="t('المجاني والطلاب', 'Free & Students')" :intro="t('ما يُفتح للمعلم دون اشتراك، وما يراه الطلاب.', 'What teachers get without a plan, and what students see.')">
        <AppCard v-if="!ready">
            <p class="text-sm text-ink">{{ t('حدّث قاعدة البيانات أولاً من صفحة «تحديث الموقع» لتظهر هذه الإعدادات.', 'Update the database first to use these settings.') }}</p>
        </AppCard>
        <FormCard
            v-else
            sticky
            :title="t('الخدمات', 'Services')"
            :note="t('صفحة الطلاب مفتوحة للجميع، فلا تُظهر فيها الاختبارات ونماذج الإجابة.', 'The student page is open to everyone, so keep tests and answer keys out of it.')"
            :busy="form.processing"
            :error="Object.values(form.errors)[0]"
            @submit="save"
        >
            <details v-for="(group, g) in groups" :key="group.key" :open="g === 0" class="group/fold">
                <summary class="min-h-[56px] flex items-center gap-3 cursor-pointer font-bold text-sm text-ink list-none [&::-webkit-details-marker]:hidden">
                    <span class="flex-1">{{ groups.length > 1 ? group.name : t('كل الخدمات', 'All services') }}</span>
                    <span class="text-xs font-normal text-ink-muted tabular-nums">{{ group.types.length }}</span>
                    <ChevronDown class="w-4 h-4 text-ink-muted transition-transform group-open/fold:rotate-180" :stroke-width="1.75" aria-hidden="true" />
                </summary>
                <div class="pb-4 divide-y divide-border-subtle">
                    <div v-for="type in group.types" :key="type.id" class="py-3 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_16rem_11rem] gap-2.5 sm:gap-4 sm:items-center">
                        <p class="sm:max-lg:col-span-2 flex items-center gap-3 font-medium text-sm text-ink"><FileTypeIcon :slug="type.slug" box="w-9 h-9" icon="w-4 h-4" /> {{ nameOf(type) }}</p>
                        <FormChoice v-model="rowOf(type).free_scope" :label="nameOf(type)" :options="scopes" />
                        <FormCheck v-model="rowOf(type).for_students" :label="t('للطلاب أيضًا', 'Students too')" />
                    </div>
                </div>
            </details>
        </FormCard>
    </AppLayout>
</template>
