<script setup>
defineProps({
    items: {
        type: Array,
        default: () => [],
    },
    activeKey: {
        type: String,
        default: '',
    },
});

defineEmits(['select']);
</script>

<template>
    <nav class="bg-surface border border-border rounded-[5px] p-1.5 space-y-1">
        <button
            v-for="item in items"
            :key="item.key"
            type="button"
            @click="$emit('select', item.key)"
            :class="[
                'w-full flex items-center justify-between gap-2 px-3 py-2 text-sm rounded-[5px] transition-colors duration-150 cursor-pointer text-start',
                activeKey === item.key
                    ? 'bg-primary-soft text-primary-dark font-medium'
                    : 'text-ink-secondary hover:bg-surface-subtle hover:text-ink',
            ]"
        >
            <span class="truncate">{{ item.label }}</span>
            <span
                v-if="item.badge"
                class="text-xs px-1.5 py-0.5 rounded-[5px] border border-border bg-surface text-ink-muted"
            >
                {{ item.badge }}
            </span>
        </button>
    </nav>
</template>
