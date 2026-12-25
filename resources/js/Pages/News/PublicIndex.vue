<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import BrandLogo from '../../Components/UI/BrandLogo.vue';
import ThemeLocaleControls from '../../Components/UI/ThemeLocaleControls.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import AppPagination from '../../Components/UI/AppPagination.vue';

const props = defineProps({
    posts: Object,
    filters: Object,
});

const { locale, t } = useLocale();
const search = ref(props.filters?.search || '');

const applySearch = () => {
    router.get('/news', { search: search.value }, { preserveState: true, replace: true });
};

const postTitle = (p) => (locale.value === 'en' && p.title_en ? p.title_en : p.title_ar);
const postExcerpt = (p) => {
    if (locale.value === 'en' && p.excerpt_en) return p.excerpt_en;
    if (p.excerpt_ar) return p.excerpt_ar;
    const body = locale.value === 'en' && p.body_en ? p.body_en : p.body_ar;
    return body ? body.slice(0, 140) + (body.length > 140 ? '...' : '') : '';
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'أخبار الموقع — معلم الحاسب' : 'Site News — Computer Teacher'" />

    <div class="min-h-screen bg-canvas flex flex-col">
        <!-- Header -->
        <header class="sticky top-0 z-30 bg-surface/95 backdrop-blur border-b border-border">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
                <Link href="/">
                    <BrandLogo />
                </Link>

                <div class="flex items-center gap-1.5">
                    <ThemeLocaleControls />
                    <Link
                        href="/"
                        class="h-8 px-3 inline-flex items-center justify-center text-xs font-medium rounded-[5px] border border-border bg-surface text-ink-secondary hover:text-ink hover:bg-surface-subtle transition"
                    >
                        {{ t('nav.home') }}
                    </Link>
                    <Link
                        :href="$page.props.auth?.user ? '/dashboard' : '/login'"
                        class="h-8 px-3 inline-flex items-center justify-center text-xs font-medium rounded-[5px] border border-border bg-surface text-ink-secondary hover:text-ink hover:bg-surface-subtle transition"
                    >
                        {{ $page.props.auth?.user ? t('nav.dashboard') : t('nav.login') }}
                    </Link>
                </div>
            </div>
        </header>

        <!-- Content -->
        <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 py-10 space-y-8">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-primary-dark">
                        {{ locale === 'ar' ? 'أخبار الموقع' : 'Site News' }}
                    </h1>
                    <p class="text-sm text-ink-secondary mt-1">
                        {{ locale === 'ar' ? 'أحدث الإعلانات والتحديثات الرسمية لمنصة معلم الحاسب' : 'Latest announcements and official updates from Computer Teacher' }}
                    </p>
                </div>

                <form @submit.prevent="applySearch" class="flex items-center gap-2 w-full sm:w-80">
                    <div class="flex-1">
                        <AppInput
                            v-model="search"
                            :placeholder="locale === 'ar' ? 'ابحث في الأخبار...' : 'Search news...'"
                        />
                    </div>
                    <AppButton type="submit" variant="secondary">
                        {{ locale === 'ar' ? 'بحث' : 'Search' }}
                    </AppButton>
                </form>
            </div>

            <!-- News Grid -->
            <div v-if="posts.data.length" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                <Link
                    v-for="post in posts.data"
                    :key="post.id"
                    :href="`/news/${post.slug}`"
                    class="group bg-surface border border-border rounded-[5px] overflow-hidden flex flex-col hover:border-border-strong transition"
                >
                    <div v-if="post.image_url" class="h-44 w-full bg-surface-subtle overflow-hidden border-b border-border-subtle">
                        <img
                            :src="post.image_url"
                            :alt="postTitle(post)"
                            class="w-full h-full object-cover group-hover:scale-[1.02] transition-transform duration-300"
                        />
                    </div>

                    <div class="p-5 flex-1 flex flex-col justify-between space-y-4">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2 text-xs text-ink-muted">
                                <span>{{ new Date(post.published_at || post.created_at).toLocaleDateString() }}</span>
                                <AppBadge v-if="post.is_pinned" variant="accent">
                                    {{ locale === 'ar' ? 'مثبت' : 'Pinned' }}
                                </AppBadge>
                            </div>

                            <h2 class="text-base font-bold text-primary-dark group-hover:text-accent transition line-clamp-2">
                                {{ postTitle(post) }}
                            </h2>

                            <p class="text-sm text-ink-secondary line-clamp-3 leading-relaxed">
                                {{ postExcerpt(post) }}
                            </p>
                        </div>

                        <span class="text-xs font-medium text-primary group-hover:underline">
                            {{ locale === 'ar' ? 'قراءة المزيد ←' : 'Read more →' }}
                        </span>
                    </div>
                </Link>
            </div>

            <div v-else class="bg-surface border border-border rounded-[5px] p-12 text-center text-sm text-ink-muted">
                {{ locale === 'ar' ? 'لا توجد أخبار منشورة حالياً.' : 'No news articles published yet.' }}
            </div>

            <div class="bg-surface border border-border rounded-[5px]" v-if="posts.last_page > 1">
                <AppPagination :paginator="posts" />
            </div>
        </main>
    </div>
</template>
