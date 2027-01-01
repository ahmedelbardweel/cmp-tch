/** One line saying what a plan opens */
export const planSells = (plan, ar) => {
    const parts = [];
    if (plan.covers_content !== false) {
        parts.push(plan.subjects_limit
            ? (ar ? `ملفات مقررات تختارها (حتى ${plan.subjects_limit})` : `Files of up to ${plan.subjects_limit} subjects you pick`)
            : (ar ? 'ملفات المواد' : 'Subject files'));
    }
    if (plan.includes_courses !== false) parts.push(ar ? 'الرخصة المهنية' : 'Professional licence');
    return (ar ? 'تشمل: ' : 'Includes: ') + parts.join(ar ? '، ' : ', ');
};
