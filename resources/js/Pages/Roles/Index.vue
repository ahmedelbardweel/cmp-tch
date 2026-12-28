<script setup>
import { reactive } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';

const props = defineProps({
    roles: Array,
    permissions: Array,
});

const { locale } = useLocale();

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
            <AppCard
                v-for="role in roles"
                data-tour="row"
                :key="role.id"
                :title="locale === 'ar' ? role.name_ar : role.name_en"
                :subtitle="locale === 'ar' ? role.description_ar : role.description_en"
            >
                <template #header>
                    <AppBadge variant="primary">
                        {{ role.users_count }} {{ locale === 'ar' ? 'مستخدم' : 'users' }}
                    </AppBadge>
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                    <label
                        v-for="perm in permissions"
                        :key="perm.slug"
                        class="flex items-center gap-2.5 p-2.5 rounded-[5px] border border-border bg-canvas text-sm cursor-pointer"
                    >
                        <input
                            type="checkbox"
                            :checked="role.slug === 'admin' || selections[role.id].includes(perm.slug)"
                            :disabled="role.slug === 'admin'"
                            @change="toggle(role.id, perm.slug)"
                            class="rounded-[5px] border-border text-primary"
                        />
                        <span class="text-ink">{{ locale === 'ar' ? perm.name_ar : perm.name_en }}</span>
                    </label>
                </div>

                <div v-if="role.slug !== 'admin'" class="mt-4">
                    <AppButton variant="primary" size="sm" @click="saveRole(role.id)">
                        {{ locale === 'ar' ? 'حفظ صلاحيات الدور' : 'Save Role Permissions' }}
                    </AppButton>
                </div>
            </AppCard>
        </div>
    </AppLayout>
</template>
