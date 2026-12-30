<script setup>
import { ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { X } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import AppButton from '../UI/AppButton.vue';

// A strip above the site header: tells a teacher without a subscription where they stand and what to do next.
// The plans page itself needs no button to it.
defineProps({ link: { type: Boolean, default: true } });

const { t, you } = useNames();

// Closed until the site is opened again: the browser forgets this when the tab is closed
const key = `free-notice-closed-${usePage().props.auth.user.id}`;
const closed = ref(false);
try {
    closed.value = sessionStorage.getItem(key) === '1';
} catch {
    // Storage is blocked: the strip simply shows on every page
}

const close = () => {
    closed.value = true;
    try {
        sessionStorage.setItem(key, '1');
    } catch {
        // Same: closed on this page only
    }
};
</script>

<template>
    <div v-if="!closed" class="border-b border-accent/30 bg-accent-soft">
        <div class="max-w-7xl mx-auto px-2.5 sm:px-6 py-2 min-h-[52px] flex items-center justify-between gap-3">
            <p class="text-sm text-ink leading-relaxed">
                <strong>{{ t('حسابك مجاني.', 'Your account is free.') }}</strong>
                {{ ' ' }}<span class="max-sm:hidden">{{ you('تحمّل الملفات المكتوب عليها «مجاني»، والاشتراك يفتح لك الباقي.', 'تحمّلين الملفات المكتوب عليها «مجاني»، والاشتراك يفتح لكِ الباقي.', 'You can download files marked "Free". A subscription opens the rest.') }}</span>
                <span class="sm:hidden">{{ t('الاشتراك يفتح لك باقي الملفات.', 'Subscribe to open more.') }}</span>
            </p>
            <div class="shrink-0 flex items-center gap-1 sm:gap-2">
                <Link v-if="link" href="/subscriptions"><AppButton variant="accent" size="sm" class="max-sm:min-h-10 whitespace-nowrap">{{ you('شاهد الباقات', 'شاهدي الباقات', 'See the plans') }}</AppButton></Link>
                <button type="button" class="h-10 w-10 inline-flex items-center justify-center rounded-[5px] text-ink-secondary hover:text-ink hover:bg-accent/10 cursor-pointer focus-visible:outline-2 focus-visible:outline-accent" :aria-label="t('إغلاق الشريط', 'Close')" @click="close">
                    <X class="h-4 w-4" :stroke-width="1.75" aria-hidden="true" />
                </button>
            </div>
        </div>
    </div>
</template>
