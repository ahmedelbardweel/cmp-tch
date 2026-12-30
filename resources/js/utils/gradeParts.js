const ORDINALS = { الأول: 1, الثاني: 2, الثالث: 3, الرابع: 4, الخامس: 5, السادس: 6 };

/** «الثالث الثانوي» as { number: 3, stage: 'ثانوي' }, or null for a grade named in another way */
export const gradeParts = (name = '') => {
    const [first, ...rest] = name.trim().split(/\s+/);
    const number = ORDINALS[first];
    return number && rest.length === 1 ? { number, stage: rest[0].replace(/^ال/, '') } : null;
};
