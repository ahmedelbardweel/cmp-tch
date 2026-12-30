<script setup>
import { reactive } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppLayout from '../../Layouts/AppLayout.vue';
import FormCard from '../../Components/Form/FormCard.vue';
import FormSection from '../../Components/Form/FormSection.vue';
import FormCheck from '../../Components/Form/FormCheck.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';

const props = defineProps({
    roles: Array,
    permissions: Array,
});

const { locale, t } = useNames();

const selections = reactive(
    Object.fromEntries(props.roles.map((r) => [r.id, [...r.permissions]]))
);

const toggle = (roleId, slug) => {
    const list = selections[roleId];
    const idx = list.indexOf(slug);
    if (idx === -1) list.push(slug);
    else list.splice(idx, 1);
};

const saveRole = (roleId) => {
    router.put(`/roles/${roleId}/permissions`, { permissions: selections[roleId] }, { preserveScroll: true });
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'الأدوار والصلاحيات' : 'Roles & Permissions'" />

    <AppLayout
        :title="locale === 'ar' ? 'الأدوار والصلاحيات' : 'Roles & Permissions'"
        :intro="locale === 'ar' ? 'حدّد ما يستطيع كل دور فعله، ثم احفظ.' : 'Choose what each role can do, then save.'"
    >
        <div class="space-y-5">
            <FormCard
                v-for="role in roles"
                :key="role.id"
                data-tour="row"
                :title="locale === 'ar' ? role.name_ar : role.name_en"
                :note="(locale === 'ar' ? role.description_ar : role.description_en) || ''"
                :submit="t('حفظ الصلاحيات', 'Save permissions')"
                :disabled="role.slug === 'admin'"
                @submit="saveRole(role.id)"
            >
                <template #header>
                    <AppBadge variant="primary">{{ t(`المستخدمون: ${role.users_count}`, `Users: ${role.users_count}`) }}</AppBadge>
                </template>
                <FormSection>
                    <div class="wide grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                        <FormCheck
                            v-for="perm in permissions"
                            :key="perm.slug"
                            :model-value="role.slug === 'admin' || selections[role.id].includes(perm.slug)"
                            :disabled="role.slug === 'admin'"
                            :label="locale === 'ar' ? perm.name_ar : perm.name_en"
                            @update:model-value="toggle(role.id, perm.slug)"
                        />
                    </div>
                </FormSection>
            </FormCard>
        </div>
    </AppLayout>
</template>
