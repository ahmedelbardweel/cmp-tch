import { computed, watchEffect } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { messages } from '../i18n/messages';

export function useLocale() {
    const page = usePage();

    const locale = computed(() => (page.props.locale === 'en' ? 'en' : 'ar'));
    const isRtl = computed(() => locale.value === 'ar');

    watchEffect(() => {
        if (typeof document !== 'undefined') {
            document.documentElement.lang = locale.value;
            document.documentElement.dir = isRtl.value ? 'rtl' : 'ltr';
        }
    });

    const t = (path) => {
        const parts = path.split('.');
        let current = messages[locale.value] || messages.ar;
        for (const part of parts) {
            if (current && Object.prototype.hasOwnProperty.call(current, part)) {
                current = current[part];
            } else {
                return path;
            }
        }
        return current;
    };

    const setLocale = (next) => {
        if (next === locale.value) return;
        if (typeof document !== 'undefined') {
            document.documentElement.lang = next;
            document.documentElement.dir = next === 'ar' ? 'rtl' : 'ltr';
        }
        router.post('/locale', { locale: next }, { preserveScroll: true, preserveState: true });
    };

    const toggleLocale = () => {
        setLocale(locale.value === 'ar' ? 'en' : 'ar');
    };

    return {
        locale,
        isRtl,
        t,
        setLocale,
        toggleLocale,
    };
}
