<script setup>
import { computed, ref } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { CircleCheck, Plus, Star } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import AppInput from '../UI/AppInput.vue';
import AppTextarea from '../UI/AppTextarea.vue';
import FormCard from '../Form/FormCard.vue';
import FormSection from '../Form/FormSection.vue';
import SectionHead from './SectionHead.vue';
import SlideRow from './SlideRow.vue';

// Only what the owner approved, and a button for anyone to add an opinion, which waits for the owner first.
const props = defineProps({
    reviews: { type: Array, default: () => [] },
    // Beside the licence on a computer: two cards on a slide
    side: { type: Boolean, default: false },
});
const { t } = useNames();
const page = usePage();
const signedIn = computed(() => Boolean(page.props.auth?.user));
const size = computed(() => (props.side ? 2 : 3));
const pages = computed(() => Array.from({ length: Math.ceil(props.reviews.length / size.value) }, (_, n) => props.reviews.slice(n * size.value, (n + 1) * size.value)));

const writing = ref(false);
const sent = ref(false);
// «website» is not seen by people; only a machine fills it
const form = useForm({ author_name: '', author_title: '', rating: 5, content: '', website: '' });
const submit = () => form.post('/reviews', {
    preserveScroll: true,
    onSuccess: () => {
        form.reset();
        writing.value = false;
        sent.value = true;
    },
});
</script>

<template>
    <section id="reviews" class="scroll-mt-20 flex flex-col min-w-0">
        <SectionHead :title="t('آراء المعلمين', 'What teachers say')" :text="t('كلمات من زملائك في الميدان.', 'Words from your colleagues.')" />
        <div class="mt-5 sm:mt-7 flex-1 flex flex-col">
            <SlideRow v-if="pages.length" class="flex-1" :pages="pages" :label="t('آراء المعلمين', 'Teacher reviews')">
                <template #default="{ page: group }">
                    <div :class="['h-full grid gap-3 sm:gap-4', side ? '' : 'md:grid-cols-3']">
                        <figure v-for="rev in group" :key="rev.id" class="rounded-card border border-border bg-surface p-5 flex flex-col min-w-0">
                            <div class="flex gap-0.5" role="img" :aria-label="t(`${rev.rating} من 5`, `${rev.rating} of 5`)">
                                <Star v-for="n in 5" :key="n" :class="['w-[18px] h-[18px]', n <= rev.rating ? 'text-logo fill-current' : 'text-border-strong']" :stroke-width="1.5" aria-hidden="true" />
                            </div>
                            <blockquote class="mt-2.5 flex-1 text-[15px] sm:text-[16px] text-ink-secondary leading-[1.85] line-clamp-5 break-words">«{{ rev.content }}»</blockquote>
                            <figcaption class="mt-3 pt-3 border-t border-border-subtle">
                                <span class="block text-base font-bold text-ink">{{ rev.author_name }}</span>
                                <span v-if="rev.author_title" class="block text-sm text-ink-muted">{{ rev.author_title }}</span>
                            </figcaption>
                        </figure>
                    </div>
                </template>
            </SlideRow>
            <p v-else class="flex-1 min-h-40 grid place-items-center rounded-card border border-dashed border-border-strong p-6 text-center text-base text-ink-secondary">{{ t('كن أول من يكتب رأيه في الموقع.', 'Be the first to write an opinion.') }}</p>

            <p v-if="sent" role="status" class="mt-4 min-h-[48px] flex items-center justify-center gap-2 text-center text-[15px] font-semibold text-success"><CircleCheck class="w-5 h-5 shrink-0" :stroke-width="1.75" aria-hidden="true" />{{ t('شكرًا لك. سيظهر رأيك بعد مراجعته.', 'Thank you. Your opinion shows after we review it.') }}</p>
            <button v-else type="button" class="mt-4 home-btn self-center max-sm:w-full bg-logo hover:bg-logo-hover text-on-accent cursor-pointer" @click="writing = true"><Plus class="w-[18px] h-[18px]" :stroke-width="2" aria-hidden="true" />{{ t('أضف رأيك', 'Add your opinion') }}</button>
        </div>

        <FormCard v-if="writing" :title="t('أضف رأيك', 'Add your opinion')" :note="t('نراجع الرأي أولًا، ثم ننشره في الصفحة الرئيسية.', 'We review it first, then show it on the home page.')" :submit="t('إرسال الرأي', 'Send')" :busy="form.processing" :busy-text="t('جارٍ الإرسال', 'Sending')" :on-cancel="() => { writing = false; }" @submit="submit">
            <FormSection>
                <fieldset class="wide">
                    <legend class="text-sm font-medium text-ink">{{ t('التقييم', 'Rating') }}</legend>
                    <div class="mt-1 flex">
                        <button v-for="n in 5" :key="n" type="button" :aria-pressed="n === form.rating" :aria-label="t(`${n} من 5`, `${n} of 5`)" class="w-11 h-11 inline-flex items-center justify-center rounded-full cursor-pointer hover:bg-surface-subtle" @click="form.rating = n"><Star :class="['w-7 h-7', n <= form.rating ? 'text-logo fill-current' : 'text-border-strong']" :stroke-width="1.5" aria-hidden="true" /></button>
                    </div>
                </fieldset>
                <AppInput v-if="!signedIn" id="review-name" v-model="form.author_name" autocomplete="name" :label="t('الاسم', 'Name')" :placeholder="t('مثال: أحمد محمد', 'e.g. Ahmed Mohammed')" :error="form.errors.author_name" required />
                <AppInput id="review-title" v-model="form.author_title" :label="t('عملك (اختياري)', 'Your work (optional)')" :placeholder="t('مثال: معلم حاسب، المرحلة المتوسطة', 'e.g. Computer teacher')" :error="form.errors.author_title" />
                <AppTextarea id="review-content" v-model="form.content" class="wide" :rows="4" :label="t('رأيك', 'Your opinion')" :placeholder="t('مثال: وفّرت عليّ الملفات الجاهزة وقت التحضير', 'e.g. The ready files saved me time')" :error="form.errors.content" required />
                <input v-model="form.website" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" class="sr-only" />
            </FormSection>
        </FormCard>
    </section>
</template>
