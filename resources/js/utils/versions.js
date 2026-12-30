/**
 * What one person sees of a content that may be worded for a man and for a woman: their own wording,
 * or the other one when theirs was not added. Files without an audience are for both.
 *
 * who: 'male' | 'female'; someone who has not answered yet starts on the man's wording
 */
export const versionOf = (file, who) => {
    const mine = who === 'female' ? 'female' : 'male';
    const theirs = mine === 'female' ? 'male' : 'female';
    const all = file.attachments || [];
    const has = (audience) => all.some((att) => att.audience === audience);
    const shown = has(mine) || !has(theirs) ? mine : theirs;

    const texts = file.two_versions ? { male: file.body, female: file.body_female } : { male: file.body, female: file.body };
    const text = texts[mine] || texts[theirs] || '';
    const borrowedText = Boolean(file.two_versions && text && !texts[mine]);

    return {
        attachments: all.filter((att) => !att.audience || att.audience === shown),
        text,
        // The wording shown instead of this person's own, if any
        borrowed: shown !== mine || borrowedText ? theirs : null,
        // There is another wording to switch to
        both: (has('male') && has('female')) || Boolean(file.two_versions && file.body && file.body_female),
    };
};
