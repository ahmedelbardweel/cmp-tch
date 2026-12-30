<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';

// The accounts and their devices are two sides of one page. What was searched for stays when moving between them.
const props = defineProps({
    active: { type: String, required: true }, // users | devices
    pending: { type: Number, default: 0 },
    search: { type: String, default: '' },
});
const { t } = useNames();
const can = (p) => (usePage().props.auth?.user?.permissions || []).includes(p);
const at = (path) => (props.search ? `${path}?search=${encodeURIComponent(props.search)}` : path);
const tabs = computed(() => [
    { key: 'users', href: at('/users'), label: t('المستخدمون', 'Users'), show: can('users.view') },
    { key: 'devices', href: at('/devices'), label: t('الأجهزة', 'Devices'), show: can('devices.view'), count: props.pending },
].filter((tab) => tab.show));
</script>

<template>
    <nav v-if="tabs.length > 1" data-tour="account-tabs" :aria-label="t('المستخدمون والأجهزة', 'Users and devices')" class="flex rounded-[5px] border border-border overflow-hidden max-sm:w-full shrink-0">
        <Link
            v-for="tab in tabs"
            :key="tab.key"
            :href="tab.href"
            :aria-current="active === tab.key ? 'page' : undefined"
            :class="['min-h-[44px] px-5 max-sm:flex-1 inline-flex items-center justify-center gap-2 text-sm font-medium transition-colors', active === tab.key ? 'bg-primary text-white' : 'bg-surface text-ink-secondary hover:text-ink']"
        >
            {{ tab.label }}
            <span v-if="tab.count" class="min-w-5 h-5 px-1.5 rounded-full bg-accent text-on-accent text-xs font-bold inline-flex items-center justify-center tabular-nums" :title="t('بانتظار الاعتماد', 'Waiting for approval')">{{ tab.count }}</span>
        </Link>
    </nav>
</template>
