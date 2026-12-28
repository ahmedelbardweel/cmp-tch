import { shallowRef } from 'vue';

/**
 * What the «+ add» option at the top of a list can add.
 * With `url` it is saved in a small window over the page, so nothing typed below it is lost.
 * With `href` the thing has a long form of its own, and the option leads to it.
 * texts: [option and window title, field label, example], Arabic then English
 */
export const KINDS = {
    year: { can: 'curriculum.manage', url: '/curriculum/years', field: 'name_ar', ar: ['إضافة عام دراسي', 'اسم العام', 'مثال: 1449–1450 هـ'], en: ['Add academic year', 'Year name', 'e.g. 2027–2028'] },
    semester: { can: 'curriculum.manage', url: '/curriculum/semesters', field: 'name_ar', ar: ['إضافة فصل دراسي', 'اسم الفصل', 'مثال: الفصل الدراسي الثاني'], en: ['Add semester', 'Semester name', 'e.g. Second semester'] },
    stage: { can: 'edu_settings.manage', url: '/edu/stages', field: 'name_ar', ar: ['إضافة مرحلة', 'اسم المرحلة', 'مثال: المتوسطة'], en: ['Add stage', 'Stage name', 'e.g. Middle school'] },
    grade: { can: 'edu_settings.manage', url: '/edu/grades', field: 'name_ar', ar: ['إضافة صف', 'اسم الصف', 'مثال: الأول المتوسط'], en: ['Add grade', 'Grade name', 'e.g. Grade 7'] },
    track: { can: 'edu_settings.manage', url: '/edu/tracks', field: 'name_ar', ar: ['إضافة مسار', 'اسم المسار', 'مثال: مسار علوم الحاسب والهندسة'], en: ['Add track', 'Track name', 'e.g. Computer science and engineering'] },
    subject: { can: 'edu_settings.manage', url: '/edu/subjects', field: 'name_ar', ar: ['إضافة مادة', 'اسم المادة', 'مثال: الذكاء الاصطناعي'], en: ['Add subject', 'Subject name', 'e.g. Artificial Intelligence'] },
    gradeSubject: { can: 'curriculum.manage', url: '/curriculum/assign', field: 'subject_name', ar: ['إضافة مادة لهذا الصف', 'اسم المادة', 'مثال: الذكاء الاصطناعي'], en: ['Add a subject to this grade', 'Subject name', 'e.g. Artificial Intelligence'] },
    unit: { can: 'curriculum.manage', url: '/curriculum/units', field: 'title_ar', ar: ['إضافة وحدة', 'اسم الوحدة', 'مثال: البرمجة مع بايثون'], en: ['Add unit', 'Unit name', 'e.g. Programming with Python'] },
    lesson: { can: 'curriculum.manage', url: '/curriculum/lessons', field: 'title_ar', ar: ['إضافة درس', 'اسم الدرس', 'مثال: الجملة الشرطية في بايثون'], en: ['Add lesson', 'Lesson name', 'e.g. Conditions in Python'] },
    contentType: { can: 'edu_settings.manage', url: '/edu/taxonomy', field: 'name_ar', extra: { kind: 'content_type' }, ar: ['إضافة نوع ملف', 'اسم النوع', 'مثال: ورقة عمل'], en: ['Add file type', 'Type name', 'e.g. Worksheet'] },
    questionType: { can: 'edu_settings.manage', url: '/edu/taxonomy', field: 'name_ar', extra: { kind: 'question_type' }, ar: ['إضافة نوع أسئلة', 'اسم النوع', 'مثال: اختيار من متعدد'], en: ['Add question type', 'Type name', 'e.g. Multiple choice'] },
    difficulty: { can: 'edu_settings.manage', url: '/edu/taxonomy', field: 'name_ar', extra: { kind: 'difficulty_level' }, ar: ['إضافة مستوى صعوبة', 'اسم المستوى', 'مثال: متوسط'], en: ['Add difficulty level', 'Level name', 'e.g. Medium'] },
    category: { can: 'landing.manage', url: '/store-management/categories', field: 'name_ar', ar: ['إضافة تصنيف', 'اسم التصنيف', 'مثال: عروض تقديمية'], en: ['Add category', 'Category name', 'e.g. Presentations'] },
    plan: { can: 'subscriptions.manage', href: '/subscriptions?add=1', ar: ['إضافة باقة'], en: ['Add plan'] },
    user: { can: 'users.create', href: '/users?add=1', ar: ['إضافة مستخدم'], en: ['Add user'] },
    curriculum: { can: 'curriculum.manage', href: '/content?add=1', ar: ['إضافة مادة إلى صف'], en: ['Add a subject to a grade'] },
};

/** The open window: { kind, extra, choices, names, added, select }, or null */
export const quickAdd = shallowRef(null);

/** Pages reached from the option open their form at once */
export const wantsAdd = (url) => new URLSearchParams(url.split('?')[1]).get('add') === '1';

/**
 * The option is not a value, so choosing it must reach no form: the change is stopped before the
 * list hears it and the earlier choice is put back.
 */
export const watchAddOptions = (visit) => {
    const earlier = new WeakMap();
    const remember = (e) => {
        if (e.target instanceof HTMLSelectElement) earlier.set(e.target, e.target.selectedOptions[0]);
    };
    const changed = (e) => {
        if (!(e.target instanceof HTMLSelectElement)) return;
        const open = e.target.selectedOptions[0]?.quickAdd;
        if (!open) return remember(e);
        e.stopImmediatePropagation();
        const before = earlier.get(e.target);
        if (before?.isConnected && !before.quickAdd) before.selected = true;
        else e.target.selectedIndex = -1;
        const request = open();
        if (KINDS[request.kind].href) visit(KINDS[request.kind].href);
        else quickAdd.value = { ...request, select: e.target };
    };
    const input = (e) => {
        if (e.target instanceof HTMLSelectElement && e.target.selectedOptions[0]?.quickAdd) e.stopImmediatePropagation();
    };
    document.addEventListener('focusin', remember, true);
    document.addEventListener('input', input, true);
    document.addEventListener('change', changed, true);
    return () => {
        document.removeEventListener('focusin', remember, true);
        document.removeEventListener('input', input, true);
        document.removeEventListener('change', changed, true);
    };
};
