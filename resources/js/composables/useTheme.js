import { ref } from 'vue';

const isDark = ref(
    typeof document !== 'undefined' && document.documentElement.classList.contains('dark')
);

const applyTheme = (dark) => {
    isDark.value = dark;
    if (typeof document !== 'undefined') {
        document.documentElement.classList.toggle('dark', dark);
    }
    try {
        localStorage.setItem('theme', dark ? 'dark' : 'light');
    } catch {
        // Storage unavailable
    }
};

export function useTheme() {
    const toggleTheme = () => applyTheme(!isDark.value);
    const setTheme = (mode) => applyTheme(mode === 'dark');

    return {
        isDark,
        toggleTheme,
        setTheme,
    };
}
