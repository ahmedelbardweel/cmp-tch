<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { Award, BookOpen, CalendarDays, ChartNoAxesColumn, ClipboardCheck, FileCheck, Files, LayoutGrid, Monitor, Presentation } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import { useServiceGroup } from '../../composables/useServiceGroup';
import HomeSection from './HomeSection.vue';

// The sections of the library with the services inside them. A press opens the library on that section.
const props = defineProps({ services: { type: Array, default: () => [] } });
const { t, nameOf } = useNames();
const { groups, choose } = useServiceGroup(computed(() => props.services));

const ICONS = { exams: FileCheck, booklets: Files, lesson: Presentation, homework: ClipboardCheck, plans: CalendarDays, records: ChartNoAxesColumn, books: BookOpen, lab: Monitor, portfolio: Award };
const within = (group) => group.types.map(nameOf).join(t('، ', ', '));
</script>

<template>
    <HomeSection id="services" :label="t('أقسام المكتبة', 'Sections of the library')" :title="t('كل الخدمات في أقسام واضحة', 'Every service in a clear section')" :text="t('اختر القسم لتصل إلى خدماته في مادتك.', 'Choose a section to reach its services in your subject.')">
        <ul class="grid grid-cols-2 lg:grid-cols-3 gap-2.5 sm:gap-4">
            <li v-for="group in groups" :key="group.key" class="min-w-0 max-lg:last:odd:col-span-2">
                <Link href="/library" class="card-link h-full rounded-card border border-border bg-surface p-4 sm:px-5 sm:pt-4 sm:pb-5 flex flex-col" @click="choose(group.key)">
                    <span class="home-tile"><component :is="ICONS[group.key] || LayoutGrid" class="w-[18px] h-[18px]" :stroke-width="1.75" aria-hidden="true" /></span>
                    <span class="mt-2 text-base sm:text-[20px] font-bold text-primary-dark leading-relaxed">{{ group.name }}</span>
                    <span class="mt-0.5 text-sm sm:text-[16px] text-ink-secondary leading-relaxed line-clamp-3 sm:line-clamp-2">{{ within(group) }}</span>
                </Link>
            </li>
        </ul>
    </HomeSection>
</template>
