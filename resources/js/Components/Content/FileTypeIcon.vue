<script setup>
import { computed } from 'vue';
import {
    Award, BookCheck, BookMarked, BookOpen, Brain, CalendarDays, CalendarRange, ChartColumn, ChartPie, CircleCheckBig,
    ClipboardCheck, ClipboardList, ClipboardPen, CodeXml, Database, Dumbbell, FileChartColumn, FileQuestionMark, FileText, FileUser,
    Flag, Folder, FolderOpen, Globe, GraduationCap, HeartPulse, Languages, Lightbulb, ListChecks, ListTree, MonitorDown, MonitorPlay,
    Network, Newspaper, NotebookPen, NotebookText, Paperclip, PartyPopper, Percent, Play, Presentation, Puzzle, Repeat, Rocket,
    ScrollText, Search, Shuffle, Sparkles, Target, Trophy, UsersRound, Video,
} from 'lucide-vue-next';

// The picture of a file type, by its slug in database/data/services.php. A type added from the site gets a plain file.
const props = defineProps({
    slug: { type: String, default: '' },
    box: { type: String, default: 'w-10 h-10' },
    icon: { type: String, default: 'w-5 h-5' },
});

const icons = {
    preparation: NotebookPen, goals: Target, presentation: Presentation, story: ScrollText, 'story-video': Play, 'intro-video': Video,
    'explain-video': MonitorPlay, article: Newspaper, homeland: Flag, 'concept-map': Network, 'thinking-skills': Brain,
    'active-learning': UsersRound, strategies: Lightbulb, vark: Puzzle, welcome: PartyPopper, awareness: Sparkles,
    exam: ClipboardCheck, 'periodic-exam': ClipboardList, 'diagnostic-exam': Search, 'final-exam': GraduationCap, 'question-bank': FileQuestionMark,
    'paper-assessment': CircleCheckBig, 'online-assessment': ListChecks, 'online-homework': Globe, 'homework-repeat': Repeat, competition: Trophy,
    worksheet: ClipboardPen, 'class-activities': Dumbbell, summary: NotebookText, enrichment: Rocket, 'enrichment-video': Video,
    'content-plan': ListTree, 'curriculum-plan': CalendarRange, 'weekly-plan': CalendarDays, remedial: HeartPulse,
    'learning-loss-paper': HeartPulse, 'learning-loss-online': Globe, 'basic-skills': ListChecks,
    'follow-up': ClipboardList, 'active-learning-record': UsersRound, 'grade-plan': Percent, 'results-analysis': ChartColumn, 'item-analysis': ChartPie, reports: FileChartColumn,
    'student-book': BookOpen, 'book-solutions': BookCheck, 'teacher-guide': BookMarked, 'book-attachments': Paperclip, glossary: Languages,
    code: CodeXml, programs: MonitorDown, 'program-alternatives': Shuffle, 'lab-backup': Database,
    'paper-portfolio': Folder, 'online-portfolio': FolderOpen, certificates: Award, cv: FileUser,
};
const component = computed(() => icons[props.slug] || FileText);
</script>

<template>
    <span :class="[box, 'shrink-0 rounded-[5px] inline-flex items-center justify-center bg-primary-soft text-primary-dark']" aria-hidden="true">
        <component :is="component" :class="icon" :stroke-width="1.75" />
    </span>
</template>
