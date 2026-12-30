<script setup>
import { computed } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import GenderPicker from '../UI/GenderPicker.vue';

// Asked once, of a teacher whose account does not say it yet. It can be changed later from the profile.
const page = usePage();
const { t } = useNames();
const user = computed(() => page.props.auth?.user);
const asking = computed(() => user.value?.role?.slug === 'teacher' && user.value.can_set_gender && !user.value.gender);
const form = useForm({ gender: '' });
const save = (value) => {
    form.gender = value;
    form.put('/profile/gender', { preserveScroll: true, onError: () => { form.gender = ''; } });
};
</script>

<template>
    <div v-if="asking" class="rounded-[5px] border border-accent/30 bg-accent-soft p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-ink">{{ t('معلم أم معلمة؟', 'Are you a man or a woman teacher?') }}</p>
            <p class="text-sm text-ink-secondary">{{ t('لنعرض لك الملفات بالصيغة المناسبة. ويمكن تغييرها من «حسابي».', 'So files appear in the right wording. You can change it in your account.') }}</p>
        </div>
        <GenderPicker class="sm:w-64 shrink-0" :model-value="form.gender" :busy="form.processing" @update:model-value="save" />
    </div>
</template>
