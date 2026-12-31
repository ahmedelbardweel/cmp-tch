<script setup>
import { Link } from '@inertiajs/vue3';
import BrandLogo from '../Components/UI/BrandLogo.vue';
import ThemeToggle from '../Components/UI/ThemeToggle.vue';

/**
 * Shared frame of the sign-in and sign-up pages. On a phone the form fills the
 * screen and starts at the top, so the keyboard does not cover it; from the sm
 * breakpoint up it is a centred card.
 */
defineProps({
    title: { type: String, default: '' },
    subtitle: { type: String, default: '' },
    width: { type: String, default: 'max-w-md' },
});
</script>

<template>
    <div class="auth-page min-h-dvh flex flex-col">
        <header class="w-full max-w-5xl mx-auto flex items-center justify-between gap-3 px-5 py-3 sm:p-4 border-b border-border-subtle sm:border-0">
            <Link href="/" class="sm:invisible min-h-[44px] inline-flex items-center"><BrandLogo size="md" /></Link>
            <ThemeToggle class="auth-controls" />
        </header>

        <main class="flex-1 flex flex-col sm:items-center sm:justify-center px-5 pt-7 pb-10 sm:p-6">
            <div :class="['w-full sm:space-y-5', width]">
                <div class="hidden sm:flex justify-center">
                    <Link href="/"><BrandLogo size="lg" :show-title="false" /></Link>
                </div>

                <section class="min-w-0 sm:bg-surface sm:border sm:border-border sm:rounded-card sm:shadow-[inset_0_1px_0_rgb(255_255_255/0.5),0_24px_50px_-30px_rgb(20_30_30/0.5)]">
                    <div v-if="title" class="mb-6 sm:mb-0 sm:px-5 sm:py-4 sm:border-b sm:border-border-subtle">
                        <h1 class="text-2xl sm:text-base font-semibold text-ink leading-snug break-words">{{ title }}</h1>
                        <p v-if="subtitle" class="mt-1.5 sm:mt-0.5 text-sm sm:text-xs text-ink-secondary sm:text-ink-muted leading-relaxed break-words">{{ subtitle }}</p>
                    </div>

                    <div class="sm:p-5">
                        <div v-if="$slots.alert" class="space-y-3 mb-5 empty:hidden"><slot name="alert" /></div>
                        <slot />
                    </div>
                </section>
            </div>
        </main>
    </div>
</template>

<style scoped>
/* Comfortable touch sizes on phones, without changing the shared components elsewhere */
@media (max-width: 639px) {
    .auth-page :deep(input:not([type='checkbox']):not([type='radio'])),
    .auth-page :deep(form button[type='submit']) {
        min-height: 48px;
    }

    .auth-page :deep(form button[type='submit']) {
        font-size: 16px;
    }

    .auth-controls :deep(button) {
        min-width: 44px;
        height: 44px;
    }
}
</style>
