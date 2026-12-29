// The groups of services, in the order of the owner's list of services (database/data/services.php)
const NAMES = {
    lesson: ['تحضير الدرس وشرحه', 'Preparing and explaining'],
    exams: ['الاختبارات والواجبات', 'Exams and homework'],
    booklets: ['المذكرات', 'Booklets'],
    plans: ['الخطط والفاقد التعليمي', 'Plans and learning loss'],
    records: ['السجلات والدرجات', 'Records and marks'],
    books: ['الكتب والمراجع', 'Books and references'],
    lab: ['البرامج والمعمل', 'Programs and lab'],
    portfolio: ['ملف الإنجاز والشهادات', 'Portfolio and certificates'],
    other: ['خدمات أخرى', 'Other services'],
};

/** [{ key, name, types }] without empty groups. A service added from the site has no group and goes last. */
export const groupTypes = (types, locale) =>
    Object.entries(NAMES)
        .map(([key, [ar, en]]) => ({
            key,
            name: locale === 'ar' ? ar : en,
            types: (types || []).filter((type) => (NAMES[type.category] ? type.category : 'other') === key),
        }))
        .filter((group) => group.types.length);
