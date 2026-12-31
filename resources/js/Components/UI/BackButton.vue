<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';

// Going back, in the top bar of the phone only
defineProps({
    href: { type: String, required: true },
    label: { type: String, required: true },
});
</script>

<template>
    <Link :href="href" :aria-label="label" :title="label" class="h-10 w-10 inline-flex items-center justify-center rounded-full border border-border bg-surface text-ink-secondary hover:text-ink hover:bg-surface-subtle active:bg-primary-soft transition-colors shrink-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30">
        <ArrowRight class="w-5 h-5 ltr:rotate-180" :stroke-width="1.75" aria-hidden="true" />
    </Link>
</template>
