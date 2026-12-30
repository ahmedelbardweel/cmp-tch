import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useLocale } from './useLocale';

/** Arabic or English name of a record, and the texts shared by the content screens. */
export function useNames() {
    const { locale } = useLocale();
    const t = (ar, en) => (locale.value === 'ar' ? ar : en);
    // The same sentence to the person signed in: a man, then a woman
    const page = usePage();
    const gender = computed(() => page.props.auth?.user?.gender);
    const you = (man, woman, en) => t(gender.value === 'female' ? woman : man, en);
    const wordingOf = (who) => (who === 'female' ? t('بصيغة المعلمة', 'Worded for women') : t('بصيغة المعلم', 'Worded for men'));
    const pick = (obj, key) => (obj ? t(obj[`${key}_ar`], obj[`${key}_en`] || obj[`${key}_ar`]) : '');

    const nameOf = (obj) => pick(obj, 'name');
    const titleOf = (obj) => pick(obj, 'title');
    const subjectName = (row) => [nameOf(row?.subject), nameOf(row?.track)].filter(Boolean).join(' — ');

    /** Arabic counting: ملف واحد، ملفان، 3 ملفات، 11 ملفًا */
    const filesCount = (n) => {
        if (locale.value !== 'ar') return n === 1 ? '1 file' : `${n} files`;
        if (n === 0) return 'لا توجد ملفات';
        if (n === 1) return 'ملف واحد';
        if (n === 2) return 'ملفان';
        const rest = n % 100;
        if (rest >= 3 && rest <= 10) return `${n} ملفات`;
        return rest >= 11 ? `${n} ملفًا` : `${n} ملف`;
    };

    const statusOf = (status) => ({
        draft: { variant: 'neutral', label: t('مسودة', 'Draft') },
        in_review: { variant: 'accent', label: t('بانتظار الاعتماد', 'Waiting for approval') },
        published: { variant: 'success', label: t('منشور', 'Published') },
        archived: { variant: 'danger', label: t('مخفي عن المعلمين', 'Hidden from teachers') },
    })[status] || { variant: 'neutral', label: status };

    return { locale, t, you, gender, wordingOf, nameOf, titleOf, subjectName, filesCount, statusOf };
}
