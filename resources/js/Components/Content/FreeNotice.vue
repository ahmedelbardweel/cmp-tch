<script setup>
import { Link } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppButton from '../UI/AppButton.vue';

// A strip above the site header: tells a teacher without a subscription where they stand and what to do next.
// The plans page itself needs no button to it.
defineProps({ link: { type: Boolean, default: true } });

const { t, you } = useNames();
</script>

<template>
    <div class="border-b border-accent/30 bg-accent-soft">
        <div class="max-w-7xl mx-auto px-2.5 sm:px-6 py-2 min-h-[52px] flex items-center justify-between gap-3">
            <p class="text-sm text-ink leading-relaxed">
                <strong>{{ t('حسابك مجاني.', 'Your account is free.') }}</strong>
                {{ ' ' }}<span class="max-sm:hidden">{{ you('تحمّل الملفات المكتوب عليها «مجاني»، والاشتراك يفتح لك الباقي.', 'تحمّلين الملفات المكتوب عليها «مجاني»، والاشتراك يفتح لكِ الباقي.', 'You can download files marked "Free". A subscription opens the rest.') }}</span>
                <span class="sm:hidden">{{ t('الاشتراك يفتح لك باقي الملفات.', 'Subscribe to open more.') }}</span>
            </p>
            <Link v-if="link" href="/subscriptions" class="shrink-0"><AppButton variant="accent" size="sm" class="max-sm:min-h-10 whitespace-nowrap">{{ you('شاهد الباقات', 'شاهدي الباقات', 'See the plans') }}</AppButton></Link>
        </div>
    </div>
</template>
