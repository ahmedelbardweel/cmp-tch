<script setup>
import { computed, ref, watch } from 'vue';
import { Folder, FolderOpen, FolderPlus } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import { askConfirm } from '../../utils/confirm';
import ActionBar from '../UI/ActionBar.vue';
import AppInput from '../UI/AppInput.vue';
import FormCard from '../Form/FormCard.vue';
import FormSection from '../Form/FormSection.vue';
import SideRow from './SideRow.vue';

// The person's own folders of services, above the sections. A card is dragged onto a folder,
// or moved from its three dots, which also works on a phone.
const props = defineProps({
    // From useServiceFolders
    box: { type: Object, required: true },
    // The services of this subject, for the numbers on the folders
    types: { type: Array, required: true },
});

const { t, you, nameOf } = useNames();
const NEW = 'new';
const count = (folder) => props.types.filter((type) => folder.types.includes(type.id)).length;

// Dragging. The folder under the card lights up, and takes it in with a small jump
const over = ref('');
watch(() => props.box.dragged, () => { over.value = ''; });
const jump = (el) => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    el.animate([{ scale: 1.06 }, { scale: 0.94 }, { scale: 1.04 }, { scale: 1 }], { duration: 380, easing: 'ease-out' });
};
const drop = (id, el) => {
    const type = props.box.dragged;
    props.box.dragged = null;
    if (!type) return;
    if (id === NEW) return startNaming(null, type);
    jump(el);
    if (props.box.folderOf(type)?.id !== id) props.box.move(type, id);
};

// Naming a new folder or an old one
const name = ref('');
const startNaming = (folder, type = null) => {
    name.value = folder?.name || '';
    props.box.error = '';
    props.box.naming = { id: folder?.id, type };
};
const clean = computed(() => name.value.trim());
const wrong = computed(() => {
    if (clean.value.length > 40) return t('الاسم طويل، اجعله 40 حرفًا أو أقل', 'The name is too long: 40 letters at most');
    return props.box.folders.some((f) => f.id !== props.box.naming?.id && f.name === clean.value) ? t('لديك مجلد بهذا الاسم', 'You already have a folder with this name') : '';
});
const saveName = () => {
    const { id, type } = props.box.naming;
    const done = () => { props.box.naming = null; };
    if (id) props.box.rename(id, clean.value, done);
    else props.box.add(clean.value, type, done);
};

// Choosing the folder of one service, from its three dots
const choice = ref('');
watch(() => props.box.moving, (type) => {
    if (!type) return;
    props.box.error = '';
    if (!props.box.folders.length) {
        props.box.moving = null;
        return startNaming(null, type);
    }
    choice.value = props.box.folderOf(type)?.id || '';
});
const choices = computed(() => [...props.box.folders.map((f) => [f.id, f.name]), [NEW, t('مجلد جديد', 'New folder')]]);
const saveChoice = () => {
    const type = props.box.moving;
    const done = () => { props.box.moving = null; };
    if (choice.value !== NEW) return props.box.move(type, choice.value, done);
    done();
    startNaming(null, type);
};

const remove = async () => {
    const folder = props.box.current;
    if (await askConfirm(t(`حذف مجلد «${folder.name}»؟ تبقى خدماته وملفاتها كما هي.`, `Delete the folder "${folder.name}"? Its services and files stay.`), 'delete')) props.box.remove(folder.id);
};
const chip = 'shrink-0 min-h-[42px] px-3.5 rounded-full border text-sm inline-flex items-center gap-2 whitespace-nowrap transition cursor-pointer focus:outline-none focus-visible:border-ink-muted [&>*]:pointer-events-none';
const lit = 'bg-primary-soft border-accent text-ink font-bold scale-[1.06]';
</script>

<template>
    <!-- Stays in sight while a card from further down is dragged -->
    <div :class="['space-y-3', box.dragged ? 'sticky top-[76px] z-20 rounded-ctl bg-canvas shadow-[0_0_0_10px_var(--color-canvas)]' : '']">
        <SideRow :active="box.current?.id || ''" :items="box.folders" data-tour="folders" :aria-label="t('مجلداتي', 'My folders')" class="py-1">
            <button
                type="button"
                :class="[chip, over === NEW ? lit : ['border-dashed border-border-strong text-ink font-medium hover:bg-surface', box.dragged ? 'bg-surface' : '']]"
                @click="startNaming(null)"
                @dragenter.prevent="over = NEW"
                @dragover.prevent
                @dragleave="over === NEW && (over = '')"
                @drop.prevent="drop(NEW, $event.currentTarget)"
            ><FolderPlus class="w-4 h-4 text-accent" :stroke-width="1.75" aria-hidden="true" /><span>{{ t('مجلد جديد', 'New folder') }}</span></button>
            <button
                v-for="folder in box.folders"
                :key="folder.id"
                type="button"
                data-folder
                :aria-pressed="box.current?.id === folder.id"
                :class="[chip, over === folder.id ? lit : box.current?.id === folder.id ? 'bg-primary-soft border-border-strong text-ink font-bold' : ['bg-surface text-ink-secondary font-medium hover:border-border-strong hover:text-ink', box.dragged ? 'border-dashed border-accent/60' : 'border-border']]"
                @click="box.toggle(folder.id)"
                @dragenter.prevent="over = folder.id"
                @dragover.prevent
                @dragleave="over === folder.id && (over = '')"
                @drop.prevent="drop(folder.id, $event.currentTarget)"
            >
                <component :is="over === folder.id || box.current?.id === folder.id ? FolderOpen : Folder" class="w-4 h-4 text-accent" :stroke-width="1.75" aria-hidden="true" />
                <span class="max-w-48 truncate">{{ folder.name }}</span>
                <span :class="['text-xs tabular-nums', box.current?.id === folder.id ? 'text-accent' : 'text-ink-muted']">{{ count(folder) }}</span>
            </button>
        </SideRow>

        <div v-if="box.current" data-folder-open class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="min-w-0 text-base font-bold text-ink break-words">{{ box.current.name }}</h2>
            <ActionBar>
                <button type="button" @click="box.toggle(box.current.id)">{{ t('كل الخدمات', 'All services') }}</button>
                <button type="button" @click="startNaming(box.current)">{{ t('تعديل الاسم', 'Rename') }}</button>
                <button type="button" class="is-danger" @click="remove">{{ t('حذف المجلد', 'Delete folder') }}</button>
            </ActionBar>
        </div>

        <FormCard
            v-if="box.naming"
            :title="box.naming.id ? t('تعديل اسم المجلد', 'Rename the folder') : t('مجلد جديد', 'New folder')"
            :note="box.naming.type ? t(`توضع فيه خدمة «${nameOf(box.naming.type)}»`, `${nameOf(box.naming.type)} goes into it`) : ''"
            :submit="box.naming.id ? t('حفظ', 'Save') : t('إنشاء المجلد', 'Create folder')"
            :busy="box.busy"
            :disabled="!clean || !!wrong"
            :error="box.error"
            @submit="saveName"
            @cancel="box.naming = null"
        >
            <FormSection>
                <AppInput v-model="name" class="wide" :label="t('اسم المجلد', 'Folder name')" :placeholder="you('اكتب اسمًا، مثل: أسبوعي', 'اكتبي اسمًا، مثل: أسبوعي', 'e.g. Weekly')" :error="wrong" required />
            </FormSection>
        </FormCard>

        <FormCard
            v-if="box.moving"
            :title="t('نقل إلى مجلد', 'Move to a folder')"
            :note="nameOf(box.moving)"
            :submit="choice === NEW ? t('التالي', 'Next') : t('نقل', 'Move')"
            :busy="box.busy"
            :disabled="!choice || choice === box.folderOf(box.moving)?.id"
            :error="box.error"
            @submit="saveChoice"
            @cancel="box.moving = null"
        >
            <FormSection>
                <div role="group" :aria-label="t('المجلدات', 'Folders')" class="wide grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <button
                        v-for="[id, label] in choices"
                        :key="id"
                        type="button"
                        :aria-pressed="choice === id"
                        :class="['min-h-[48px] min-w-0 px-4 py-2 rounded-card border text-sm font-medium inline-flex items-center gap-2.5 text-start transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-accent', choice === id ? 'bg-primary border-primary text-white' : 'bg-surface border-border text-ink-secondary hover:text-ink hover:border-border-strong']"
                        @click="choice = id"
                    ><component :is="id === NEW ? FolderPlus : Folder" class="w-4 h-4 shrink-0" :stroke-width="1.75" aria-hidden="true" /><span class="min-w-0 break-words">{{ label }}</span></button>
                </div>
            </FormSection>
        </FormCard>
    </div>
</template>
