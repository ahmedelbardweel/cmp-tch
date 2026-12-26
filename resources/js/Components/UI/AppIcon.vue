<script setup>
import { computed } from 'vue';
import {
    Bell,
    Bookmark,
    BookOpen,
    ChevronDown,
    Clock,
    Code2,
    CreditCard,
    FileText,
    Globe,
    GraduationCap,
    Laptop,
    Layers,
    LayoutDashboard,
    LogOut,
    Moon,
    Newspaper,
    Paperclip,
    PlaySquare,
    Settings,
    ShieldCheck,
    Sun,
    Tag,
    Users,
    Wallet,
} from 'lucide-vue-next';

const props = defineProps({
    name: {
        type: String,
        required: true,
    },
    size: {
        type: String,
        default: 'w-4 h-4',
    },
    strokeWidth: {
        type: Number,
        default: 1.75,
    },
});

const icons = {
    dashboard: LayoutDashboard,
    library: BookOpen,
    content: Layers,
    course: PlaySquare,
    edu: GraduationCap,
    billing: CreditCard,
    users: Users,
    news: Newspaper,
    site: Globe,
    code: Code2,
    settings: Settings,
    device: Laptop,
    shield: ShieldCheck,
    wallet: Wallet,
    file: FileText,
    tag: Tag,
    clock: Clock,
    bookmark: Bookmark,
    paperclip: Paperclip,
    logout: LogOut,
    sun: Sun,
    moon: Moon,
    bell: Bell,
    chevronDown: ChevronDown,
};

const iconComponent = computed(() => icons[props.name] || LayoutDashboard);
</script>

<template>
    <component
        :is="iconComponent"
        :stroke-width="strokeWidth"
        :class="[size, 'shrink-0']"
        aria-hidden="true"
    />
</template>
