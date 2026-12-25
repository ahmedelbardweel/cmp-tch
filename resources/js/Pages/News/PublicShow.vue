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
            <div class="max-w-4xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
                <Link href="/">
                    <BrandLogo />
                </Link>
                <div class="flex items-center gap-1.5">
                    <ThemeLocaleControls />
                    <Link href="/news">
                        <AppButton variant="secondary" size="sm">
                            {{ locale === 'ar' ? 'جميع الأخبار' : 'All News' }}
                        </AppButton>
                    </Link>
                </div>
            </div>
        </header>

        <main class="flex-1 max-w-4xl w-full mx-auto px-4 sm:px-6 py-10">
            <article class="bg-surface border border-border rounded-[5px] overflow-hidden">
                <img
                    v-if="post.image_url"
                    :src="post.image_url"
                    :alt="title()"
                    class="w-full max-h-96 object-cover border-b border-border"
                />

                <div class="p-6 sm:p-8 space-y-5">
                    <div class="flex flex-wrap items-center gap-2 text-xs text-ink-muted">
                        <AppBadge v-if="post.is_pinned" variant="accent">
                            {{ locale === 'ar' ? 'خبر مثبت' : 'Pinned' }}
                        </AppBadge>
                        <span>{{ new Date(post.published_at || post.created_at).toLocaleString() }}</span>
                        <span v-if="post.author">• {{ post.author.name }}</span>
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-bold text-primary-dark leading-snug">
                        {{ title() }}
                    </h1>

                    <div class="text-sm sm:text-base text-ink-secondary leading-loose whitespace-pre-line border-t border-border-subtle pt-5">
                        {{ body() }}
                    </div>
                </div>
            </article>
        </main>
    </div>
</template>
