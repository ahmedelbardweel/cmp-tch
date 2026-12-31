import { Award, CalendarDays, ChartNoAxesColumn, FileCheck, BookOpen, FileText, Files, GraduationCap, Monitor, Presentation } from 'lucide-vue-next';

// The admin writes the cards as text, so the picture is found from the words of the title
const BY_WORD = [
    [/رخصة/, GraduationCap],
    [/اختبار|أسئلة/, FileCheck],
    [/سجل|تقرير|تقارير|درجات/, ChartNoAxesColumn],
    [/إنجاز|شهاد/, Award],
    [/عرض|عروض/, Presentation],
    [/تحضير/, FileText],
    [/مذكر|أوراق|ملخص/, Files],
    [/توزيع|خطة|خطط/, CalendarDays],
    [/كتاب|كتب/, BookOpen],
    [/برنامج|برامج|معمل/, Monitor],
];
export const wordIcon = (title) => BY_WORD.find(([words]) => words.test(title || ''))?.[1] || FileText;
