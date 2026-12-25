<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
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

const addFaq = () => {
    form.faqs.push({ q_ar: '', q_en: '', a_ar: '', a_en: '' });
};
const removeFaq = (idx) => form.faqs.splice(idx, 1);

const submit = () =>
    form.transform((data) => ({ ...data, _method: 'put' }))
        .post('/landing-management', {
            forceFormData: true,
            preserveScroll: true,
        });
</script>

<template>
    <Head :title="locale === 'ar' ? 'إدارة الصفحة الرئيسية' : 'Landing Page Management'" />

    <AppLayout :title="locale === 'ar' ? 'إدارة الصفحة الرئيسية (Landing Page)' : 'Landing Page Management'">
        <template #actions>
            <div class="flex items-center gap-2">
                <a href="/" target="_blank">
                    <AppButton variant="secondary" size="sm">
                        {{ locale === 'ar' ? 'معاينة الصفحة' : 'Preview Page' }}
                    </AppButton>
                </a>
                <AppButton variant="primary" size="sm" :disabled="form.processing" @click="submit">
                    {{ locale === 'ar' ? 'حفظ التغييرات' : 'Save Changes' }}
                </AppButton>
            </div>
        </template>

        <form @submit.prevent="submit" class="space-y-5">
            <!-- Section Visibility -->
            <AppCard :title="locale === 'ar' ? 'إظهار / إخفاء الأقسام' : 'Section Visibility'">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                    <label class="flex items-center gap-2 p-2.5 rounded-[5px] border border-border bg-canvas cursor-pointer">
                        <input v-model="form.show_pricing" type="checkbox" class="rounded-[5px] border-border text-primary" />
                        <span>{{ locale === 'ar' ? 'قسم الباقات والاشتراكات' : 'Plans & Pricing Section' }}</span>
                    </label>
                    <label class="flex items-center gap-2 p-2.5 rounded-[5px] border border-border bg-canvas cursor-pointer">
                        <input v-model="form.show_faq" type="checkbox" class="rounded-[5px] border-border text-primary" />
                        <span>{{ locale === 'ar' ? 'قسم الأسئلة الشائعة' : 'FAQ Section' }}</span>
                    </label>
                </div>
            </AppCard>

            <!-- Hero Section -->
            <AppCard :title="locale === 'ar' ? 'القسم الرئيسي (Hero)' : 'Hero Section'">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <AppInput v-model="form.hero_badge_ar" :label="locale === 'ar' ? 'الشارة العلوية (عربي)' : 'Badge (AR)'" />
                    <AppInput v-model="form.hero_badge_en" :label="locale === 'ar' ? 'الشارة العلوية (إنجليزي)' : 'Badge (EN)'" />
                    <AppInput v-model="form.hero_title_ar" :label="locale === 'ar' ? 'العنوان الرئيسي (عربي)' : 'Hero Title (AR)'" :error="form.errors.hero_title_ar" required />
                    <AppInput v-model="form.hero_title_en" :label="locale === 'ar' ? 'العنوان الرئيسي (إنجليزي)' : 'Hero Title (EN)'" :error="form.errors.hero_title_en" required />
                    <AppTextarea v-model="form.hero_subtitle_ar" :label="locale === 'ar' ? 'الوصف (عربي)' : 'Subtitle (AR)'" />
                    <AppTextarea v-model="form.hero_subtitle_en" :label="locale === 'ar' ? 'الوصف (إنجليزي)' : 'Subtitle (EN)'" />
                    <AppInput v-model="form.hero_cta_primary_ar" :label="locale === 'ar' ? 'الزر الأساسي (عربي)' : 'Primary CTA (AR)'" />
                    <AppInput v-model="form.hero_cta_primary_en" :label="locale === 'ar' ? 'الزر الأساسي (إنجليزي)' : 'Primary CTA (EN)'" />
                    <AppInput v-model="form.hero_cta_secondary_ar" :label="locale === 'ar' ? 'الزر الثانوي (عربي)' : 'Secondary CTA (AR)'" />
                    <AppInput v-model="form.hero_cta_secondary_en" :label="locale === 'ar' ? 'الزر الثانوي (إنجليزي)' : 'Secondary CTA (EN)'" />
                    <AppInput
                        v-model="form.hero_video_url"
                        :label="locale === 'ar' ? 'رابط فيديو الخلفية (MP4 / WebM)' : 'Hero Video URL (MP4 / WebM)'"
                        placeholder="/videos/hero.mp4"
                    />
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-ink">
                            {{ locale === 'ar' ? 'أو رفع فيديو خفيف (MP4 / WebM)' : 'Or Upload Lightweight Video (MP4 / WebM)' }}
                        </label>
                        <input
                            type="file"
                            accept="video/mp4,video/webm"
                            @change="form.hero_video_file = $event.target.files?.[0] || null"
                            class="w-full rounded-[5px] border border-border bg-surface px-3 py-1.5 text-sm text-ink file:me-3 file:rounded-[5px] file:border-0 file:bg-primary-soft file:px-3 file:py-1 file:text-xs file:font-medium file:text-primary-dark"
                        />
                    </div>
                </div>
            </AppCard>

            <!-- Pricing Headings -->
            <AppCard
                :title="locale === 'ar' ? 'قسم الباقات والاشتراكات' : 'Plans & Subscriptions Section'"
                :subtitle="locale === 'ar' ? 'الباقات نفسها تُجلب تلقائياً من صفحة الاشتراكات والباقات' : 'Plans are loaded live from Subscriptions & Plans'"
            >
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <AppInput v-model="form.pricing_title_ar" :label="locale === 'ar' ? 'العنوان (عربي)' : 'Title (AR)'" />
                    <AppInput v-model="form.pricing_title_en" :label="locale === 'ar' ? 'العنوان (إنجليزي)' : 'Title (EN)'" />
                    <AppInput v-model="form.pricing_subtitle_ar" :label="locale === 'ar' ? 'الوصف (عربي)' : 'Subtitle (AR)'" />
                    <AppInput v-model="form.pricing_subtitle_en" :label="locale === 'ar' ? 'الوصف (إنجليزي)' : 'Subtitle (EN)'" />
                </div>
            </AppCard>

            <!-- FAQ Editor -->
            <AppCard :title="locale === 'ar' ? 'الأسئلة الشائعة (FAQ)' : 'FAQ Section'">
                <template #header>
                    <AppButton type="button" variant="soft" size="sm" @click="addFaq">
                        {{ locale === 'ar' ? '+ إضافة سؤال' : '+ Add Question' }}
                    </AppButton>
                </template>

                <div class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <AppInput v-model="form.faq_title_ar" :label="locale === 'ar' ? 'عنوان القسم (عربي)' : 'Title (AR)'" />
                        <AppInput v-model="form.faq_title_en" :label="locale === 'ar' ? 'عنوان القسم (إنجليزي)' : 'Title (EN)'" />
                    </div>

                    <div
                        v-for="(faq, idx) in form.faqs"
                        :key="idx"
                        class="p-4 rounded-[5px] bg-canvas border border-border space-y-3"
                    >
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-ink-muted">FAQ #{{ idx + 1 }}</span>
                            <AppButton type="button" variant="danger" size="sm" @click="removeFaq(idx)">
                                {{ locale === 'ar' ? 'حذف' : 'Remove' }}
                            </AppButton>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <AppInput v-model="faq.q_ar" :label="locale === 'ar' ? 'السؤال (عربي)' : 'Question (AR)'" required />
                            <AppInput v-model="faq.q_en" :label="locale === 'ar' ? 'السؤال (إنجليزي)' : 'Question (EN)'" required />
                            <AppTextarea v-model="faq.a_ar" :rows="2" :label="locale === 'ar' ? 'الإجابة (عربي)' : 'Answer (AR)'" />
                            <AppTextarea v-model="faq.a_en" :rows="2" :label="locale === 'ar' ? 'الإجابة (إنجليزي)' : 'Answer (EN)'" />
                        </div>
                    </div>
                </div>
            </AppCard>

            <!-- External Links (Blog & Login URL) -->
            <AppCard
                :title="locale === 'ar' ? 'روابط الشريط العلوي (المدونة وتسجيل الدخول)' : 'Top Navbar Links (Blog & Login)'"
                :subtitle="locale === 'ar' ? 'تظهر هذه الروابط في أعلى الصفحة الرئيسية على الجانب' : 'Displayed on the side of the main Landing Page navbar'"
            >
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <AppInput
                        v-model="form.blog_url"
                        type="url"
                        :label="locale === 'ar' ? 'رابط المدونة الخارجية' : 'External Blog URL'"
                        placeholder="https://blog.example.com"
                        :error="form.errors.blog_url"
                    />
                    <AppInput
                        v-model="form.login_url"
                        :label="locale === 'ar' ? 'رابط صفحة تسجيل الدخول (اتركه فارغاً للافتراضي /login)' : 'Login Page URL (leave blank for /login)'"
                        placeholder="/login"
                        :error="form.errors.login_url"
                    />
                </div>
            </AppCard>

            <!-- Footer -->
            <AppCard :title="locale === 'ar' ? 'التذييل والتواصل (Footer)' : 'Footer & Contact'">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <AppInput v-model="form.footer_text_ar" :label="locale === 'ar' ? 'نص التذييل (عربي)' : 'Footer Text (AR)'" />
                    <AppInput v-model="form.footer_text_en" :label="locale === 'ar' ? 'نص التذييل (إنجليزي)' : 'Footer Text (EN)'" />
                    <AppInput v-model="form.contact_email" type="email" :label="locale === 'ar' ? 'بريد التواصل' : 'Contact Email'" />
                </div>
            </AppCard>

            <div class="flex justify-end">
                <AppButton type="submit" variant="primary" :disabled="form.processing">
                    {{ locale === 'ar' ? 'حفظ جميع التغييرات' : 'Save All Changes' }}
                </AppButton>
            </div>
        </form>
    </AppLayout>
</template>
