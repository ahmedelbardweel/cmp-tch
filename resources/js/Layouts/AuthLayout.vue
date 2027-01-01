<script setup>
import { Link } from '@inertiajs/vue3';
import BrandLogo from '../Components/UI/BrandLogo.vue';
import ThemeToggle from '../Components/UI/ThemeToggle.vue';
import { useNames } from '../composables/useNames';

/**
 * Shared frame of the sign-in and sign-up pages. On a phone the form fills the
 * screen and starts at the top, so the keyboard does not cover it; on a tablet it
 * is a centred card; on a computer it takes half the screen, beside a picture.
 * The spaces follow the height of the screen, so a page fits without scrolling.
 */
defineProps({
    title: { type: String, default: '' },
    subtitle: { type: String, default: '' },
    width: { type: String, default: 'max-w-md' },
    // A form in parts: the part shown, and how many there are
    step: { type: Number, default: 0 },
    steps: { type: Number, default: 0 },
});

const { t } = useNames();
</script>

<template>
    <div class="auth-page min-h-dvh flex flex-col lg:h-dvh lg:grid lg:grid-cols-2">
        <div class="auth-side flex-1 min-w-0 flex flex-col lg:min-h-0 lg:overflow-y-auto">
            <header class="w-full max-w-5xl mx-auto flex items-center justify-between gap-3 px-5 py-3 sm:p-4 lg:px-8 border-b border-border-subtle sm:border-0">
                <Link href="/" class="sm:invisible lg:visible min-h-[44px] inline-flex items-center"><BrandLogo size="md" /></Link>
                <ThemeToggle class="auth-controls" />
            </header>

            <main class="auth-main flex-1 flex flex-col sm:items-center sm:justify-center px-5 sm:p-6 lg:px-8 lg:pt-0">
                <div :class="['w-full sm:space-y-5 lg:max-w-[500px] min-[1700px]:max-w-[580px]!', width]">
                    <div class="hidden sm:flex lg:hidden justify-center">
                        <Link href="/"><BrandLogo size="lg" :show-title="false" /></Link>
                    </div>

                    <section class="min-w-0 sm:max-lg:bg-surface sm:max-lg:border sm:max-lg:border-border sm:max-lg:rounded-card">
                        <div v-if="title" class="auth-head sm:max-lg:px-5 sm:max-lg:py-4 sm:max-lg:border-b sm:max-lg:border-border-subtle">
                            <div v-if="steps" class="auth-steps flex gap-1.5" role="img" :aria-label="t(`الخطوة ${step} من ${steps}`, `Step ${step} of ${steps}`)">
                                <span v-for="part in steps" :key="part" :class="['h-1 flex-1 rounded-full transition-colors duration-300', part <= step ? 'bg-logo' : 'bg-border']" />
                            </div>
                            <h1 class="text-2xl sm:max-lg:text-base lg:text-[32px] font-semibold lg:font-bold text-ink leading-snug break-words">{{ title }}</h1>
                            <p v-if="subtitle" class="mt-1 sm:max-lg:mt-0.5 text-sm sm:max-lg:text-xs lg:text-[16px] text-ink-secondary leading-relaxed break-words">{{ subtitle }}</p>
                        </div>

                        <div class="sm:max-lg:p-5">
                            <div v-if="$slots.alert" class="space-y-3 mb-4 empty:hidden"><slot name="alert" /></div>
                            <slot />
                        </div>
                    </section>
                </div>
            </main>
        </div>

        <div class="auth-picture hidden lg:block" aria-hidden="true" />
    </div>
</template>

<style scoped>
.auth-page {
    --gap: clamp(10px, 2.2dvh, 20px);
    --row: clamp(44px, 6.6dvh, 60px);
}

.auth-main {
    padding-block: clamp(14px, 3dvh, 28px);
}

.auth-steps {
    margin-bottom: var(--gap);
}

.auth-page :deep(.auth-form) {
    display: flex;
    flex-direction: column;
    gap: var(--gap);
}

.auth-page :deep(.auth-google) {
    margin-bottom: var(--gap);
}

/* A picture of its own for the half screen. It is not fetched where it is hidden. */
.auth-picture {
    background: #4D625F url('../../images/auth-desk.webp') center / cover no-repeat;
    background-image: image-set(url('../../images/auth-desk.avif') type('image/avif'), url('../../images/auth-desk.webp') type('image/webp'));
}

/* Comfortable touch sizes on phones, and roomy fields beside the picture, without changing the shared components elsewhere */
@media (max-width: 639px) {
    .auth-head {
        margin-bottom: clamp(12px, 2.8dvh, 24px);
    }

    .auth-page :deep(input:not([type='checkbox']):not([type='radio'])),
    .auth-page :deep(form button[type='submit']) {
        min-height: clamp(44px, 6.4dvh, 48px);
    }

    .auth-page :deep(form button[type='submit']) {
        font-size: 16px;
    }

    .auth-controls :deep(button) {
        min-width: 44px;
        height: 44px;
    }
}

@media (min-width: 1024px) {
    .auth-head {
        margin-bottom: clamp(14px, 3.4dvh, 32px);
    }

    .auth-page :deep(.field),
    .auth-page :deep(.auth-google a),
    .auth-page :deep([role='radiogroup'] label),
    .auth-page :deep(form button[type='submit']),
    .auth-page :deep(.auth-back) {
        min-height: var(--row);
        font-size: 16px;
    }
}

/* A short screen keeps the fields and lets go of the extra lines */
@media (max-height: 680px) {
    .auth-page {
        --gap: clamp(8px, 1.6dvh, 11px);
    }

    .auth-page :deep(.auth-extra) {
        display: none;
    }

    .auth-page :deep(.auth-google > * + *) {
        margin-block-start: var(--gap);
    }

    .auth-page :deep(.auth-other) {
        margin-block: -8px;
    }

    .auth-head h1 {
        font-size: 24px;
    }

    .auth-page header {
        padding-block: 6px;
    }

    .auth-main {
        padding-block: 10px;
    }
}

@media (max-height: 620px) {
    .auth-head p {
        display: none;
    }
}
</style>
