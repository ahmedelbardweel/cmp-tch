<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { Award, Bell, BookOpen, CalendarDays, ChartNoAxesColumn, ClipboardCheck, FileCheck, FilePenLine, Files, FolderTree, GraduationCap, HardDrive, LayoutGrid, LifeBuoy, Monitor, MoonStar, Presentation, Search, Smartphone, Tags } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import { useServiceGroup } from '../../composables/useServiceGroup';
import HomeSection from './HomeSection.vue';
import SlideRow from './SlideRow.vue';

// What the site offers, eighteen cards, six on a slide: first the sections of the library, which open it, then what the site does.
const props = defineProps({ services: { type: Array, default: () => [] } });
const { t, nameOf } = useNames();
const { groups, choose } = useServiceGroup(computed(() => props.services));

const ICONS = { exams: FileCheck, booklets: Files, lesson: Presentation, homework: ClipboardCheck, plans: CalendarDays, records: ChartNoAxesColumn, books: BookOpen, lab: Monitor, portfolio: Award };
const more = computed(() => [
    { icon: FilePenLine, name: t('ملفات قابلة للتعديل', 'Files you can edit'), text: t('عدّل ملفات الدروس بما يناسب صفّك وأسلوبك.', 'Edit the lesson files to suit your class.') },
    { icon: FolderTree, name: t('ترتيب حسب الصف والمادة', 'Arranged by grade and subject'), text: t('تختار صفّك فتصل إلى ملفات مادّتك مباشرة.', 'Choose your grade and reach your files.') },
    { icon: GraduationCap, name: t('صفحة للطلاب', 'A page for students'), text: t('يحمّل الطالب ملفات صفّه من دون تسجيل.', 'Students download their files without signing in.') },
    { icon: Search, name: t('بحث سريع', 'Quick search'), text: t('اكتب اسم الملف أو الدرس لتصل إليه.', 'Type a file or lesson name to reach it.') },
    { icon: HardDrive, name: t('حجم الملف قبل تنزيله', 'The size before you download'), text: t('ترى حجم الملف وعدد مرات تنزيله.', 'See the size and how often it was downloaded.') },
    { icon: Bell, name: t('إشعارات بالجديد', 'News of what is new'), text: t('يصلك كل جديد يخص حسابك وملفاتك.', 'News about your account and files reaches you.') },
    { icon: LifeBuoy, name: t('بلاغ عن مشكلة', 'Report a problem'), text: t('أبلغنا عن أي ملف من بطاقته نفسها.', 'Tell us about any file from its own card.') },
    { icon: Smartphone, name: t('يعمل على الجوال', 'Works on your phone'), text: t('افتح ملفاتك من الجوال أو الكمبيوتر.', 'Open your files on a phone or a computer.') },
    { icon: MoonStar, name: t('مظهر فاتح وداكن', 'Light and dark'), text: t('اختر المظهر الذي يريح عينيك.', 'Choose the look that rests your eyes.') },
    { icon: Tags, name: t('باقات بحسب حاجتك', 'Plans that fit'), text: t('اشترك في مادة واحدة أو في كل المواد.', 'One subject, or all of them.') },
]);
const cards = computed(() => [
    ...groups.value.map((group) => ({ key: group.key, icon: ICONS[group.key] || LayoutGrid, name: group.name, text: group.types.map(nameOf).join(t('، ', ', ')) })),
    ...more.value,
].slice(0, 18));
const pages = computed(() => Array.from({ length: Math.ceil(cards.value.length / 6) }, (_, n) => cards.value.slice(n * 6, n * 6 + 6)));
</script>

<template>
    <HomeSection id="services" band :title="t('كل ما تحتاجه لفصلك الدراسي', 'Everything for your term')" :text="t('خدمات ومزايا توفّر عليك وقت التحضير من أول يوم.', 'Services that save you preparation time from the first day.')">
        <SlideRow auto :pages="pages" :label="t('مزايا الموقع', 'What the site offers')">
            <template #default="{ page }">
                <ul class="h-full grid grid-cols-2 lg:grid-cols-3 auto-rows-fr gap-2.5 sm:gap-4">
                    <li v-for="card in page" :key="card.name" class="min-w-0">
                        <component :is="card.key ? Link : 'div'" :href="card.key ? '/library' : undefined" :class="['h-full rounded-card border border-border bg-surface p-3.5 sm:p-5 flex flex-col items-center text-center', card.key ? 'card-link' : '']" @click="card.key && choose(card.key)">
                            <span class="home-tile text-accent"><component :is="card.icon" class="w-5 h-5" :stroke-width="1.75" aria-hidden="true" /></span>
                            <span class="mt-2.5 text-base sm:text-[20px] font-bold text-primary-dark leading-relaxed">{{ card.name }}</span>
                            <span class="mt-0.5 text-sm sm:text-[16px] text-ink-secondary leading-relaxed line-clamp-3 sm:line-clamp-2">{{ card.text }}</span>
                        </component>
                    </li>
                </ul>
            </template>
        </SlideRow>
    </HomeSection>
</template>
