<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ExternalLink, Plus, Trash2 } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppAlert from '../../Components/UI/AppAlert.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppTextarea from '../../Components/UI/AppTextarea.vue';
import FormFold from '../../Components/Form/FormFold.vue';
import FormSection from '../../Components/Form/FormSection.vue';
import FormCheck from '../../Components/Form/FormCheck.vue';
import FormFile from '../../Components/Form/FormFile.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import UploadProgressBar from '../../Components/UI/UploadProgressBar.vue';
import { r2ErrorMessage, uploadDirectToR2 } from '../../utils/r2DirectUpload';

const props = defineProps({
    landing: Object,
});

const { locale, t } = useNames();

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

    show_about: props.landing.show_about ?? true,
    about_badge_ar: props.landing.about_badge_ar || '',
    about_badge_en: props.landing.about_badge_en || '',
    about_title_ar: props.landing.about_title_ar || '',
    about_title_en: props.landing.about_title_en || '',
    about_body_ar: props.landing.about_body_ar || '',
    about_body_en: props.landing.about_body_en || '',
    about_points: (props.landing.about_points || []).map((p) => ({ ...p })),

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

    show_contact: props.landing.show_contact ?? true,
    contact_badge_ar: props.landing.contact_badge_ar || '',
    contact_badge_en: props.landing.contact_badge_en || '',
    contact_title_ar: props.landing.contact_title_ar || '',
    contact_title_en: props.landing.contact_title_en || '',
    contact_subtitle_ar: props.landing.contact_subtitle_ar || '',
    contact_subtitle_en: props.landing.contact_subtitle_en || '',
    contact_location_ar: props.landing.contact_location_ar || '',
    contact_location_en: props.landing.contact_location_en || '',
    contact_email: props.landing.contact_email || '',
    contact_phone: props.landing.contact_phone || '',
    contact_whatsapp: props.landing.contact_whatsapp || '',

    social_whatsapp: props.landing.social_whatsapp || '',
    social_twitter: props.landing.social_twitter || '',
    social_instagram: props.landing.social_instagram || '',
    social_youtube: props.landing.social_youtube || '',
    social_telegram: props.landing.social_telegram || '',
    social_tiktok: props.landing.social_tiktok || '',

    blog_url: props.landing.blog_url || '',
    login_url: props.landing.login_url || '',
    footer_text_ar: props.landing.footer_text_ar || '',
    footer_text_en: props.landing.footer_text_en || '',
});

const openSections = reactive({
    visibility: true,
    hero: true,
    about: false,
    pricing: false,
    faq: false,
    contact: false,
    socials: false,
    links: false,
    footer: false,
});

const sectionErrorKeys = {
    visibility: ['show_about', 'show_pricing', 'show_faq', 'show_contact'],
    hero: ['hero_badge_ar', 'hero_badge_en', 'hero_title_ar', 'hero_title_en', 'hero_subtitle_ar', 'hero_subtitle_en', 'hero_cta_primary_ar', 'hero_cta_primary_en', 'hero_cta_secondary_ar', 'hero_cta_secondary_en', 'hero_video_url', 'hero_video_file'],
    about: ['about_badge_ar', 'about_badge_en', 'about_title_ar', 'about_title_en', 'about_body_ar', 'about_body_en', 'about_points'],
    pricing: ['pricing_title_ar', 'pricing_title_en', 'pricing_subtitle_ar', 'pricing_subtitle_en'],
    faq: ['faq_title_ar', 'faq_title_en', 'faqs'],
    contact: ['contact_badge_ar', 'contact_badge_en', 'contact_title_ar', 'contact_title_en', 'contact_subtitle_ar', 'contact_subtitle_en', 'contact_location_ar', 'contact_location_en', 'contact_email', 'contact_phone', 'contact_whatsapp'],
    socials: ['social_whatsapp', 'social_twitter', 'social_instagram', 'social_youtube', 'social_telegram', 'social_tiktok'],
    links: ['blog_url', 'login_url'],
    footer: ['footer_text_ar', 'footer_text_en'],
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

const addAboutPoint = () => {
    openSections.about = true;
    form.about_points.push({ title_ar: '', title_en: '', desc_ar: '', desc_en: '' });
};

const removeAboutPoint = (idx) => {
    const preview = form.about_points[idx]?.title_ar || form.about_points[idx]?.title_en || `#${idx + 1}`;
    const msg =
        locale.value === 'ar'
            ? `هل تريد حذف البطاقة رقم ${idx + 1} (${preview})؟ لن تُحذف نهائياً إلا بعد حفظ التغييرات.`
            : `Remove item #${idx + 1} (${preview})? Changes are applied when you save.`;
    if (window.confirm(msg)) {
        form.about_points.splice(idx, 1);
    }
};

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

const uploading = ref(false);
const uploadProgress = ref(null);
const uploadError = ref('');

const submit = async () => {
    if (uploading.value || form.processing) return;

    let videoFile = form.hero_video_file;
    let videoKey = '';
    uploadError.value = '';
    if (videoFile) {
        uploading.value = true;
        try {
            const res = await uploadDirectToR2(videoFile, 'public-media', (p) => {
                uploadProgress.value = p;
            });
            if (res.usedR2) {
                videoKey = res.key;
                videoFile = null;
            }
        } catch {
            uploadError.value = r2ErrorMessage(locale.value);
            return;
        } finally {
            uploading.value = false;
            uploadProgress.value = null;
        }
    }

    form.transform((data) => ({ ...data, hero_video_file: videoFile, r2_hero_video_key: videoKey, _method: 'put' }))
        .post('/landing-management', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.hero_video_file = null;
            },
        });
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'الصفحة الرئيسية' : 'Home Page'" />

    <AppLayout :title="t('الصفحة الرئيسية', 'Home Page')" :intro="t('افتح القسم الذي تريد تعديله، ثم احفظ.', 'Open a section, edit it, then save.')">
        <template #actions>
            <a href="/" target="_blank" rel="noopener noreferrer">
                <AppButton variant="secondary"><ExternalLink class="w-4 h-4 shrink-0" :stroke-width="1.75" />{{ t('معاينة', 'Preview') }}</AppButton>
            </a>
        </template>

        <AppAlert v-if="totalErrors > 0" variant="danger">{{ t(`حقول تحتاج تصحيحًا: ${totalErrors}. فتحنا لك أقسامها.`, `Fields to fix: ${totalErrors}. Their sections are open.`) }}</AppAlert>

        <!-- novalidate: the browser cannot point at a field inside a closed section, the site opens it instead -->
        <form class="space-y-3" novalidate @submit.prevent="submit">
            <FormFold v-model:open="openSections.visibility" :title="t('إظهار الأقسام', 'Shown sections')" :error="sectionHasError('visibility')">
                <FormSection>
                    <FormCheck v-model="form.show_about" :label="t('من نحن', 'About us')" />
                    <FormCheck v-model="form.show_pricing" :label="t('الباقات', 'Plans')" />
                    <FormCheck v-model="form.show_faq" :label="t('الأسئلة الشائعة', 'Questions')" />
                    <FormCheck v-model="form.show_contact" :label="t('تواصل معنا', 'Contact us')" />
                </FormSection>
            </FormFold>
            <FormFold v-model:open="openSections.hero" :title="t('أعلى الصفحة', 'Top of the page')" :error="sectionHasError('hero')">
                <FormSection :title="t('العنوان', 'Title')">
                    <AppInput v-model="form.hero_title_ar" dir="rtl" :label="t('بالعربية', 'Arabic')" placeholder="مثال: كل ما يحتاجه معلم الحاسب" :error="form.errors.hero_title_ar" required />
                    <AppInput v-model="form.hero_title_en" dir="ltr" :label="t('بالإنجليزية', 'English')" placeholder="e.g. All a teacher needs" :error="form.errors.hero_title_en" required />
                </FormSection>
                <FormSection :title="t('الوصف', 'Text')">
                    <AppTextarea v-model="form.hero_subtitle_ar" dir="rtl" :rows="3" :label="t('بالعربية', 'Arabic')" placeholder="مثال: تحضير واختبارات وأوراق عمل جاهزة للمهارات الرقمية والتقنية الرقمية" :error="form.errors.hero_subtitle_ar" />
                    <AppTextarea v-model="form.hero_subtitle_en" dir="ltr" :rows="3" :label="t('بالإنجليزية', 'English')" placeholder="e.g. Ready lesson plans, exams and worksheets for Digital Skills" :error="form.errors.hero_subtitle_en" />
                </FormSection>
                <FormSection :title="t('عبارة فوق العنوان', 'Line above')">
                    <AppInput v-model="form.hero_badge_ar" dir="rtl" :label="t('بالعربية', 'Arabic')" placeholder="مثال: منصة معلمي الحاسب" :error="form.errors.hero_badge_ar" />
                    <AppInput v-model="form.hero_badge_en" dir="ltr" :label="t('بالإنجليزية', 'English')" placeholder="e.g. For computer teachers" :error="form.errors.hero_badge_en" />
                </FormSection>
                <FormSection :title="t('الزر الأول', 'First button')">
                    <AppInput v-model="form.hero_cta_primary_ar" dir="rtl" :label="t('بالعربية', 'Arabic')" placeholder="مثال: الاشتراكات" :error="form.errors.hero_cta_primary_ar" />
                    <AppInput v-model="form.hero_cta_primary_en" dir="ltr" :label="t('بالإنجليزية', 'English')" placeholder="e.g. Subscriptions" :error="form.errors.hero_cta_primary_en" />
                </FormSection>
                <FormSection :title="t('الزر الثاني', 'Second button')">
                    <AppInput v-model="form.hero_cta_secondary_ar" dir="rtl" :label="t('بالعربية', 'Arabic')" placeholder="مثال: تسجيل الدخول" :error="form.errors.hero_cta_secondary_ar" />
                    <AppInput v-model="form.hero_cta_secondary_en" dir="ltr" :label="t('بالإنجليزية', 'English')" placeholder="e.g. Login" :error="form.errors.hero_cta_secondary_en" />
                </FormSection>
                <FormSection :title="t('فيديو الخلفية', 'Background video')">
                    <FormFile :label="t('رفع فيديو', 'Upload a video')" accept="video/mp4,video/webm" :hint="t('MP4 أو WebM خفيف.', 'A light MP4 or WebM.')" :error="uploadError || form.errors.hero_video_file" @choose="form.hero_video_file = $event" />
                    <AppInput v-model="form.hero_video_url" dir="ltr" :label="t('أو رابط', 'Or a link')" placeholder="/videos/hero.mp4" :error="form.errors.hero_video_url" />
                </FormSection>
            </FormFold>
            <FormFold v-model:open="openSections.about" :title="t('من نحن', 'About us')" :error="sectionHasError('about')" :count="form.about_points.length">
                <FormSection :title="t('العنوان', 'Title')">
                    <AppInput v-model="form.about_title_ar" dir="rtl" :label="t('بالعربية', 'Arabic')" placeholder="مثال: منصة لمعلمي الحاسب" :error="form.errors.about_title_ar" />
                    <AppInput v-model="form.about_title_en" dir="ltr" :label="t('بالإنجليزية', 'English')" placeholder="e.g. Built by computer teachers" :error="form.errors.about_title_en" />
                </FormSection>
                <FormSection :title="t('عبارة فوق العنوان', 'Line above')">
                    <AppInput v-model="form.about_badge_ar" dir="rtl" :label="t('بالعربية', 'Arabic')" placeholder="مثال: من نحن" :error="form.errors.about_badge_ar" />
                    <AppInput v-model="form.about_badge_en" dir="ltr" :label="t('بالإنجليزية', 'English')" placeholder="e.g. About us" :error="form.errors.about_badge_en" />
                </FormSection>
                <FormSection :title="t('النص', 'Text')">
                    <AppTextarea v-model="form.about_body_ar" dir="rtl" :rows="4" :label="t('بالعربية', 'Arabic')" placeholder="مثال: نوفّر ملفات جاهزة لمواد الحاسب مرتبة حسب الصف والمادة والخدمة لتوفير وقت المعلم" :error="form.errors.about_body_ar" />
                    <AppTextarea v-model="form.about_body_en" dir="ltr" :rows="4" :label="t('بالإنجليزية', 'English')" placeholder="e.g. Ready computing files, arranged by grade and subject" :error="form.errors.about_body_en" />
                </FormSection>
                <FormSection :title="t('البطاقات', 'Cards')">
                    <div v-for="(row, idx) in form.about_points" :key="idx" class="wide rounded-[5px] border border-border">
                        <div class="flex items-center justify-between gap-2 px-4 py-2 border-b border-border-subtle bg-surface-subtle rounded-t-[5px]">
                            <span class="text-sm font-bold text-ink tabular-nums">{{ idx + 1 }}</span>
                            <AppButton variant="danger" size="sm" class="min-h-[40px]" @click="removeAboutPoint(idx)"><Trash2 class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />{{ t('حذف', 'Delete') }}</AppButton>
                        </div>
                        <div class="p-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <AppInput v-model="row.title_ar" dir="rtl" :label="t('العنوان', 'Title (Arabic)')" placeholder="مثال: ملفات جاهزة للطباعة" :error="form.errors[`about_points.${idx}.title_ar`]" required />
                            <AppInput v-model="row.title_en" dir="ltr" :label="t('العنوان بالإنجليزية', 'Title (English)')" placeholder="e.g. Ready to print" :error="form.errors[`about_points.${idx}.title_en`]" required />
                            <AppTextarea v-model="row.desc_ar" dir="rtl" :label="t('الوصف', 'Text (Arabic)')" placeholder="مثال: أوراق عمل واختبارات بايثون مع نماذج الإجابة" :error="form.errors[`about_points.${idx}.desc_ar`]" :rows="2" required />
                            <AppTextarea v-model="row.desc_en" dir="ltr" :label="t('الوصف بالإنجليزية', 'Text (English)')" placeholder="e.g. Python worksheets and exams with answer keys" :error="form.errors[`about_points.${idx}.desc_en`]" :rows="2" required />
                        </div>
                    </div>
                    <div class="wide"><AppButton variant="secondary" class="min-h-[44px] max-sm:w-full" @click="addAboutPoint"><Plus class="w-4 h-4 shrink-0" :stroke-width="1.75" />{{ t('إضافة بطاقة', 'Add a card') }}</AppButton></div>
                </FormSection>
            </FormFold>
            <FormFold v-model:open="openSections.pricing" :title="t('عناوين الباقات', 'Plan titles')" :error="sectionHasError('pricing')" :note="t('الباقات نفسها تُعدّل من صفحة «الباقات».', 'The plans themselves are edited on the Plans page.')">
                <FormSection :title="t('العنوان', 'Title')">
                    <AppInput v-model="form.pricing_title_ar" dir="rtl" :label="t('بالعربية', 'Arabic')" placeholder="مثال: باقات الاشتراك" :error="form.errors.pricing_title_ar" />
                    <AppInput v-model="form.pricing_title_en" dir="ltr" :label="t('بالإنجليزية', 'English')" placeholder="e.g. Subscription plans" :error="form.errors.pricing_title_en" />
                </FormSection>
                <FormSection :title="t('الوصف', 'Text')">
                    <AppInput v-model="form.pricing_subtitle_ar" dir="rtl" :label="t('بالعربية', 'Arabic')" placeholder="مثال: اختر الباقة المناسبة لمقرراتك" :error="form.errors.pricing_subtitle_ar" />
                    <AppInput v-model="form.pricing_subtitle_en" dir="ltr" :label="t('بالإنجليزية', 'English')" placeholder="e.g. Choose the plan for your subjects" :error="form.errors.pricing_subtitle_en" />
                </FormSection>
            </FormFold>
            <FormFold v-model:open="openSections.faq" :title="t('الأسئلة الشائعة', 'Questions')" :error="sectionHasError('faq')" :count="form.faqs.length">
                <FormSection :title="t('العنوان', 'Title')">
                    <AppInput v-model="form.faq_title_ar" dir="rtl" :label="t('بالعربية', 'Arabic')" placeholder="مثال: الأسئلة الشائعة" :error="form.errors.faq_title_ar" />
                    <AppInput v-model="form.faq_title_en" dir="ltr" :label="t('بالإنجليزية', 'English')" placeholder="e.g. FAQ" :error="form.errors.faq_title_en" />
                </FormSection>
                <FormSection :title="t('الأسئلة', 'Questions')">
                    <div v-for="(row, idx) in form.faqs" :key="idx" class="wide rounded-[5px] border border-border">
                        <div class="flex items-center justify-between gap-2 px-4 py-2 border-b border-border-subtle bg-surface-subtle rounded-t-[5px]">
                            <span class="text-sm font-bold text-ink tabular-nums">{{ idx + 1 }}</span>
                            <AppButton variant="danger" size="sm" class="min-h-[40px]" @click="removeFaq(idx)"><Trash2 class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />{{ t('حذف', 'Delete') }}</AppButton>
                        </div>
                        <div class="p-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <AppInput v-model="row.q_ar" dir="rtl" :label="t('السؤال', 'Question (Arabic)')" placeholder="مثال: هل توجد ملفات مجانية؟" :error="form.errors[`faqs.${idx}.q_ar`]" required />
                            <AppInput v-model="row.q_en" dir="ltr" :label="t('السؤال بالإنجليزية', 'Question (English)')" placeholder="e.g. Is there a free plan?" :error="form.errors[`faqs.${idx}.q_en`]" required />
                            <AppTextarea v-model="row.a_ar" dir="rtl" :label="t('الإجابة', 'Answer (Arabic)')" placeholder="مثال: نعم، كل ملف عليه علامة «مجاني»" :error="form.errors[`faqs.${idx}.a_ar`]" :rows="3" required />
                            <AppTextarea v-model="row.a_en" dir="ltr" :label="t('الإجابة بالإنجليزية', 'Answer (English)')" placeholder="e.g. Yes, every file marked Free" :error="form.errors[`faqs.${idx}.a_en`]" :rows="3" required />
                        </div>
                    </div>
                    <div class="wide"><AppButton variant="secondary" class="min-h-[44px] max-sm:w-full" @click="addFaq"><Plus class="w-4 h-4 shrink-0" :stroke-width="1.75" />{{ t('إضافة سؤال', 'Add a question') }}</AppButton></div>
                </FormSection>
            </FormFold>
            <FormFold v-model:open="openSections.contact" :title="t('تواصل معنا', 'Contact us')" :error="sectionHasError('contact')">
                <FormSection :title="t('بيانات التواصل', 'Details')">
                    <AppInput v-model="form.contact_whatsapp" type="tel" dir="ltr" :label="t('واتساب', 'WhatsApp')" placeholder="966504883472" :error="form.errors.contact_whatsapp" :hint="t('يبدأ بـ 966 وبلا علامة +', 'Starts with 966, no + sign')" />
                    <AppInput v-model="form.contact_phone" type="tel" dir="ltr" :label="t('الجوال', 'Phone')" placeholder="00966504883472" :error="form.errors.contact_phone" />
                    <AppInput v-model="form.contact_email" type="email" dir="ltr" :label="t('البريد الإلكتروني', 'Email')" placeholder="support@cmp-tch.com" :error="form.errors.contact_email" class="wide" />
                </FormSection>
                <FormSection :title="t('الموقع', 'Location')">
                    <AppInput v-model="form.contact_location_ar" dir="rtl" :label="t('بالعربية', 'Arabic')" placeholder="مثال: الرياض، المملكة العربية السعودية" :error="form.errors.contact_location_ar" />
                    <AppInput v-model="form.contact_location_en" dir="ltr" :label="t('بالإنجليزية', 'English')" placeholder="e.g. Riyadh, Saudi Arabia" :error="form.errors.contact_location_en" />
                </FormSection>
                <FormSection :title="t('العنوان', 'Title')">
                    <AppInput v-model="form.contact_title_ar" dir="rtl" :label="t('بالعربية', 'Arabic')" placeholder="مثال: يسعدنا سماع رأيك" :error="form.errors.contact_title_ar" />
                    <AppInput v-model="form.contact_title_en" dir="ltr" :label="t('بالإنجليزية', 'English')" placeholder="e.g. We would love to hear from you" :error="form.errors.contact_title_en" />
                </FormSection>
                <FormSection :title="t('الوصف', 'Text')">
                    <AppInput v-model="form.contact_subtitle_ar" dir="rtl" :label="t('بالعربية', 'Arabic')" placeholder="مثال: نرد على رسالتك خلال يوم عمل" :error="form.errors.contact_subtitle_ar" />
                    <AppInput v-model="form.contact_subtitle_en" dir="ltr" :label="t('بالإنجليزية', 'English')" placeholder="e.g. We reply within one working day" :error="form.errors.contact_subtitle_en" />
                </FormSection>
                <FormSection :title="t('عبارة فوق العنوان', 'Line above')">
                    <AppInput v-model="form.contact_badge_ar" dir="rtl" :label="t('بالعربية', 'Arabic')" placeholder="مثال: تواصل معنا" :error="form.errors.contact_badge_ar" />
                    <AppInput v-model="form.contact_badge_en" dir="ltr" :label="t('بالإنجليزية', 'English')" placeholder="e.g. Contact us" :error="form.errors.contact_badge_en" />
                </FormSection>
            </FormFold>
            <FormFold v-model:open="openSections.socials" :title="t('حسابات التواصل', 'Social links')" :error="sectionHasError('socials')" :note="t('الرابط الفارغ تختفي أيقونته.', 'An empty link hides its icon.')">
                <FormSection>
                    <AppInput v-model="form.social_whatsapp" type="url" dir="ltr" :label="t('واتساب', 'WhatsApp')" placeholder="https://wa.me/966504883472" :error="form.errors.social_whatsapp" />
                    <AppInput v-model="form.social_twitter" type="url" dir="ltr" :label="t('إكس (تويتر)', 'X (Twitter)')" placeholder="https://x.com/..." :error="form.errors.social_twitter" />
                    <AppInput v-model="form.social_instagram" type="url" dir="ltr" :label="t('إنستغرام', 'Instagram')" placeholder="https://instagram.com/..." :error="form.errors.social_instagram" />
                    <AppInput v-model="form.social_youtube" type="url" dir="ltr" :label="t('يوتيوب', 'YouTube')" placeholder="https://youtube.com/..." :error="form.errors.social_youtube" />
                    <AppInput v-model="form.social_telegram" type="url" dir="ltr" :label="t('تيليجرام', 'Telegram')" placeholder="https://t.me/..." :error="form.errors.social_telegram" />
                    <AppInput v-model="form.social_tiktok" type="url" dir="ltr" :label="t('تيك توك', 'TikTok')" placeholder="https://tiktok.com/@..." :error="form.errors.social_tiktok" />
                </FormSection>
            </FormFold>
            <FormFold v-model:open="openSections.links" :title="t('روابط الشريط العلوي', 'Top bar links')" :error="sectionHasError('links')">
                <FormSection>
                    <AppInput v-model="form.blog_url" type="url" dir="ltr" :label="t('المدونة', 'Blog')" placeholder="https://blog.example.com" :error="form.errors.blog_url" />
                    <AppInput v-model="form.login_url" dir="ltr" :label="t('صفحة تسجيل الدخول', 'Login page')" placeholder="/login" :error="form.errors.login_url" :hint="t('فارغ = صفحة الموقع المعتادة.', 'Blank = the usual page.')" />
                </FormSection>
            </FormFold>
            <FormFold v-model:open="openSections.footer" :title="t('أسفل الصفحة', 'Footer')" :error="sectionHasError('footer')">
                <FormSection :title="t('نص الحقوق', 'Copyright')">
                    <AppInput v-model="form.footer_text_ar" dir="rtl" :label="t('بالعربية', 'Arabic')" placeholder="مثال: جميع الحقوق محفوظة لمعلم الحاسب" :error="form.errors.footer_text_ar" />
                    <AppInput v-model="form.footer_text_en" dir="ltr" :label="t('بالإنجليزية', 'English')" placeholder="e.g. All rights reserved" :error="form.errors.footer_text_en" />
                </FormSection>
            </FormFold>

            <!-- Stays in sight while the page is scrolled -->
            <div class="sticky bottom-0 z-10 px-4 sm:px-6 py-3.5 rounded-[5px] border border-border bg-surface-subtle space-y-3">
                <UploadProgressBar :processing="uploading || form.processing" :progress="uploadProgress || form.progress" />
                <AppButton type="submit" class="min-h-[44px] px-6 max-sm:w-full" :disabled="uploading || form.processing">{{ uploading || form.processing ? t('جارٍ الحفظ...', 'Saving...') : t('حفظ التغييرات', 'Save changes') }}</AppButton>
            </div>
        </form>
    </AppLayout>
</template>
