<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import BrandLogo from '../../Components/UI/BrandLogo.vue';
import ThemeLocaleControls from '../../Components/UI/ThemeLocaleControls.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import AppButton from '../../Components/UI/AppButton.vue';

const props = defineProps({
    post: Object,
});

const { locale } = useLocale();
const title = () => (locale.value === 'en' && props.post.title_en ? props.post.title_en : props.post.title_ar);
const body = () => (locale.value === 'en' && props.post.body_en ? props.post.body_en : props.post.body_ar);
</script>

<template>
    <Head :title="title()" />

    <div class="min-h-screen bg-canvas flex flex-col">
        <header class="sticky top-0 z-30 bg-surface/95 backdrop-blur border-b border-border">
            <div class="max-w-4xl mx-auto px-3 sm:px-6 h-16 flex items-center justify-between gap-2 sm:gap-4">
                <Link href="/" class="min-w-0">
                    <BrandLogo size="sm" />
                </Link>
                <div class="flex items-center gap-1 sm:gap-1.5 shrink-0">
                    <ThemeLocaleControls />
                    <Link
                        href="/news"
                        class="h-9 sm:h-8 px-2.5 sm:px-3 inline-flex items-center justify-center text-xs font-medium rounded-[5px] border border-border bg-surface text-ink-secondary hover:text-ink hover:bg-surface-subtle transition whitespace-nowrap"
                    >
                        {{ locale === 'ar' ? 'الأخبار' : 'News' }}
                    </Link>
                </div>
            </div>
        </header>

        <main class="flex-1 max-w-4xl w-full mx-auto px-3 sm:px-6 py-6 sm:py-10">
            <article class="bg-surface border border-border rounded-[5px] overflow-hidden">
                <img
                    v-if="post.image_url"
                    :src="post.image_url"
                    :alt="title()"
                    class="w-full max-h-96 object-cover border-b border-border"
                />

                <div class="p-4 sm:p-8 space-y-4 sm:space-y-5">
                    <div class="flex flex-wrap items-center gap-2 text-xs sm:text-sm text-ink-secondary">
                        <AppBadge v-if="post.is_pinned" variant="accent">
                            {{ locale === 'ar' ? 'خبر مثبت' : 'Pinned' }}
                        </AppBadge>
                        <span>{{ new Date(post.published_at || post.created_at).toLocaleString(locale === 'ar' ? 'ar-SA' : 'en-US', { dateStyle: 'medium', timeStyle: 'short' }) }}</span>
                        <span v-if="post.author">• {{ post.author.name }}</span>
                    </div>

                    <h1 class="text-xl sm:text-3xl font-bold text-primary-dark leading-snug break-words">
                        {{ title() }}
                    </h1>

                    <div class="text-sm sm:text-base text-ink-secondary leading-loose whitespace-pre-line break-words border-t border-border-subtle pt-5">
                        {{ body() }}
                    </div>

                    <div class="pt-4 border-t border-border-subtle">
                        <Link href="/news" class="inline-block w-full sm:w-auto">
                            <AppButton variant="secondary" class="w-full sm:w-auto min-h-[44px]">
                                {{ locale === 'ar' ? 'العودة إلى جميع الأخبار' : 'Back to All News' }}
                            </AppButton>
                        </Link>
                    </div>
                </div>
            </article>
        </main>
    </div>
</template>
