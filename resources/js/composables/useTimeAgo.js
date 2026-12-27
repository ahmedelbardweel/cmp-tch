import { useNames } from './useNames';

const UNITS = [
    ['day', 86400],
    ['hour', 3600],
    ['minute', 60],
];

/** "قبل 5 دقائق" for the last week, then the date */
export function useTimeAgo() {
    const { locale, t } = useNames();

    return (value) => {
        const date = new Date(value);
        const seconds = Math.round((Date.now() - date.getTime()) / 1000);
        const lang = locale.value === 'ar' ? 'ar-SA-u-ca-gregory-nu-latn' : 'en';

        if (seconds < 60) return t('الآن', 'Now');
        if (seconds >= 7 * 86400) return date.toLocaleDateString(lang, { day: 'numeric', month: 'long', year: 'numeric' });

        const [unit, size] = UNITS.find(([, length]) => seconds >= length);
        return new Intl.RelativeTimeFormat(lang, { numeric: 'auto' }).format(-Math.floor(seconds / size), unit);
    };
}
