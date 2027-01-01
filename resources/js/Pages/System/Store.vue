<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Store } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppCard from '../../Components/UI/AppCard.vue';

// One button: the store is there for everyone, or for no one
const page = usePage();
const { t } = useNames();
const open = computed(() => page.props.storeOpen);
const busy = ref(false);
const change = () => router.put('/system/store', { open: !open.value }, {
    preserveScroll: true,
    onStart: () => { busy.value = true; },
    onFinish: () => { busy.value = false; },
});
</script>

<template>
    <Head :title="t('تفعيل المتجر', 'Store status')" />

    <AppLayout :title="t('تفعيل المتجر', 'Store status')" icon="store">
        <template #actions>
            <Link href="/store-management"><AppButton action="view" size="sm" class="min-h-[42px] sm:min-h-0">{{ t('المنتجات', 'Products') }}</AppButton></Link>
        </template>

        <AppCard>
            <div class="flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-5" data-tour="store-switch">
                <span :class="['shrink-0 w-14 h-14 rounded-ctl flex items-center justify-center transition-colors', open ? 'bg-success-soft text-success' : 'bg-surface-subtle text-ink-muted']"><Store class="w-7 h-7" :stroke-width="1.75" aria-hidden="true" /></span>
                <div class="min-w-0 flex-1 space-y-1.5" aria-live="polite">
                    <p class="flex flex-wrap items-center gap-2 text-base font-bold text-ink">{{ open ? t('المتجر ظاهر للجميع', 'The store is open') : t('المتجر مخفي عن الجميع', 'The store is hidden') }} <AppBadge :variant="open ? 'success' : 'neutral'">{{ open ? t('مفعّل', 'On') : t('متوقف', 'Off') }}</AppBadge></p>
                    <p class="text-sm text-ink-secondary leading-relaxed">{{ open
                        ? t('يراه الزوار والمعلمون ويشترون منه. إخفاؤه يزيل صفحاته وروابطه من الموقع كله.', 'Visitors and teachers see it and buy from it. Hiding it removes its pages and links from the whole site.')
                        : t('لا يظهر لأي زائر أو معلم، ولا يمكن الشراء منه. المنتجات محفوظة، ومن اشترى من قبل يصل إلى ملفاته.', 'No visitor or teacher sees it or can buy. The products are kept, and earlier buyers can still get their files.') }}</p>
                </div>
                <AppButton :action="open ? 'hide' : 'publish'" :variant="open ? 'danger' : 'primary'" :loading="busy" :disabled="busy" class="min-h-[44px] max-sm:w-full shrink-0" @click="change">{{ open ? t('إخفاء المتجر', 'Hide the store') : t('تفعيل المتجر', 'Open the store') }}</AppButton>
            </div>
        </AppCard>
    </AppLayout>
</template>
