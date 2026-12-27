import { useLocale } from './useLocale';

const statuses = {
    approved: { ar: 'معتمد', en: 'Approved', variant: 'success' },
    pending: { ar: 'بانتظار الاعتماد', en: 'Pending', variant: 'accent' },
    rejected: { ar: 'مرفوض', en: 'Rejected', variant: 'danger' },
    blocked: { ar: 'محظور', en: 'Blocked', variant: 'danger' },
};

/** Shared wording for devices, so every page describes them the same way. */
export function useDeviceLabels() {
    const { locale } = useLocale();
    const isMobilePlatform = (platform) => ['Android', 'iOS'].includes(platform);
    const statusLabel = (status) => statuses[status]?.[locale.value] || status;
    const statusVariant = (status) => statuses[status]?.variant || 'neutral';

    const lastSeen = (value) => {
        if (!value) return '—';
        const minutes = Math.round((Date.now() - new Date(value).getTime()) / 60000);
        // "Last used" is saved every five minutes, so anything fresher means the device is in use.
        if (minutes <= 6) return locale.value === 'ar' ? 'نشط الآن' : 'Active now';

        const format = new Intl.RelativeTimeFormat(locale.value === 'ar' ? 'ar' : 'en', { numeric: 'auto' });
        if (minutes < 60) return format.format(-minutes, 'minute');
        if (minutes < 60 * 24) return format.format(-Math.round(minutes / 60), 'hour');
        if (minutes < 60 * 24 * 30) return format.format(-Math.round(minutes / 1440), 'day');

        return new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-SA' : 'en-US', { dateStyle: 'medium' }).format(new Date(value));
    };

    return { isMobilePlatform, statusLabel, statusVariant, lastSeen };
}
