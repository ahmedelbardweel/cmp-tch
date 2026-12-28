<script setup>
import { Link } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppButton from '../UI/AppButton.vue';

// Tells a teacher without a subscription where they stand and what to do next.
// The plans page itself needs no button to it.
defineProps({ link: { type: Boolean, default: true } });

const { t } = useNames();
</script>

<template>
    <div class="rounded-[5px] border border-accent/30 bg-accent-soft px-3 sm:px-4 py-3 flex items-center justify-between gap-3">
        <p class="text-sm text-ink leading-relaxed">
            <strong>{{ t('حسابك مجاني.', 'Your account is free.') }}</strong>
            {{ t('تحمّل الملفات المكتوب عليها «مجاني»، والاشتراك يفتح لك الباقي.', 'You can download files marked "Free". A subscription opens the rest.') }}
        </p>
        <Link v-if="link" href="/subscriptions" class="shrink-0"><AppButton variant="accent" class="max-sm:px-3 whitespace-nowrap">{{ t('شاهد الباقات', 'See the plans') }}</AppButton></Link>
    </div>
</template>
