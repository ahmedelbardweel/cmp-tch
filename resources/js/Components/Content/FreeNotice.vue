<script setup>
import { Link } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppButton from '../UI/AppButton.vue';
import TopStrip from '../UI/TopStrip.vue';

// Tells a teacher without a subscription where they stand and what to do next.
// The plans page itself needs no button to it.
defineProps({ link: { type: Boolean, default: true } });

const { t, you } = useNames();
</script>

<template>
    <TopStrip name="free-notice">
        <strong>{{ t('حساب مجاني.', 'Your account is free.') }}</strong>
        {{ ' ' }}<span class="max-sm:hidden">{{ you('تحمّل «المجاني»، والاشتراك يفتح الباقي.', 'تحمّلين «المجاني»، والاشتراك يفتح الباقي.', 'You can download files marked "Free". A subscription opens the rest.') }}</span>
        <span class="sm:hidden">{{ t('الاشتراك يفتح الباقي.', 'Subscribe to open more.') }}</span>
        <template #action>
            <Link v-if="link" href="/subscriptions"><AppButton action="subscribe" size="sm" class="max-sm:min-h-10 whitespace-nowrap">{{ you('شاهد الباقات', 'شاهدي الباقات', 'See the plans') }}</AppButton></Link>
        </template>
    </TopStrip>
</template>
