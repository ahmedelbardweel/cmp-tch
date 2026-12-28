<script setup>
import { Link } from '@inertiajs/vue3';
import AppIcon from './AppIcon.vue';

// A page or section to open: icon, name, one short line. `count` marks something that is waiting.
defineProps({
    href: { type: String, required: true },
    icon: { type: String, required: true },
    title: { type: String, required: true },
    note: { type: String, default: '' },
    count: { type: Number, default: 0 },
});
</script>

<template>
    <Link
        :href="href"
        :class="[
            'h-full p-3.5 flex max-sm:flex-col sm:items-center gap-3 rounded-[5px] border bg-surface transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30',
            count ? 'border-accent/40 hover:border-accent' : 'border-border hover:border-primary',
        ]"
    >
        <span :class="['shrink-0 w-10 h-10 rounded-[5px] inline-flex items-center justify-center', count ? 'bg-accent-soft text-accent' : 'bg-primary-soft text-primary-dark']">
            <AppIcon :name="icon" size="w-5 h-5" />
        </span>
        <span class="min-w-0">
            <span class="block text-sm font-bold text-ink leading-relaxed"><span v-if="count" class="text-accent tabular-nums">{{ count }}</span> {{ title }}</span>
            <span v-if="note" class="block text-xs text-ink-secondary leading-relaxed mt-0.5">{{ note }}</span>
        </span>
    </Link>
</template>
