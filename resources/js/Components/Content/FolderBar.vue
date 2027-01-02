<script setup>
import { useNames } from '../../composables/useNames';
import { askConfirm } from '../../utils/confirm';
import ActionBar from '../UI/ActionBar.vue';

// The open folder, above its services: its name, and what can be done with it
const props = defineProps({
    // From useServiceFolders
    box: { type: Object, required: true },
});
const { t } = useNames();

const remove = async () => {
    const folder = props.box.current;
    if (await askConfirm(t(`حذف مجلد «${folder.name}»؟ تبقى خدماته وملفاتها كما هي.`, `Delete the folder "${folder.name}"? Its services and files stay.`), 'delete')) props.box.remove(folder.id);
};
</script>

<template>
    <div v-if="box.current" data-folder-open class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="min-w-0 text-base font-bold text-ink break-words">{{ box.current.name }}</h2>
        <ActionBar>
            <button type="button" @click="box.toggle(box.current.id)">{{ t('كل الخدمات', 'All services') }}</button>
            <button type="button" @click="box.naming = { id: box.current.id }">{{ t('تعديل الاسم', 'Rename') }}</button>
            <button type="button" class="is-danger" @click="remove">{{ t('حذف المجلد', 'Delete folder') }}</button>
        </ActionBar>
    </div>
</template>
