import { computed, ref } from 'vue';
import { groupOf, groupTypes } from '../utils/fileTypeGroups';
import { useLocale } from './useLocale';

const KEY = 'service-group';
const read = () => { try { return localStorage.getItem(KEY) || ''; } catch { return ''; } };
// Shared by the pages, so the section stays open when going from one subject to another
const chosen = ref(read());

/** The section of services a person looks at, such as exams alone. Remembered on the device. */
export const useServiceGroup = (types) => {
    const { locale } = useLocale();
    const groups = computed(() => groupTypes(types.value, locale.value));
    // A subject without the remembered section shows everything
    const group = computed(() => (groups.value.length > 1 && groups.value.some((g) => g.key === chosen.value) ? chosen.value : ''));
    const choose = (key) => {
        chosen.value = key;
        try { localStorage.setItem(KEY, key); } catch { /* the choice lasts until the page is closed */ }
    };
    const within = (list) => (group.value ? list.filter((type) => groupOf(type) === group.value) : list);
    return { groups, group, choose, within };
};
