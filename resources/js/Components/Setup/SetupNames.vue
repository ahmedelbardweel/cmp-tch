<script setup>
import { router } from '@inertiajs/vue3';
import { X } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import { askConfirm } from '../../utils/confirm';

// The names of a list. Only a name that nothing depends on can be removed here.
const props = defineProps({
    items: { type: Array, required: true },
    url: { type: String, required: true },
    used: { type: Array, default: () => [] },
});

const { t, nameOf } = useNames();
const remove = async (item) => {
    if (await askConfirm(t(`حذف «${nameOf(item)}»؟`, `Delete "${nameOf(item)}"?`))) router.delete(`${props.url}/${item.id}`, { preserveScroll: true });
};
</script>

<template>
    <ul v-if="items.length" class="flex flex-wrap gap-2">
        <li v-for="item in items" :key="item.id" class="min-h-[40px] ps-3 pe-1 inline-flex items-center gap-1 rounded-[5px] border border-border bg-canvas text-sm text-ink">
            <span class="pe-2">{{ nameOf(item) }}</span>
            <button
                v-if="!used.includes(item.id)"
                type="button"
                :aria-label="t(`حذف ${nameOf(item)}`, `Delete ${nameOf(item)}`)"
                class="w-8 h-8 inline-flex items-center justify-center rounded-[5px] text-ink-muted hover:text-danger hover:bg-surface-subtle transition-colors cursor-pointer"
                @click="remove(item)"
            ><X class="w-4 h-4" :stroke-width="1.75" aria-hidden="true" /></button>
        </li>
    </ul>
</template>
