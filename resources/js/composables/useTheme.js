import { nextTick, ref } from 'vue';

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

// The new look opens as a circle from the button that was pressed and covers the page.
// Without a button, in an older browser, or for a person who asks for less motion, it changes at once.
let running = null;
const spread = (from, dark) => {
    const root = document.documentElement;
    if (!from || !document.startViewTransition || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return applyTheme(dark);
    const box = from.getBoundingClientRect();
    const x = box.left + box.width / 2;
    const y = box.top + box.height / 2;
    const reach = Math.hypot(Math.max(x, window.innerWidth - x), Math.max(y, window.innerHeight - y));
    running?.skipTransition();
    root.setAttribute('data-theme-spread', '');
    const view = document.startViewTransition(() => {
        // Together with the new colours, so the page is worked out once
        root.setAttribute('data-theme-swap', '');
        applyTheme(dark);
        return nextTick();
    });
    running = view;
    view.ready.then(() => {
        root.animate(
            { clipPath: [`circle(0px at ${x}px ${y}px)`, `circle(${reach}px at ${x}px ${y}px)`] },
            { duration: 450, easing: 'cubic-bezier(0.45, 0, 0.2, 1)', pseudoElement: '::view-transition-new(root)' },
        );
    }).catch(() => {});
    view.finished.catch(() => {}).then(() => {
        if (running !== view) return;
        running = null;
        root.removeAttribute('data-theme-spread');
        root.removeAttribute('data-theme-swap');
    });
};

export function useTheme() {
    const toggleTheme = (event) => spread(event?.currentTarget, !isDark.value);
    const setTheme = (mode) => applyTheme(mode === 'dark');

    return {
        isDark,
        toggleTheme,
        setTheme,
    };
}
