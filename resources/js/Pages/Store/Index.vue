<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { FileText, Search, ShoppingBag, Sparkles } from 'lucide-vue-next';
import { useLocale } from '../../composables/useLocale';
import ThemeLocaleControls from '../../Components/UI/ThemeLocaleControls.vue';
import AppButton from '../../Components/UI/AppButton.vue';

const props = defineProps({
    categories: { type: Array, default: () => [] },
    products: Object,
    filters: Object,
});

const { locale, t } = useLocale();
const search = ref(props.filters?.search || '');
const activeCategory = ref(props.filters?.category || '');

const applyFilters = (categorySlug = activeCategory.value) => {
    activeCategory.value = categorySlug;
    router.get(
        '/store',
        {
            category: categorySlug || undefined,
            search: search.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'متجر العروض التقديمية — معلم الحاسب' : 'Digital Store — cmp-tch'" />

    <div class="min-h-screen bg-canvas flex flex-col">
        <!-- Public Header -->
        <header class="sticky top-0 z-20 bg-surface/95 backdrop-blur border-b border-border">
            <div class="max-w-6xl mx-auto px-3 sm:px-6 h-16 flex items-center justify-between gap-2 sm:gap-4">
                <Link href="/" class="inline-flex items-center gap-1.5 select-none min-w-0">
                    <img src="/images/logo.png" alt="" width="36" height="36" class="h-8 w-8 sm:h-9 sm:w-9 object-contain shrink-0" />
                    <span class="font-semibold text-sm sm:text-base text-accent tracking-tight whitespace-nowrap truncate">
                        {{ t('brand.name') }}
                    </span>
                </Link>

                <nav class="hidden md:flex items-center gap-5 text-sm text-ink-secondary">
                    <Link href="/" class="hover:text-ink transition">{{ locale === 'ar' ? 'الرئيسية' : 'Home' }}</Link>
                    <Link href="/store" class="text-accent font-semibold">{{ locale === 'ar' ? 'المتجر' : 'Store' }}</Link>
                    <Link href="/news" class="hover:text-ink transition">{{ locale === 'ar' ? 'أخبار الموقع' : 'News' }}</Link>
                </nav>

                <div class="flex items-center gap-1.5 shrink-0">
                    <ThemeLocaleControls />
                    <Link
                        v-if="$page.props.auth?.user"
                        href="/dashboard"
                        class="h-9 sm:h-8 px-3 inline-flex items-center justify-center text-xs font-medium rounded-[5px] border border-border bg-surface text-ink-secondary hover:text-ink hover:bg-surface-subtle transition whitespace-nowrap"
                    >
                        {{ t('nav.dashboard') }}
                    </Link>
                    <Link
                        v-else
                        href="/login"
                        class="h-9 sm:h-8 px-3 inline-flex items-center justify-center text-xs font-medium rounded-[5px] border border-border bg-surface text-ink-secondary hover:text-ink hover:bg-surface-subtle transition whitespace-nowrap"
                    >
                        {{ t('nav.login') }}
                    </Link>
                </div>
            </div>
        </header>

        <main class="flex-1">
            <!-- Store Intro -->
            <section class="bg-surface border-b border-border py-10 sm:py-12">
                <div class="max-w-6xl mx-auto px-4 sm:px-6 space-y-6">
                    <div class="max-w-3xl space-y-2.5">
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-[5px] bg-accent-soft text-accent text-xs font-semibold border border-accent/20">
                            <ShoppingBag class="w-3.5 h-3.5 shrink-0" :stroke-width="2" />
                            <span>{{ locale === 'ar' ? 'متجر العروض والملفات الرقمية' : 'Digital Presentations Store' }}</span>
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-bold text-primary-dark">
                            {{ locale === 'ar' ? 'عروض تقديمية جاهزة لمواد الحاسب والتقنية' : 'Ready-to-Use Computer & Tech Presentations' }}
                        </h1>
                        <p class="text-sm sm:text-base text-ink-secondary leading-relaxed">
                            {{
                                locale === 'ar'
                                    ? 'عروض احترافية منظمة لمواد الذكاء الاصطناعي، الأمن السيبراني، والمواد التقنية. يمكنك الشراء والتحميل الفوري بحساب أو بدون حساب عبر بوابة Paylink.sa.'
                                    : 'Professional presentations for Artificial Intelligence, Cybersecurity, and tech courses. Instant purchase and download via Paylink.sa — no account required.'
                            }}
                        </p>
                    </div>

                    <!-- Search & Categories -->
                    <div class="space-y-3">
                        <form class="flex flex-col sm:flex-row gap-2 max-w-xl" @submit.prevent="applyFilters(activeCategory)">
                            <div class="relative flex-1">
                                <Search class="w-4 h-4 text-ink-muted absolute top-1/2 -translate-y-1/2 start-3 pointer-events-none" :stroke-width="1.75" />
                                <input
                                    v-model="search"
                                    type="search"
                                    :placeholder="locale === 'ar' ? 'ابحث عن عرض تقديمي أو مادة...' : 'Search presentations or topics...'"
                                    class="w-full min-h-[44px] rounded-[5px] border border-border bg-canvas ps-9 pe-3 text-[16px] text-ink focus:outline-none focus:border-primary"
                                />
                            </div>
                            <AppButton type="submit" variant="primary" class="min-h-[44px] sm:w-auto w-full">
                                {{ locale === 'ar' ? 'بحث' : 'Search' }}
                            </AppButton>
                        </form>

                        <div v-if="categories.length" class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                @click="applyFilters('')"
                                :class="[
                                    'min-h-[38px] px-3.5 rounded-[5px] text-xs sm:text-sm font-medium border transition cursor-pointer',
                                    activeCategory === ''
                                        ? 'bg-primary text-white border-primary'
                                        : 'bg-canvas text-ink-secondary border-border hover:bg-surface-subtle hover:text-ink',
                                ]"
                            >
                                {{ locale === 'ar' ? 'جميع التصنيفات' : 'All Categories' }}
                            </button>
                            <button
                                v-for="cat in categories"
                                :key="cat.id"
                                type="button"
                                @click="applyFilters(cat.slug)"
                                :class="[
                                    'min-h-[38px] px-3.5 rounded-[5px] text-xs sm:text-sm font-medium border transition inline-flex items-center gap-1.5 cursor-pointer',
                                    activeCategory === cat.slug
                                        ? 'bg-primary text-white border-primary'
                                        : 'bg-canvas text-ink-secondary border-border hover:bg-surface-subtle hover:text-ink',
                                ]"
                            >
                                <span>{{ locale === 'ar' ? cat.name_ar : (cat.name_en || cat.name_ar) }}</span>
                                <span class="text-[11px] opacity-75 tabular-nums">({{ cat.products_count ?? 0 }})</span>
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Products Grid -->
            <section class="py-10 sm:py-12">
                <div class="max-w-6xl mx-auto px-4 sm:px-6 space-y-8">
                    <div v-if="products?.data?.length" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                        <article
                            v-for="product in products.data"
                            :key="product.id"
                            class="bg-surface border border-border rounded-[5px] overflow-hidden flex flex-col justify-between hover:border-primary/40 transition"
                        >
                            <div>
                                <!-- Cover -->
                                <Link :href="`/store/${product.slug}`" class="block aspect-[16/9] bg-canvas border-b border-border-subtle overflow-hidden relative">
                                    <img
                                        v-if="product.cover_image_url"
                                        :src="product.cover_image_url"
                                        :alt="locale === 'ar' ? product.title_ar : (product.title_en || product.title_ar)"
                                        loading="lazy"
                                        class="w-full h-full object-cover"
                                    />
                                    <div v-else class="w-full h-full flex flex-col items-center justify-center gap-2 text-ink-muted p-4">
                                        <FileText class="w-10 h-10 text-accent/80" :stroke-width="1.5" />
                                        <span class="text-xs font-mono font-semibold uppercase tracking-wider px-2 py-0.5 rounded-[4px] bg-surface border border-border">
                                            {{ product.file_format || 'PPTX' }}
                                        </span>
                                    </div>
                                    <span
                                        v-if="product.is_featured"
                                        class="absolute top-2.5 start-2.5 inline-flex items-center gap-1 px-2 py-0.5 rounded-[4px] bg-[#A65E18] text-white text-[11px] font-semibold"
                                    >
                                        <Sparkles class="w-3 h-3" :stroke-width="2" />
                                        <span>{{ locale === 'ar' ? 'مميز' : 'Featured' }}</span>
                                    </span>
                                </Link>

                                <div class="p-4 sm:p-5 space-y-2.5">
                                    <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                                        <span v-if="product.category" class="px-2 py-0.5 rounded-[4px] bg-surface-subtle border border-border-subtle text-ink-secondary font-medium">
                                            {{ locale === 'ar' ? product.category.name_ar : (product.category.name_en || product.category.name_ar) }}
                                        </span>
                                        <span v-if="product.file_format" class="px-2 py-0.5 rounded-[4px] bg-accent-soft text-accent font-mono font-semibold uppercase">
                                            {{ product.file_format }}
                                        </span>
                                    </div>

                                    <Link :href="`/store/${product.slug}`" class="block">
                                        <h2 class="text-base sm:text-lg font-bold text-primary-dark hover:text-accent transition leading-snug line-clamp-2">
                                            {{ locale === 'ar' ? product.title_ar : (product.title_en || product.title_ar) }}
                                        </h2>
                                    </Link>

                                    <p v-if="locale === 'ar' ? product.summary_ar : (product.summary_en || product.summary_ar)" class="text-sm text-ink-secondary leading-relaxed line-clamp-2">
                                        {{ locale === 'ar' ? product.summary_ar : (product.summary_en || product.summary_ar) }}
                                    </p>
                                </div>
                            </div>

                            <div class="px-4 sm:px-5 pb-4 sm:pb-5 pt-3 border-t border-border-subtle flex items-center justify-between gap-3">
                                <div class="flex items-baseline gap-1.5 flex-wrap">
                                    <span class="text-xl font-bold text-primary-dark tabular-nums">{{ product.price }}</span>
                                    <span class="text-xs font-medium text-ink-secondary">{{ product.currency }}</span>
                                    <span v-if="product.compare_at_price && Number(product.compare_at_price) > Number(product.price)" class="text-xs text-ink-muted line-through tabular-nums">
                                        {{ product.compare_at_price }}
                                    </span>
                                </div>

                                <Link
                                    :href="`/store/${product.slug}`"
                                    class="min-h-[40px] px-4 inline-flex items-center justify-center rounded-[5px] bg-[#A65E18] hover:bg-[#8F5013] text-white text-xs sm:text-sm font-medium transition shrink-0"
                                >
                                    {{ locale === 'ar' ? 'شراء وتحميل' : 'Buy Now' }}
                                </Link>
                            </div>
                        </article>
                    </div>

                    <!-- Empty State -->
                    <div v-else class="bg-surface border border-border rounded-[5px] p-10 text-center space-y-2.5">
                        <ShoppingBag class="w-9 h-9 text-ink-muted mx-auto" :stroke-width="1.5" />
                        <p class="text-base font-semibold text-ink">
                            {{ locale === 'ar' ? 'لا توجد عروض متاحة في هذا القسم حالياً.' : 'No products found right now.' }}
                        </p>
                        <p class="text-sm text-ink-muted">
                            {{ locale === 'ar' ? 'تابعنا قريباً لإضافة عروض تقديمية جديدة للذكاء الاصطناعي والأمن السيبراني.' : 'Check back soon for new AI and Cybersecurity presentations.' }}
                        </p>
                    </div>

                    <!-- Pagination -->
                    <div v-if="products?.links?.length > 3" class="flex flex-wrap items-center justify-center gap-1.5">
                        <template v-for="(link, idx) in products.links" :key="idx">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                :class="[
                                    'min-h-[38px] px-3 rounded-[5px] border text-xs inline-flex items-center justify-center transition',
                                    link.active
                                        ? 'bg-primary text-white border-primary font-semibold'
                                        : 'bg-surface border-border text-ink-secondary hover:bg-surface-subtle',
                                ]"
                                v-html="link.label"
                            />
                            <span
                                v-else
                                class="min-h-[38px] px-3 rounded-[5px] border border-border-subtle text-xs text-ink-muted inline-flex items-center justify-center"
                                v-html="link.label"
                            />
                        </template>
                    </div>
                </div>
            </section>
        </main>
    </div>
</template>
