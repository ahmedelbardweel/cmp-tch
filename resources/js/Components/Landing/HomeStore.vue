<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, ShoppingBag } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import HomeSection from './HomeSection.vue';

defineProps({ products: { type: Array, default: () => [] } });
const { t, titleOf } = useNames();
</script>

<template>
    <HomeSection id="store" :label="t('متجر المعلم', 'Teacher store')" :title="t('حقائب تشتريها مرة واحدة', 'Packs you buy once')" :text="t('ملفات جاهزة للتحميل فور الدفع، بحساب أو بدونه.', 'Files ready to download once paid, with or without an account.')">
        <div class="grid gap-3 sm:gap-4 md:grid-cols-3">
            <Link v-for="product in products" :key="product.id" :href="`/store/${product.slug}`" class="card-link rounded-card border border-border bg-surface p-4 sm:p-5 flex flex-col min-w-0">
                <img v-if="product.cover_image_url" :src="product.cover_image_url" alt="" loading="lazy" class="mb-3 w-full aspect-[16/9] object-cover rounded-mini" />
                <span v-else class="home-tile text-accent"><ShoppingBag class="w-[18px] h-[18px]" :stroke-width="1.75" aria-hidden="true" /></span>
                <span class="mt-2 text-lg sm:text-[20px] font-bold text-primary-dark leading-relaxed">{{ titleOf(product) }}</span>
                <span class="mt-0.5 flex-1 text-[15px] sm:text-[16px] text-ink-secondary leading-[1.85] line-clamp-2">{{ t(product.summary_ar, product.summary_en || product.summary_ar) }}</span>
                <span class="mt-3 flex flex-wrap items-center justify-between gap-2">
                    <span class="flex items-baseline gap-1.5">
                        <span class="text-[23px] font-bold text-primary-dark tabular-nums">{{ product.price }}</span>
                        <span class="text-sm text-ink-secondary">{{ t('ر.س', 'SAR') }}</span>
                        <s v-if="Number(product.compare_at_price) > Number(product.price)" class="text-sm text-ink-muted tabular-nums">{{ product.compare_at_price }}</s>
                    </span>
                    <span class="inline-flex items-center gap-2 text-[15px] sm:text-[16px] font-semibold text-accent">{{ t('التفاصيل', 'Details') }}<ArrowLeft class="w-4 h-4 ltr:rotate-180" :stroke-width="2" aria-hidden="true" /></span>
                </span>
            </Link>
        </div>
        <Link href="/store" class="mt-4 sm:mt-5 home-btn max-sm:w-full border border-border-strong text-ink hover:bg-surface">{{ t('كل منتجات المتجر', 'Everything in the store') }}</Link>
    </HomeSection>
</template>
