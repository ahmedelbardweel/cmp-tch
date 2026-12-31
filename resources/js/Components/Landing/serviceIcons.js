import { Award, BookOpen, ClipboardCheck, FileText, Files, GraduationCap, Layers, ListChecks, Monitor, NotebookPen, Presentation, Table2 } from 'lucide-vue-next';

const BY_SECTION = {
    exams: ClipboardCheck,
    booklets: Files,
    lesson: NotebookPen,
    homework: ListChecks,
    plans: Layers,
    records: Table2,
    books: BookOpen,
    lab: Monitor,
    portfolio: Award,
};
export const sectionIcon = (key) => BY_SECTION[key] || FileText;

// The admin writes the cards as text, so the picture is found from the words of the title
const BY_WORD = [
    [/رخصة/, GraduationCap],
    [/اختبار|أسئلة/, ClipboardCheck],
    [/سجل|تقرير|تقارير|درجات/, Table2],
    [/إنجاز|شهاد/, Award],
    [/عرض|عروض/, Presentation],
    [/تحضير/, NotebookPen],
    [/مذكر|أوراق|ملخص/, Files],
    [/توزيع|خطة|خطط/, Layers],
    [/كتاب|كتب/, BookOpen],
    [/برنامج|برامج|معمل/, Monitor],
];
export const wordIcon = (title) => BY_WORD.find(([words]) => words.test(title || ''))?.[1] || FileText;
