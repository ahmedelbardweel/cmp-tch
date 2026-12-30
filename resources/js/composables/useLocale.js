import { computed, watchEffect } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { messages } from '../i18n/messages';

/** The site is in Arabic. The server decides the language, and nobody switches it from a page. */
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

    return {
        locale,
        isRtl,
        t,
    };
}
