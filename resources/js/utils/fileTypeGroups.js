// The sections of the services. The keys are also in ContentType::CATEGORIES.
const NAMES = {
    exams: ['الاختبارات', 'Exams'],
    booklets: ['المذكرات', 'Booklets'],
    lesson: ['التحضير والشرح', 'Preparing and explaining'],
    homework: ['الواجبات والتقويم', 'Homework and assessment'],
    plans: ['الخطط والفاقد التعليمي', 'Plans and learning loss'],
    records: ['السجلات والدرجات', 'Records and marks'],
    books: ['الكتب والمراجع', 'Books and references'],
    lab: ['البرامج والمعمل', 'Programs and lab'],
    portfolio: ['ملف الإنجاز والشهادات', 'Portfolio and certificates'],
    other: ['خدمات أخرى', 'Other services'],
};

const nameIn = (key, locale) => NAMES[key][locale === 'ar' ? 0 : 1];

/** A service added without a section goes with the others, last. */
export const groupOf = (type) => (NAMES[type.category] ? type.category : 'other');

/** [{ key, name, types }] without empty groups */
export const groupTypes = (types, locale) =>
    Object.keys(NAMES)
        .map((key) => ({ key, name: nameIn(key, locale), types: (types || []).filter((type) => groupOf(type) === key) }))
        .filter((group) => group.types.length);

/** The sections to choose from: [{ value, label }] */
export const groupOptions = (locale) => Object.keys(NAMES).map((key) => ({ value: key === 'other' ? '' : key, label: nameIn(key, locale) }));
