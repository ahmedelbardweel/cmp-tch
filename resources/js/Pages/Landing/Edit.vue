<script setup>
import { computed, reactive, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ChevronDown, ExternalLink, Plus, Save, Trash2 } from 'lucide-vue-next';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppAlert from '../../Components/UI/AppAlert.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppTextarea from '../../Components/UI/AppTextarea.vue';
import AppButton from '../../Components/UI/AppButton.vue';

const props = defineProps({
    landing: Object,
});

const { locale } = useLocale();

const form = useForm({
    hero_badge_ar: props.landing.hero_badge_ar || '',
    hero_badge_en: props.landing.hero_badge_en || '',
    hero_title_ar: props.landing.hero_title_ar || '',
    hero_title_en: props.landing.hero_title_en || '',
    hero_subtitle_ar: props.landing.hero_subtitle_ar || '',
    hero_subtitle_en: props.landing.hero_subtitle_en || '',
    hero_cta_primary_ar: props.landing.hero_cta_primary_ar || '',
    hero_cta_primary_en: props.landing.hero_cta_primary_en || '',
    hero_cta_secondary_ar: props.landing.hero_cta_secondary_ar || '',
    hero_cta_secondary_en: props.landing.hero_cta_secondary_en || '',
    hero_video_url: props.landing.hero_video_url || '',
    hero_video_file: null,

    show_features: false,
    features: [],

    show_pricing: props.landing.show_pricing ?? true,
    pricing_title_ar: props.landing.pricing_title_ar || '',
    pricing_title_en: props.landing.pricing_title_en || '',
    pricing_subtitle_ar: props.landing.pricing_subtitle_ar || '',
    pricing_subtitle_en: props.landing.pricing_subtitle_en || '',

    show_faq: props.landing.show_faq ?? true,
    faq_title_ar: props.landing.faq_title_ar || '',
    faq_title_en: props.landing.faq_title_en || '',
    faqs: (props.landing.faqs || []).map((q) => ({ ...q })),

    show_cta: false,

    contact_email: props.landing.contact_email || '',
    blog_url: props.landing.blog_url || '',
    login_url: props.landing.login_url || '',
    footer_text_ar: props.landing.footer_text_ar || '',
    footer_text_en: props.landing.footer_text_en || '',
});

const openSections = reactive({
    visibility: true,
    hero: true,
    pricing: false,
    faq: false,
    links: false,
    footer: false,
});

const toggleSection = (key) => {
    openSections[key] = !openSections[key];
};

const sectionErrorKeys = {
    visibility: ['show_pricing', 'show_faq'],
    hero: ['hero_badge_ar', 'hero_badge_en', 'hero_title_ar', 'hero_title_en', 'hero_subtitle_ar', 'hero_subtitle_en', 'hero_cta_primary_ar', 'hero_cta_primary_en', 'hero_cta_secondary_ar', 'hero_cta_secondary_en', 'hero_video_url', 'hero_video_file'],
    pricing: ['pricing_title_ar', 'pricing_title_en', 'pricing_subtitle_ar', 'pricing_subtitle_en'],
    faq: ['faq_title_ar', 'faq_title_en', 'faqs'],
    links: ['blog_url', 'login_url'],
    footer: ['footer_text_ar', 'footer_text_en', 'contact_email'],
};

const sectionHasError = (key) => {
    const errKeys = Object.keys(form.errors || {});
    if (!errKeys.length) return false;
    return sectionErrorKeys[key].some((prefix) =>
        errKeys.some((k) => k === prefix || k.startsWith(`${prefix}.`)),
    );
};

const totalErrors = computed(() => Object.keys(form.errors || {}).length);

// Never hide validation errors inside collapsed sections
watch(
    () => form.errors,
    () => {
        Object.keys(sectionErrorKeys).forEach((key) => {
            if (sectionHasError(key)) {
                openSections[key] = true;
            }
        });
    },
    { deep: true },
);

const addFaq = () => {
    openSections.faq = true;
    form.faqs.push({ q_ar: '', q_en: '', a_ar: '', a_en: '' });
};

const removeFaq = (idx) => {
    const qPreview = form.faqs[idx]?.q_ar || form.faqs[idx]?.q_en || `#${idx + 1}`;
    const msg =
        locale.value === 'ar'
            ? `هل تريد حذف السؤال رقم ${idx + 1} (${qPreview})؟ لن يُحذف نهائياً إلا بعد الضغط على حفظ التغييرات.`
            : `Remove FAQ #${idx + 1} (${qPreview})? Changes are applied when you save.`;
    if (window.confirm(msg)) {
        form.faqs.splice(idx, 1);
    }
};

const submit = () =>
    form.transform((data) => ({ ...data, _method: 'put' }))
        .post('/landing-management', {
            forceFormData: true,
            preserveScroll: true,
        });
</script>

<template>
    <Head :title="locale === 'ar' ? 'إدارة الصفحة الرئيسية' : 'Landing Page Management'" />

    <AppLayout :title="locale === 'ar' ? 'إدارة الصفحة الرئيسية' : 'Landing Page Management'">
        <template #actions>
            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                <a href="/" target="_blank" rel="noopener noreferrer" class="flex-1 sm:flex-initial">
                    <AppButton variant="secondary" size="sm" class="w-full sm:w-auto min-h-[42px] sm:min-h-0">
                        <ExternalLink class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                        <span>{{ locale === 'ar' ? 'معاينة الصفحة' : 'Preview Page' }}</span>
                    </AppButton>
                </a>
                <AppButton variant="primary" size="sm" class="flex-1 sm:flex-initial min-h-[42px] sm:min-h-0" :disabled="form.processing" @click="submit">
                    <Save class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                    <span>{{ form.processing ? (locale === 'ar' ? 'جاري الحفظ...' : 'Saving...') : (locale === 'ar' ? 'حفظ التغييرات' : 'Save Changes') }}</span>
                </AppButton>
            </div>
        </template>

        <AppAlert v-if="totalErrors > 0" variant="danger">
            {{
                locale === 'ar'
                    ? `يوجد ${totalErrors} أخطاء في النموذج. تم فتح الأقسام التي تحتوي على أخطاء تلقائياً لتعديلها.`
                    : `There are ${totalErrors} validation error(s). Affected sections have been expanded automatically.`
            }}
        </AppAlert>

        <form @submit.prevent="submit" class="space-y-3.5">
            <!-- 1. Section Visibility -->
            <section class="bg-surface border border-border rounded-[5px] overflow-hidden">
                <button
                    type="button"
                    @click="toggleSection('visibility')"
                    :aria-expanded="openSections.visibility"
                    class="w-full min-h-[52px] px-4 sm:px-5 py-3.5 flex items-center justify-between gap-3 text-start hover:bg-surface-subtle transition cursor-pointer"
                >
                    <div class="flex flex-wrap items-center gap-2 min-w-0">
                        <h2 class="text-sm sm:text-base font-semibold text-ink">
                            {{ locale === 'ar' ? '1. إظهار وإخفاء الأقسام' : '1. Section Visibility' }}
                        </h2>
                        <AppBadge v-if="sectionHasError('visibility')" variant="danger">{{ locale === 'ar' ? 'يتطلب مراجعة' : 'Has errors' }}</AppBadge>
                    </div>
                    <ChevronDown :class="['w-4 h-4 text-ink-muted shrink-0 transition-transform duration-200', openSections.visibility ? 'rotate-180' : '']" :stroke-width="1.75" />
                </button>
                <div v-show="openSections.visibility" class="px-4 sm:px-5 pb-4 sm:pb-5 pt-3 border-t border-border-subtle">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                        <label class="flex items-center gap-3 min-h-[46px] px-3.5 py-2.5 rounded-[5px] border border-border bg-canvas cursor-pointer">
                            <input v-model="form.show_pricing" type="checkbox" class="w-4 h-4 rounded-[5px] border-border text-primary shrink-0" />
                            <span>{{ locale === 'ar' ? 'إظهار قسم الباقات والاشتراكات' : 'Show Plans & Pricing Section' }}</span>
                        </label>
                        <label class="flex items-center gap-3 min-h-[46px] px-3.5 py-2.5 rounded-[5px] border border-border bg-canvas cursor-pointer">
                            <input v-model="form.show_faq" type="checkbox" class="w-4 h-4 rounded-[5px] border-border text-primary shrink-0" />
                            <span>{{ locale === 'ar' ? 'إظهار قسم الأسئلة الشائعة' : 'Show FAQ Section' }}</span>
                        </label>
                    </div>
                </div>
            </section>

            <!-- 2. Hero Section -->
            <section class="bg-surface border border-border rounded-[5px] overflow-hidden">
                <button
                    type="button"
                    @click="toggleSection('hero')"
                    :aria-expanded="openSections.hero"
                    class="w-full min-h-[52px] px-4 sm:px-5 py-3.5 flex items-center justify-between gap-3 text-start hover:bg-surface-subtle transition cursor-pointer"
                >
                    <div class="flex flex-wrap items-center gap-2 min-w-0">
                        <h2 class="text-sm sm:text-base font-semibold text-ink">
                            {{ locale === 'ar' ? '2. القسم الرئيسي (Hero) وفيديو الخلفية' : '2. Hero Section & Background Video' }}
                        </h2>
                        <AppBadge v-if="sectionHasError('hero')" variant="danger">{{ locale === 'ar' ? 'يتطلب مراجعة' : 'Has errors' }}</AppBadge>
                    </div>
                    <ChevronDown :class="['w-4 h-4 text-ink-muted shrink-0 transition-transform duration-200', openSections.hero ? 'rotate-180' : '']" :stroke-width="1.75" />
                </button>
                <div v-show="openSections.hero" class="px-4 sm:px-5 pb-4 sm:pb-5 pt-3 border-t border-border-subtle">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <AppInput v-model="form.hero_badge_ar" dir="rtl" :label="locale === 'ar' ? 'الشارة العلوية (عربي)' : 'Badge (AR)'" :error="form.errors.hero_badge_ar" />
                        <AppInput v-model="form.hero_badge_en" dir="ltr" :label="locale === 'ar' ? 'الشارة العلوية (إنجليزي)' : 'Badge (EN)'" :error="form.errors.hero_badge_en" />
                        <AppInput v-model="form.hero_title_ar" dir="rtl" :label="locale === 'ar' ? 'العنوان الرئيسي (عربي)' : 'Hero Title (AR)'" :error="form.errors.hero_title_ar" required />
                        <AppInput v-model="form.hero_title_en" dir="ltr" :label="locale === 'ar' ? 'العنوان الرئيسي (إنجليزي)' : 'Hero Title (EN)'" :error="form.errors.hero_title_en" required />
                        <AppTextarea v-model="form.hero_subtitle_ar" dir="rtl" :rows="3" :label="locale === 'ar' ? 'الوصف (عربي)' : 'Subtitle (AR)'" :error="form.errors.hero_subtitle_ar" />
                        <AppTextarea v-model="form.hero_subtitle_en" dir="ltr" :rows="3" :label="locale === 'ar' ? 'الوصف (إنجليزي)' : 'Subtitle (EN)'" :error="form.errors.hero_subtitle_en" />
                        <AppInput v-model="form.hero_cta_primary_ar" dir="rtl" :label="locale === 'ar' ? 'الزر الأساسي (عربي)' : 'Primary CTA (AR)'" :error="form.errors.hero_cta_primary_ar" />
                        <AppInput v-model="form.hero_cta_primary_en" dir="ltr" :label="locale === 'ar' ? 'الزر الأساسي (إنجليزي)' : 'Primary CTA (EN)'" :error="form.errors.hero_cta_primary_en" />
                        <AppInput v-model="form.hero_cta_secondary_ar" dir="rtl" :label="locale === 'ar' ? 'الزر الثانوي (عربي)' : 'Secondary CTA (AR)'" :error="form.errors.hero_cta_secondary_ar" />
                        <AppInput v-model="form.hero_cta_secondary_en" dir="ltr" :label="locale === 'ar' ? 'الزر الثانوي (إنجليزي)' : 'Secondary CTA (EN)'" :error="form.errors.hero_cta_secondary_en" />
                        <AppInput
                            v-model="form.hero_video_url"
                            dir="ltr"
                            :label="locale === 'ar' ? 'رابط فيديو الخلفية (MP4 / WebM)' : 'Hero Video URL (MP4 / WebM)'"
                            placeholder="/videos/hero.mp4"
                            :error="form.errors.hero_video_url"
                        />
                        <div class="space-y-1.5">
                            <label class="block text-sm font-medium text-ink">
                                {{ locale === 'ar' ? 'أو رفع فيديو خفيف (MP4 / WebM)' : 'Or Upload Lightweight Video (MP4 / WebM)' }}
                            </label>
                            <input
                                type="file"
                                accept="video/mp4,video/webm"
                                @change="form.hero_video_file = $event.target.files?.[0] || null"
                                class="w-full min-h-[42px] rounded-[5px] border border-border bg-surface px-3 py-2 text-sm text-ink file:me-3 file:rounded-[5px] file:border-0 file:bg-primary-soft file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-primary-dark"
                            />
                            <p v-if="form.errors.hero_video_file" class="text-xs text-danger">{{ form.errors.hero_video_file }}</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 3. Pricing Headings -->
            <section class="bg-surface border border-border rounded-[5px] overflow-hidden">
                <button
                    type="button"
                    @click="toggleSection('pricing')"
                    :aria-expanded="openSections.pricing"
                    class="w-full min-h-[52px] px-4 sm:px-5 py-3.5 flex items-center justify-between gap-3 text-start hover:bg-surface-subtle transition cursor-pointer"
                >
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-sm sm:text-base font-semibold text-ink">
                                {{ locale === 'ar' ? '3. عناوين قسم الباقات والاشتراكات' : '3. Plans & Subscriptions Headings' }}
                            </h2>
                            <AppBadge v-if="sectionHasError('pricing')" variant="danger">{{ locale === 'ar' ? 'يتطلب مراجعة' : 'Has errors' }}</AppBadge>
                        </div>
                        <p class="text-xs text-ink-muted mt-0.5">
                            {{ locale === 'ar' ? 'الباقات نفسها تُجلب تلقائياً من صفحة الاشتراكات والباقات' : 'Plans are loaded live from Subscriptions & Plans' }}
                        </p>
                    </div>
                    <ChevronDown :class="['w-4 h-4 text-ink-muted shrink-0 transition-transform duration-200', openSections.pricing ? 'rotate-180' : '']" :stroke-width="1.75" />
                </button>
                <div v-show="openSections.pricing" class="px-4 sm:px-5 pb-4 sm:pb-5 pt-3 border-t border-border-subtle">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <AppInput v-model="form.pricing_title_ar" dir="rtl" :label="locale === 'ar' ? 'العنوان (عربي)' : 'Title (AR)'" :error="form.errors.pricing_title_ar" />
                        <AppInput v-model="form.pricing_title_en" dir="ltr" :label="locale === 'ar' ? 'العنوان (إنجليزي)' : 'Title (EN)'" :error="form.errors.pricing_title_en" />
                        <AppInput v-model="form.pricing_subtitle_ar" dir="rtl" :label="locale === 'ar' ? 'الوصف (عربي)' : 'Subtitle (AR)'" :error="form.errors.pricing_subtitle_ar" />
                        <AppInput v-model="form.pricing_subtitle_en" dir="ltr" :label="locale === 'ar' ? 'الوصف (إنجليزي)' : 'Subtitle (EN)'" :error="form.errors.pricing_subtitle_en" />
                    </div>
                </div>
            </section>

            <!-- 4. FAQ Editor -->
            <section class="bg-surface border border-border rounded-[5px] overflow-hidden">
                <button
                    type="button"
                    @click="toggleSection('faq')"
                    :aria-expanded="openSections.faq"
                    class="w-full min-h-[52px] px-4 sm:px-5 py-3.5 flex items-center justify-between gap-3 text-start hover:bg-surface-subtle transition cursor-pointer"
                >
                    <div class="flex flex-wrap items-center gap-2 min-w-0">
                        <h2 class="text-sm sm:text-base font-semibold text-ink">
                            {{ locale === 'ar' ? '4. الأسئلة الشائعة (FAQ)' : '4. Frequently Asked Questions (FAQ)' }}
                        </h2>
                        <AppBadge variant="neutral">{{ form.faqs.length }}</AppBadge>
                        <AppBadge v-if="sectionHasError('faq')" variant="danger">{{ locale === 'ar' ? 'يتطلب مراجعة' : 'Has errors' }}</AppBadge>
                    </div>
                    <ChevronDown :class="['w-4 h-4 text-ink-muted shrink-0 transition-transform duration-200', openSections.faq ? 'rotate-180' : '']" :stroke-width="1.75" />
                </button>
                <div v-show="openSections.faq" class="px-4 sm:px-5 pb-4 sm:pb-5 pt-3 border-t border-border-subtle space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <AppInput v-model="form.faq_title_ar" dir="rtl" :label="locale === 'ar' ? 'عنوان القسم (عربي)' : 'Section Title (AR)'" :error="form.errors.faq_title_ar" />
                        <AppInput v-model="form.faq_title_en" dir="ltr" :label="locale === 'ar' ? 'عنوان القسم (إنجليزي)' : 'Section Title (EN)'" :error="form.errors.faq_title_en" />
                    </div>

                    <div
                        v-for="(faq, idx) in form.faqs"
                        :key="idx"
                        class="p-4 rounded-[5px] bg-canvas border border-border space-y-3.5"
                    >
                        <div class="flex items-center justify-between gap-2 pb-2 border-b border-border-subtle">
                            <span class="text-xs sm:text-sm font-semibold text-primary-dark">
                                {{ locale === 'ar' ? `السؤال #${idx + 1}` : `FAQ #${idx + 1}` }}
                            </span>
                            <AppButton type="button" variant="danger" size="sm" @click="removeFaq(idx)">
                                <Trash2 class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                                <span>{{ locale === 'ar' ? 'حذف السؤال' : 'Remove' }}</span>
                            </AppButton>
                        </div>

                        <div class="space-y-3">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <AppInput
                                    v-model="faq.q_ar"
                                    dir="rtl"
                                    :label="locale === 'ar' ? 'السؤال (عربي)' : 'Question (AR)'"
                                    :error="form.errors[`faqs.${idx}.q_ar`]"
                                    required
                                />
                                <AppInput
                                    v-model="faq.q_en"
                                    dir="ltr"
                                    :label="locale === 'ar' ? 'السؤال (إنجليزي)' : 'Question (EN)'"
                                    :error="form.errors[`faqs.${idx}.q_en`]"
                                    required
                                />
                            </div>
                            <AppTextarea
                                v-model="faq.a_ar"
                                dir="rtl"
                                :rows="4"
                                :label="locale === 'ar' ? 'الإجابة (عربي)' : 'Answer (AR)'"
                                :error="form.errors[`faqs.${idx}.a_ar`]"
                            />
                            <AppTextarea
                                v-model="faq.a_en"
                                dir="ltr"
                                :rows="4"
                                :label="locale === 'ar' ? 'الإجابة (إنجليزي)' : 'Answer (EN)'"
                                :error="form.errors[`faqs.${idx}.a_en`]"
                            />
                        </div>
                    </div>

                    <AppButton type="button" variant="soft" class="w-full sm:w-auto min-h-[44px]" @click="addFaq">
                        <Plus class="w-4 h-4 shrink-0" :stroke-width="1.75" />
                        <span>{{ locale === 'ar' ? 'إضافة سؤال جديد' : 'Add New Question' }}</span>
                    </AppButton>
                </div>
            </section>

            <!-- 5. External Links (Blog & Login URL) -->
            <section class="bg-surface border border-border rounded-[5px] overflow-hidden">
                <button
                    type="button"
                    @click="toggleSection('links')"
                    :aria-expanded="openSections.links"
                    class="w-full min-h-[52px] px-4 sm:px-5 py-3.5 flex items-center justify-between gap-3 text-start hover:bg-surface-subtle transition cursor-pointer"
                >
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-sm sm:text-base font-semibold text-ink">
                                {{ locale === 'ar' ? '5. روابط الشريط العلوي (المدونة وتسجيل الدخول)' : '5. Top Navbar Links (Blog & Login)' }}
                            </h2>
                            <AppBadge v-if="sectionHasError('links')" variant="danger">{{ locale === 'ar' ? 'يتطلب مراجعة' : 'Has errors' }}</AppBadge>
                        </div>
                    </div>
                    <ChevronDown :class="['w-4 h-4 text-ink-muted shrink-0 transition-transform duration-200', openSections.links ? 'rotate-180' : '']" :stroke-width="1.75" />
                </button>
                <div v-show="openSections.links" class="px-4 sm:px-5 pb-4 sm:pb-5 pt-3 border-t border-border-subtle">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <AppInput
                            v-model="form.blog_url"
                            type="url"
                            dir="ltr"
                            :label="locale === 'ar' ? 'رابط المدونة الخارجية' : 'External Blog URL'"
                            placeholder="https://blog.example.com"
                            :error="form.errors.blog_url"
                        />
                        <AppInput
                            v-model="form.login_url"
                            dir="ltr"
                            :label="locale === 'ar' ? 'رابط صفحة تسجيل الدخول (اتركه فارغاً للافتراضي /login)' : 'Login Page URL (leave blank for /login)'"
                            placeholder="/login"
                            :error="form.errors.login_url"
                        />
                    </div>
                </div>
            </section>

            <!-- 6. Footer & Contact -->
            <section class="bg-surface border border-border rounded-[5px] overflow-hidden">
                <button
                    type="button"
                    @click="toggleSection('footer')"
                    :aria-expanded="openSections.footer"
                    class="w-full min-h-[52px] px-4 sm:px-5 py-3.5 flex items-center justify-between gap-3 text-start hover:bg-surface-subtle transition cursor-pointer"
                >
                    <div class="flex flex-wrap items-center gap-2 min-w-0">
                        <h2 class="text-sm sm:text-base font-semibold text-ink">
                            {{ locale === 'ar' ? '6. التذييل والتواصل (Footer)' : '6. Footer & Contact' }}
                        </h2>
                        <AppBadge v-if="sectionHasError('footer')" variant="danger">{{ locale === 'ar' ? 'يتطلب مراجعة' : 'Has errors' }}</AppBadge>
                    </div>
                    <ChevronDown :class="['w-4 h-4 text-ink-muted shrink-0 transition-transform duration-200', openSections.footer ? 'rotate-180' : '']" :stroke-width="1.75" />
                </button>
                <div v-show="openSections.footer" class="px-4 sm:px-5 pb-4 sm:pb-5 pt-3 border-t border-border-subtle">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <AppInput v-model="form.footer_text_ar" dir="rtl" :label="locale === 'ar' ? 'نص التذييل (عربي)' : 'Footer Text (AR)'" :error="form.errors.footer_text_ar" />
                        <AppInput v-model="form.footer_text_en" dir="ltr" :label="locale === 'ar' ? 'نص التذييل (إنجليزي)' : 'Footer Text (EN)'" :error="form.errors.footer_text_en" />
                        <AppInput v-model="form.contact_email" type="email" dir="ltr" :label="locale === 'ar' ? 'بريد التواصل' : 'Contact Email'" :error="form.errors.contact_email" />
                    </div>
                </div>
            </section>

            <!-- Bottom Actions Bar -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-end gap-2.5 pt-2">
                <a href="/" target="_blank" rel="noopener noreferrer" class="w-full sm:w-auto">
                    <AppButton type="button" variant="secondary" class="w-full sm:w-auto min-h-[44px]">
                        <ExternalLink class="w-4 h-4 shrink-0" :stroke-width="1.75" />
                        <span>{{ locale === 'ar' ? 'معاينة الصفحة' : 'Preview Page' }}</span>
                    </AppButton>
                </a>
                <AppButton type="submit" variant="primary" :disabled="form.processing" class="w-full sm:w-auto min-h-[44px]">
                    <Save class="w-4 h-4 shrink-0" :stroke-width="1.75" />
                    <span>{{ form.processing ? (locale === 'ar' ? 'جاري الحفظ...' : 'Saving...') : (locale === 'ar' ? 'حفظ جميع التغييرات' : 'Save All Changes') }}</span>
                </AppButton>
            </div>
        </form>
    </AppLayout>
</template>
