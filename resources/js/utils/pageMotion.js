// Between two pages: the old one gives way to the new, while the menu and the header stay in place.
// Filters, sorting and saving happen inside a page, so they change at once.
export const pageVisit = (href, options) => ({
    viewTransition: !options.preserveState && (options.method || 'get') === 'get',
});

// The rest of the movement comes after the page itself
export const loadMotion = () => {
    const load = () => import('./motion').then(({ startMotion }) => startMotion()).catch(() => {});
    if ('requestIdleCallback' in window) requestIdleCallback(load, { timeout: 1500 });
    else setTimeout(load, 300);
};
