<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, Calendar, Newspaper, Search, X } from 'lucide-vue-next';
import { useLocale } from '../../composables/useLocale';
import BrandLogo from '../../Components/UI/BrandLogo.vue';
import ThemeLocaleControls from '../../Components/UI/ThemeLocaleControls.vue';
import AppAlert from '../../Components/UI/AppAlert.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import AppPagination from '../../Components/UI/AppPagination.vue';

const props = defineProps({
    posts: Object,
    filters: Object,
});

const { locale, t } = useLocale();
const search = ref(props.filters?.search || '');
const isSearching = ref(false);
const searchError = ref('');

const hasSearch = computed(() => Boolean((props.filters?.search || '').trim()));

const applySearch = () => {
    searchError.value = '';
    router.get(
        '/news',
        { search: search.value.trim() },
        {
            preserveState: true,
            replace: true,
            onStart: () => {
                isSearching.value = true;
            },
            onFinish: () => {
                isSearching.value = false;
            },
            onError: () => {
                searchError.value =
                    locale.value === 'ar'
                        ? 'تعذر تحميل نتائج البحث. يرجى المحاولة مجدداً.'
                        : 'Could not load search results. Please try again.';
            },
        },
    );
};

const clearSearch = () => {
    search.value = '';
    applySearch();
};

const postTitle = (p) => (locale.value === 'en' && p.title_en ? p.title_en : p.title_ar);
const postExcerpt = (p) => {
    if (locale.value === 'en' && p.excerpt_en) return p.excerpt_en;
    if (p.excerpt_ar) return p.excerpt_ar;
    const body = locale.value === 'en' && p.body_en ? p.body_en : p.body_ar;
    return body ? body.slice(0, 140) + (body.length > 140 ? '...' : '') : '';
};

const formatDate = (value) => {
    if (!value) return '';
    try {
        return new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-SA' : 'en-US', {
            dateStyle: 'medium',
        }).format(new Date(value));
    } catch {
        return value;
    }
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'أخبار الموقع — معلم الحاسب' : 'Site News — cmp-tch'" />

    <div class="min-h-screen bg-canvas flex flex-col">
        <!-- Header (320px-safe, no wrapping on Dashboard/Login button) -->
        <header class="sticky top-0 z-30 bg-surface/95 backdrop-blur border-b border-border">
            <div class="max-w-6xl mx-auto px-2.5 sm:px-6 h-16 flex items-center justify-between gap-2 sm:gap-4">
                <Link href="/" class="min-w-0 shrink">
                    <BrandLogo size="sm" />
                </Link>

                <div class="flex items-center gap-1 sm:gap-1.5 shrink-0">
                    <ThemeLocaleControls />
                    <Link
                        href="/"
                        class="hidden sm:inline-flex h-8 px-3 items-center justify-center text-xs font-medium rounded-[5px] border border-border bg-surface text-ink-secondary hover:text-ink hover:bg-surface-subtle transition whitespace-nowrap"
                    >
                        {{ t('nav.home') }}
                    </Link>
                    <Link
                        :href="$page.props.auth?.user ? '/dashboard' : '/login'"
                        class="h-9 sm:h-8 px-2.5 sm:px-3 inline-flex items-center justify-center text-xs font-medium rounded-[5px] border border-border bg-surface text-ink-secondary hover:text-ink hover:bg-surface-subtle transition whitespace-nowrap shrink-0"
                    >
                        {{ $page.props.auth?.user ? t('nav.dashboard') : t('nav.login') }}
                    </Link>
                </div>
            </div>
        </header>

        <!-- Content -->
        <main class="flex-1 max-w-6xl w-full mx-auto px-3 sm:px-6 py-6 sm:py-10 space-y-6 sm:space-y-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div class="space-y-1.5">
                    <h1 class="text-2xl sm:text-3xl font-bold text-primary-dark">
                        {{ locale === 'ar' ? 'أخبار الموقع' : 'Site News' }}
                    </h1>
                    <p class="text-sm sm:text-base text-ink-secondary leading-relaxed">
                        {{ locale === 'ar' ? 'أحدث الإعلانات والتحديثات الرسمية لمنصة معلم الحاسب' : 'Latest announcements and official updates from cmp-tch' }}
                    </p>
                </div>

                <form @submit.prevent="applySearch" class="w-full md:w-96 space-y-1.5">
                    <label for="public-news-search" class="block text-sm font-medium text-ink">
                        {{ locale === 'ar' ? 'البحث في الأخبار' : 'Search News' }}
                    </label>
                    <div class="flex flex-col min-[380px]:flex-row items-stretch min-[380px]:items-center gap-2">
                        <div class="relative flex-1 min-w-0">
                            <input
                                id="public-news-search"
                                v-model="search"
                                type="search"
                                :placeholder="locale === 'ar' ? 'اكتب كلمة للبحث...' : 'Search articles...'"
                                class="w-full min-h-[44px] rounded-[5px] border border-border bg-surface px-3.5 py-2 text-[16px] text-ink placeholder:text-ink-muted focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/15"
                            />
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <AppButton type="submit" variant="primary" :disabled="isSearching" class="flex-1 min-[380px]:flex-initial min-h-[44px] px-4">
                                <Search class="w-4 h-4 shrink-0" :stroke-width="1.75" />
                                <span>{{ isSearching ? (locale === 'ar' ? 'جاري البحث...' : 'Searching...') : (locale === 'ar' ? 'بحث' : 'Search') }}</span>
                            </AppButton>
                            <AppButton
                                v-if="hasSearch"
                                type="button"
                                variant="secondary"
                                class="min-h-[44px] px-3"
                                :aria-label="locale === 'ar' ? 'مسح البحث' : 'Clear search'"
                                @click="clearSearch"
                            >
                                <X class="w-4 h-4" :stroke-width="1.75" />
                            </AppButton>
                        </div>
                    </div>
                </form>
            </div>

            <AppAlert v-if="searchError" variant="danger">{{ searchError }}</AppAlert>

            <!-- Loading Indicator -->
            <div v-if="isSearching" class="bg-surface border border-border rounded-[5px] p-8 text-center text-sm text-ink-secondary">
                {{ locale === 'ar' ? 'جاري تحميل الأخبار...' : 'Loading articles...' }}
            </div>

            <!-- News Grid -->
            <div v-else-if="posts?.data?.length" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                <Link
                    v-for="post in posts.data"
                    :key="post.id"
                    :href="`/news/${post.slug}`"
                    class="group bg-surface border border-border rounded-[5px] overflow-hidden flex flex-col hover:border-border-strong transition"
                >
                    <div v-if="post.image_url" class="aspect-[16/9] w-full bg-surface-subtle overflow-hidden border-b border-border-subtle">
                        <img
                            :src="post.image_url"
                            :alt="postTitle(post)"
                            loading="lazy"
                            class="w-full h-full object-cover group-hover:scale-[1.02] transition-transform duration-300"
                        />
                    </div>

                    <div class="p-4 sm:p-5 flex-1 flex flex-col justify-between space-y-4">
                        <div class="space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-ink-secondary">
                                <span class="inline-flex items-center gap-1">
                                    <Calendar class="w-3.5 h-3.5 text-ink-muted shrink-0" :stroke-width="1.75" />
                                    {{ formatDate(post.published_at || post.created_at) }}
                                </span>
                                <AppBadge v-if="post.is_pinned" variant="accent">
                                    {{ locale === 'ar' ? 'مثبت' : 'Pinned' }}
                                </AppBadge>
                            </div>

                            <h2 class="text-base sm:text-lg font-bold text-primary-dark group-hover:text-accent transition line-clamp-2 leading-snug">
                                {{ postTitle(post) }}
                            </h2>

                            <p class="text-sm text-ink-secondary line-clamp-3 leading-relaxed">
                                {{ postExcerpt(post) }}
                            </p>
                        </div>

                        <div class="pt-3 border-t border-border-subtle flex items-center justify-between text-xs sm:text-sm font-medium text-accent">
                            <span>{{ locale === 'ar' ? 'قراءة التفاصيل' : 'Read more' }}</span>
                            <ArrowLeft v-if="locale === 'ar'" class="w-4 h-4 group-hover:-translate-x-0.5 transition-transform" :stroke-width="1.75" />
                            <ArrowRight v-else class="w-4 h-4 group-hover:translate-x-0.5 transition-transform" :stroke-width="1.75" />
                        </div>
                    </div>
                </Link>
            </div>

            <!-- Clear Empty / No Results State -->
            <div v-else class="bg-surface border border-border rounded-[5px] py-10 px-5 text-center space-y-3">
                <div class="w-12 h-12 rounded-[5px] bg-surface-subtle border border-border mx-auto flex items-center justify-center text-ink-secondary">
                    <Newspaper class="w-5 h-5" :stroke-width="1.75" />
                </div>
                <h2 class="text-base sm:text-lg font-semibold text-ink">
                    {{
                        hasSearch
                            ? (locale === 'ar' ? 'لا توجد أخبار مطابقة لبحثك' : 'No matching news articles')
                            : (locale === 'ar' ? 'لا توجد أخبار منشورة حالياً' : 'No news articles published yet')
                    }}
                </h2>
                <p class="text-sm text-ink-secondary max-w-md mx-auto leading-relaxed">
                    {{
                        hasSearch
                            ? (locale === 'ar' ? 'جرّب استخدام كلمات أخرى أو مسح البحث لعرض جميع الأخبار المنشورة.' : 'Try different keywords or clear your search to view all published articles.')
                            : (locale === 'ar' ? 'سيتم نشر الإعلانات الرسمية وتحديثات المناهج والباقات هنا فور توفرها.' : 'Official announcements, curriculum releases, and platform updates will appear here.')
                    }}
                </p>
                <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                    <AppButton v-if="hasSearch" variant="primary" class="min-h-[44px]" @click="clearSearch">
                        {{ locale === 'ar' ? 'مسح البحث' : 'Clear Search' }}
                    </AppButton>
                    <Link href="/">
                        <AppButton variant="secondary" class="min-h-[44px]">
                            {{ locale === 'ar' ? 'العودة إلى الرئيسية' : 'Back to Home' }}
                        </AppButton>
                    </Link>
                </div>
            </div>

            <div class="bg-surface border border-border rounded-[5px]" v-if="posts?.last_page > 1">
                <AppPagination :paginator="posts" />
            </div>
        </main>
    </div>
</template>
