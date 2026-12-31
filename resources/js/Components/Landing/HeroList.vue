<script setup>
// The picture of a slide: a sheet with a few lines of what the reader will find
defineProps({
    icon: { type: [Object, Function], required: true },
    title: { type: String, required: true },
    // [{ icon, name, note }]
    rows: { type: Array, required: true },
});
</script>

<template>
    <div class="w-full max-w-md mx-auto rounded-[5px] border border-border bg-surface shadow-[0_24px_60px_-24px_rgb(20_25_25/0.5)] overflow-hidden select-none">
        <p class="logo-panel bg-surface px-4 sm:px-5 h-14 flex items-center gap-3 text-base font-bold text-ink">
            <component :is="icon" class="w-5 h-5 text-accent" :stroke-width="1.75" aria-hidden="true" />
            {{ title }}
        </p>
        <ul class="p-3 sm:p-4 space-y-2.5" data-still>
            <li v-for="row in rows" :key="row.name" class="min-h-[56px] rounded-[5px] border border-border-subtle bg-canvas px-3 sm:px-4 py-2 flex items-center gap-3">
                <span class="w-9 h-9 shrink-0 rounded-[5px] bg-accent-soft text-accent inline-flex items-center justify-center"><component :is="row.icon" class="w-[18px] h-[18px]" :stroke-width="1.75" aria-hidden="true" /></span>
                <span class="flex-1 min-w-0 truncate text-[15px] font-semibold text-ink">{{ row.name }}</span>
                <span v-if="row.note" class="shrink-0 text-sm font-semibold text-accent tabular-nums">{{ row.note }}</span>
            </li>
        </ul>
    </div>
</template>
