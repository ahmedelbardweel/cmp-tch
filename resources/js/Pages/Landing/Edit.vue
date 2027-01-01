<script setup>
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ArrowLeftRight } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppAlert from '../../Components/UI/AppAlert.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppTextarea from '../../Components/UI/AppTextarea.vue';
import FormFold from '../../Components/Form/FormFold.vue';
import FormSection from '../../Components/Form/FormSection.vue';
import FormCheck from '../../Components/Form/FormCheck.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import UploadProgressBar from '../../Components/UI/UploadProgressBar.vue';
import VideoFields from '../../Components/Landing/VideoFields.vue';
import { askConfirm } from '../../utils/confirm';
import { uploadedVideo } from '../../utils/homeVideo';
import { sendHomeVideo } from '../../utils/sendHomeVideo';

const props = defineProps({
    landing: Object,
    extraReady: { type: Boolean, default: false },
});

const { locale, t } = useNames();

// A video on this page: a link, or a file already sent to the site
let lastKey = 0;
const videoRow = (video = {}) => {
    const stored = uploadedVideo(video.url);
    return { key: ++lastKey, title: video.title || '', device: video.device || 'all', link: stored ? '' : video.url || '', stored };
};
// The first two places are always there: the video of computers, then the one of phones. The rest are for every device.
const videoRows = (videos = []) => {
    const own = ['computer', 'phone'].map((device) => videos.find((video) => video.device === device) || { device });
    return [...own, ...videos.filter((video) => !own.includes(video))].map(videoRow);
};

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

    show_about: props.landing.show_about ?? true,
    about_title_ar: props.landing.about_title_ar || '',
    about_title_en: props.landing.about_title_en || '',
    about_body_ar: props.landing.about_body_ar || '',
    about_body_en: props.landing.about_body_en || '',
    about_points: (props.landing.about_points || []).map((p) => ({ ...p })),

    show_features: Boolean(props.landing.show_features ?? true),
    features_title_ar: props.landing.features_title_ar || '',
    features_subtitle_ar: props.landing.features_subtitle_ar || '',
    features: (props.landing.features || []).map((f) => ({ ...f })),

    show_pricing: props.landing.show_pricing ?? true,
    pricing_title_ar: props.landing.pricing_title_ar || '',
    pricing_title_en: props.landing.pricing_title_en || '',
    pricing_subtitle_ar: props.landing.pricing_subtitle_ar || '',
    pricing_subtitle_en: props.landing.pricing_subtitle_en || '',

    show_faq: props.landing.show_faq ?? true,
    faq_title_ar: props.landing.faq_title_ar || '',
    faq_title_en: props.landing.faq_title_en || '',
    faqs: (props.landing.faqs || []).map((q) => ({ ...q })),

    show_cta: Boolean(props.landing.show_cta ?? true),
    cta_title_ar: props.landing.cta_title_ar || '',
    cta_subtitle_ar: props.landing.cta_subtitle_ar || '',

    show_contact: props.landing.show_contact ?? true,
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

    home_extra: {
        show_video: props.landing.home_extra?.show_video ?? true,
        videos: videoRows(props.landing.home_extra?.videos || []),
        show_app: props.landing.home_extra?.show_app ?? true,
        app_title: props.landing.home_extra?.app_title || '',
        app_text: props.landing.home_extra?.app_text || '',
        app_google: props.landing.home_extra?.app_google || '',
        app_apple: props.landing.home_extra?.app_apple || '',
    },
});

const openSections = reactive({
    visibility: true,
    hero: true,
    video: false,
    app: false,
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
    hero: ['hero_title_ar', 'hero_title_en', 'hero_subtitle_ar', 'hero_subtitle_en', 'hero_cta_primary_ar', 'hero_cta_primary_en', 'hero_cta_secondary_ar', 'hero_cta_secondary_en'],
    video: ['home_extra.videos'],
    app: ['home_extra.app_title', 'home_extra.app_text', 'home_extra.app_google', 'home_extra.app_apple'],
    about: ['about_title_ar', 'about_title_en', 'about_body_ar', 'about_body_en', 'about_points'],
    pricing: ['pricing_title_ar', 'pricing_title_en', 'pricing_subtitle_ar', 'pricing_subtitle_en'],
    faq: ['faq_title_ar', 'faq_title_en', 'faqs'],
    contact: ['contact_title_ar', 'contact_title_en', 'contact_subtitle_ar', 'contact_subtitle_en', 'contact_location_ar', 'contact_location_en', 'contact_email', 'contact_phone', 'contact_whatsapp'],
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

const removeAboutPoint = async (idx) => {
    const preview = form.about_points[idx]?.title_ar || form.about_points[idx]?.title_en || `#${idx + 1}`;
    const msg =
        locale.value === 'ar'
            ? `حذف البطاقة رقم ${idx + 1} (${preview})؟ لن تُحذف نهائياً إلا بعد حفظ التغييرات.`
            : `Remove item #${idx + 1} (${preview})? Changes are applied when you save.`;
    if (await askConfirm(msg)) {
        form.about_points.splice(idx, 1);
    }
};

const addVideo = () => form.home_extra.videos.push(videoRow());
const removeVideo = async (idx) => {
    if (await askConfirm(t('حذف هذا الفيديو؟ لن يُحذف نهائياً إلا بعد حفظ التغييرات.', 'Remove this video? Changes are applied when you save.'))) form.home_extra.videos.splice(idx, 1);
};
// The two videos change places, each with the file chosen for it
const swapVideos = () => {
    const [computer, phone, ...rest] = form.home_extra.videos;
    form.home_extra.videos = [{ ...phone, device: 'computer' }, { ...computer, device: 'phone' }, ...rest];
};
const videoCount = computed(() => form.home_extra.videos.filter((row) => row.link || row.stored).length);
// An empty place is not sent, so an error is looked up by the order the videos were sent in
let sentKeys = [];
const videoError = (row, field) => form.errors[`home_extra.videos.${sentKeys.indexOf(row.key)}.${field}`];

const addFaq = () => {
    openSections.faq = true;
    form.faqs.push({ q_ar: '', q_en: '', a_ar: '', a_en: '' });
};

const removeFaq = async (idx) => {
    const qPreview = form.faqs[idx]?.q_ar || form.faqs[idx]?.q_en || `#${idx + 1}`;
    const msg =
        locale.value === 'ar'
            ? `حذف السؤال رقم ${idx + 1} (${qPreview})؟ لن يُحذف نهائياً إلا بعد الضغط على حفظ التغييرات.`
            : `Remove FAQ #${idx + 1} (${qPreview})? Changes are applied when you save.`;
    if (await askConfirm(msg)) {
        form.faqs.splice(idx, 1);
    }
};

// Files chosen for the videos, by the key of their row. They are sent one after the other when the page is saved.
const videoFiles = new Map();
const summaries = reactive({});
const upload = ref(null); // { name, compressing, progress }
const uploadError = ref('');
let sending = null;
const stopUpload = () => sending?.abort();
onBeforeUnmount(stopUpload);

const chooseVideo = (row, file) => {
    delete summaries[row.key];
    if (file) videoFiles.set(row.key, file);
    else videoFiles.delete(row.key);
};

const sendVideos = async () => {
    const run = new AbortController();
    sending = run;
    uploadError.value = '';
    try {
        for (const { key } of [...form.home_extra.videos]) {
            const row = form.home_extra.videos.find((video) => video.key === key);
            const file = videoFiles.get(row.key);
            if (!file) continue;
            const name = { computer: t('فيديو الكمبيوتر', 'the computer video'), phone: t('فيديو الجوال', 'the phone video') }[row.device] || t('الفيديو', 'the video');
            upload.value = { name, compressing: true, progress: { percentage: 0 } };
            const sent = await sendHomeVideo(file, { signal: run.signal, locale: locale.value, onStep: (step) => { upload.value = { name, ...step }; } });
            row.stored = sent.url;
            if (sent.summary) summaries[row.key] = sent.summary;
            videoFiles.delete(row.key);
        }
        return !run.signal.aborted;
    } catch (error) {
        if (!run.signal.aborted) uploadError.value = error.message;
        return false;
    } finally {
        sending = null;
        upload.value = null;
    }
};

const submit = async () => {
    if (form.processing || sending) return;
    if (!(await sendVideos())) return;
    const filled = form.home_extra.videos.filter((row) => row.link || row.stored || row.device === 'all');
    sentKeys = filled.map((row) => row.key);
    form.transform((data) => ({
        ...data,
        home_extra: { ...data.home_extra, videos: filled.map((row) => ({ title: row.title, device: row.device, url: row.link || row.stored })) },
    })).put('/landing-management', { preserveScroll: true });
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'الصفحة الرئيسية' : 'Home Page'" />

    <AppLayout :title="t('الصفحة الرئيسية', 'Home Page')">
        <template #actions>
            <a href="/" target="_blank" rel="noopener noreferrer">
                <AppButton action="preview">{{ t('معاينة', 'Preview') }}</AppButton>
            </a>
        </template>

        <AppAlert v-if="totalErrors > 0" variant="danger">{{ t(`حقول تحتاج تصحيحًا: ${totalErrors}. فتحنا لك أقسامها.`, `Fields to fix: ${totalErrors}. Their sections are open.`) }}</AppAlert>

        <!-- novalidate: the browser cannot point at a field inside a closed section, the site opens it instead -->
        <form class="space-y-3" novalidate @submit.prevent="submit">
            <FormFold v-model:open="openSections.visibility" :title="t('إظهار الأقسام', 'Shown sections')" :error="sectionHasError('visibility')">
                <FormSection>
                    <FormCheck v-if="extraReady" v-model="form.home_extra.show_video" :label="t('الفيديوهات', 'Videos')" />
                    <FormCheck v-if="extraReady" v-model="form.home_extra.show_app" :label="t('تطبيق الجوال', 'Phone app')" />
                    <FormCheck v-model="form.show_about" :label="t('من نحن', 'About us')" />
                    <FormCheck v-model="form.show_pricing" :label="t('الباقات', 'Plans')" />
                    <FormCheck v-model="form.show_faq" :label="t('الأسئلة الشائعة', 'Questions')" />
                    <FormCheck v-model="form.show_contact" :label="t('تواصل معنا', 'Contact us')" />
                </FormSection>
            </FormFold>
            <FormFold v-model:open="openSections.hero" :title="t('أعلى الصفحة', 'Top of the page')" :error="sectionHasError('hero')">
                <FormSection :title="t('النصوص', 'Texts')">
                    <AppInput v-model="form.hero_title_ar" class="wide" dir="rtl" :label="t('العنوان', 'Title')" placeholder="مثال: كل ما يحتاجه معلم الحاسب" :error="form.errors.hero_title_ar" required />
                    <AppTextarea v-model="form.hero_subtitle_ar" class="wide" dir="rtl" :rows="3" :label="t('الوصف', 'Text')" placeholder="مثال: تحضير واختبارات وأوراق عمل جاهزة للمهارات الرقمية والتقنية الرقمية" :error="form.errors.hero_subtitle_ar" />
                    <AppInput v-model="form.hero_cta_primary_ar" dir="rtl" :label="t('الزر الأول', 'First button')" placeholder="مثال: تسجيل الدخول" :hint="t('يفتح صفحة تسجيل الدخول.', 'Opens the sign-in page.')" :error="form.errors.hero_cta_primary_ar" />
                    <AppInput v-model="form.hero_cta_secondary_ar" dir="rtl" :label="t('الزر الثاني', 'Second button')" placeholder="مثال: الاشتراكات" :error="form.errors.hero_cta_secondary_ar" />
                </FormSection>
            </FormFold>
            <AppAlert v-if="!extraReady" variant="warning">{{ t('لإضافة الفيديوهات وروابط التطبيق، اضغط الزر في صفحة «تحديث الموقع» مرة واحدة.', 'To add videos and the app links, press the button on the site update page once.') }}</AppAlert>
            <FormFold v-if="extraReady" v-model:open="openSections.video" :title="t('الفيديوهات', 'Videos')" :error="sectionHasError('video')" :count="videoCount" :note="t('فيديو للكمبيوتر وفيديو للجوال. ارفع الملف أو ضع رابطه، ثم احفظ التغييرات.', 'One for computers and one for phones. Upload a file or give its link, then save.')">
                <FormSection>
                    <VideoFields v-for="(row, idx) in form.home_extra.videos" :key="row.key" v-model="form.home_extra.videos[idx]" :title-error="videoError(row, 'title')" :url-error="videoError(row, 'url')" :summary="summaries[row.key]" :disabled="Boolean(upload)" @choose="chooseVideo(row, $event)" @remove="removeVideo(idx)" />
                    <div class="wide flex flex-wrap gap-2">
                        <AppButton v-if="videoCount > 1" variant="secondary" class="min-h-[44px] max-sm:w-full" :disabled="Boolean(upload)" @click="swapVideos"><ArrowLeftRight class="w-4 h-4" :stroke-width="1.75" aria-hidden="true" />{{ t('بدّل فيديو الكمبيوتر وفيديو الجوال', 'Swap the computer and phone videos') }}</AppButton>
                        <AppButton v-if="form.home_extra.videos.length < 8" action="add" variant="secondary" class="min-h-[44px] max-sm:w-full" @click="addVideo">{{ t('إضافة فيديو لكل الأجهزة', 'Add a video for every device') }}</AppButton></div>
                </FormSection>
            </FormFold>
            <FormFold v-if="extraReady" v-model:open="openSections.app" :title="t('تطبيق الجوال', 'Phone app')" :error="sectionHasError('app')" :note="t('المتجر الذي لا رابط له يظهر بكلمة «قريبًا».', 'A store without an address says «coming».')">
                <FormSection>
                    <AppInput v-model="form.home_extra.app_title" class="wide" dir="rtl" :label="t('العنوان', 'Title')" placeholder="مثال: مكتبتك في جيبك أينما كنت" :error="form.errors['home_extra.app_title']" />
                    <AppTextarea v-model="form.home_extra.app_text" class="wide" dir="rtl" :rows="2" :label="t('الوصف', 'Text')" placeholder="مثال: افتح ملفات دروسك من جوالك" :error="form.errors['home_extra.app_text']" />
                    <AppInput v-model="form.home_extra.app_google" type="url" dir="ltr" label="Google Play" placeholder="https://play.google.com/store/apps/details?id=..." :error="form.errors['home_extra.app_google']" />
                    <AppInput v-model="form.home_extra.app_apple" type="url" dir="ltr" label="App Store" placeholder="https://apps.apple.com/sa/app/..." :error="form.errors['home_extra.app_apple']" />
                </FormSection>
            </FormFold>
            <FormFold v-model:open="openSections.about" :title="t('من نحن', 'About us')" :error="sectionHasError('about')" :count="form.about_points.length">
                <FormSection :title="t('النصوص', 'Texts')">
                    <AppInput v-model="form.about_title_ar" class="wide" dir="rtl" :label="t('العنوان', 'Title')" placeholder="مثال: منصة لمعلمي الحاسب" :error="form.errors.about_title_ar" />
                    <AppTextarea v-model="form.about_body_ar" class="wide" dir="rtl" :rows="4" :label="t('النص', 'Text')" placeholder="مثال: نوفّر ملفات جاهزة لمواد الحاسب مرتبة حسب الصف والمادة والخدمة لتوفير وقت المعلم" :error="form.errors.about_body_ar" />
                </FormSection>
                <FormSection :title="t('البطاقات', 'Cards')">
                    <div v-for="(row, idx) in form.about_points" :key="idx" class="wide rounded-ctl border border-border">
                        <div class="flex items-center justify-between gap-2 px-4 py-2 border-b border-border-subtle bg-surface-subtle rounded-t-ctl">
                            <span class="text-sm font-bold text-ink tabular-nums">{{ idx + 1 }}</span>
                            <AppButton action="delete" size="sm" class="min-h-[40px]" @click="removeAboutPoint(idx)">{{ t('حذف', 'Delete') }}</AppButton>
                        </div>
                        <div class="p-4 grid gap-4">
                            <AppInput v-model="row.title_ar" dir="rtl" :label="t('العنوان', 'Title (Arabic)')" placeholder="مثال: ملفات جاهزة للطباعة" :error="form.errors[`about_points.${idx}.title_ar`]" required />
                            <AppTextarea v-model="row.desc_ar" dir="rtl" :label="t('الوصف', 'Text (Arabic)')" placeholder="مثال: أوراق عمل واختبارات بايثون مع نماذج الإجابة" :error="form.errors[`about_points.${idx}.desc_ar`]" :rows="2" required />
                        </div>
                    </div>
                    <div class="wide"><AppButton action="add" variant="secondary" class="min-h-[44px] max-sm:w-full" @click="addAboutPoint">{{ t('إضافة بطاقة', 'Add a card') }}</AppButton></div>
                </FormSection>
            </FormFold>
            <FormFold v-model:open="openSections.pricing" :title="t('عناوين الباقات', 'Plan titles')" :error="sectionHasError('pricing')" :note="t('الباقات نفسها تُعدّل من صفحة «الباقات».', 'The plans themselves are edited on the Plans page.')">
                <FormSection :title="t('النصوص', 'Texts')">
                    <AppInput v-model="form.pricing_title_ar" class="wide" dir="rtl" :label="t('العنوان', 'Title')" placeholder="مثال: باقات الاشتراك" :error="form.errors.pricing_title_ar" />
                    <AppInput v-model="form.pricing_subtitle_ar" class="wide" dir="rtl" :label="t('الوصف', 'Text')" placeholder="مثال: اختر الباقة المناسبة لمقرراتك" :error="form.errors.pricing_subtitle_ar" />
                </FormSection>
            </FormFold>
            <FormFold v-model:open="openSections.faq" :title="t('الأسئلة الشائعة', 'Questions')" :error="sectionHasError('faq')" :count="form.faqs.length">
                <FormSection :title="t('النصوص', 'Texts')">
                    <AppInput v-model="form.faq_title_ar" class="wide" dir="rtl" :label="t('العنوان', 'Title')" placeholder="مثال: الأسئلة الشائعة" :error="form.errors.faq_title_ar" />
                </FormSection>
                <FormSection :title="t('الأسئلة', 'Questions')">
                    <div v-for="(row, idx) in form.faqs" :key="idx" class="wide rounded-ctl border border-border">
                        <div class="flex items-center justify-between gap-2 px-4 py-2 border-b border-border-subtle bg-surface-subtle rounded-t-ctl">
                            <span class="text-sm font-bold text-ink tabular-nums">{{ idx + 1 }}</span>
                            <AppButton action="delete" size="sm" class="min-h-[40px]" @click="removeFaq(idx)">{{ t('حذف', 'Delete') }}</AppButton>
                        </div>
                        <div class="p-4 grid gap-4">
                            <AppInput v-model="row.q_ar" dir="rtl" :label="t('السؤال', 'Question (Arabic)')" placeholder="مثال: هل توجد ملفات مجانية؟" :error="form.errors[`faqs.${idx}.q_ar`]" required />
                            <AppTextarea v-model="row.a_ar" dir="rtl" :label="t('الإجابة', 'Answer (Arabic)')" placeholder="مثال: نعم، كل ملف عليه علامة «مجاني»" :error="form.errors[`faqs.${idx}.a_ar`]" :rows="3" required />
                        </div>
                    </div>
                    <div class="wide"><AppButton action="add" variant="secondary" class="min-h-[44px] max-sm:w-full" @click="addFaq">{{ t('إضافة سؤال', 'Add a question') }}</AppButton></div>
                </FormSection>
            </FormFold>
            <FormFold v-model:open="openSections.contact" :title="t('تواصل معنا', 'Contact us')" :error="sectionHasError('contact')">
                <FormSection :title="t('بيانات التواصل', 'Details')">
                    <AppInput v-model="form.contact_whatsapp" type="tel" dir="ltr" :label="t('واتساب', 'WhatsApp')" placeholder="966504883472" :error="form.errors.contact_whatsapp" :hint="t('يبدأ بـ 966 وبلا علامة +', 'Starts with 966, no + sign')" />
                    <AppInput v-model="form.contact_phone" type="tel" dir="ltr" :label="t('الجوال', 'Phone')" placeholder="00966504883472" :error="form.errors.contact_phone" />
                    <AppInput v-model="form.contact_email" type="email" dir="ltr" :label="t('البريد الإلكتروني', 'Email')" placeholder="support@cmp-tch.com" :error="form.errors.contact_email" class="wide" />
                </FormSection>
                <FormSection :title="t('النصوص', 'Texts')">
                    <AppInput v-model="form.contact_location_ar" dir="rtl" :label="t('الموقع', 'Location')" placeholder="مثال: الرياض، المملكة العربية السعودية" :error="form.errors.contact_location_ar" />
                    <AppInput v-model="form.contact_title_ar" class="wide" dir="rtl" :label="t('العنوان', 'Title')" placeholder="مثال: يسعدنا سماع رأيك" :error="form.errors.contact_title_ar" />
                    <AppInput v-model="form.contact_subtitle_ar" class="wide" dir="rtl" :label="t('الوصف', 'Text')" placeholder="مثال: نرد على رسالتك خلال يوم عمل" :error="form.errors.contact_subtitle_ar" />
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
                <FormSection :title="t('النصوص', 'Texts')">
                    <AppInput v-model="form.footer_text_ar" class="wide" dir="rtl" :label="t('نص الحقوق', 'Copyright')" placeholder="مثال: جميع الحقوق محفوظة لمعلم الحاسب" :error="form.errors.footer_text_ar" />
                </FormSection>
            </FormFold>

            <!-- Stays in sight while the page is scrolled -->
            <div class="sheet sticky bottom-0 z-10 px-4 sm:px-6 py-3.5 rounded-ctl border border-border bg-surface space-y-3">
                <AppAlert v-if="uploadError" variant="danger">{{ uploadError }}</AppAlert>
                <UploadProgressBar :processing="Boolean(upload)" :label="upload?.compressing ? t(`جارٍ ضغط ${upload.name}`, `Compressing: ${upload.name}`) : ''" :progress="upload?.progress" />
                <p v-if="upload" class="text-sm text-ink-secondary">{{ t('أبقِ الصفحة مفتوحة حتى ينتهي الرفع.', 'Keep this page open until the upload ends.') }}</p>
                <div class="flex flex-wrap gap-2">
                    <AppButton action="save" :loading="form.processing || Boolean(upload)" type="submit" class="min-h-[44px] px-6 max-sm:w-full">{{ upload?.compressing ? t('جارٍ الضغط...', 'Compressing...') : upload ? t('جارٍ الرفع...', 'Uploading...') : form.processing ? t('جارٍ الحفظ...', 'Saving...') : t('حفظ التغييرات', 'Save changes') }}</AppButton>
                    <AppButton v-if="upload" action="cancel" variant="secondary" class="min-h-[44px] max-sm:w-full" @click="stopUpload">{{ t('إلغاء الرفع', 'Cancel the upload') }}</AppButton>
                </div>
            </div>
        </form>
    </AppLayout>
</template>
