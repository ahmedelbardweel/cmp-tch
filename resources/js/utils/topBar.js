let shown = false;

// The bar at the top comes down once, when the site is opened. From page to page it stays where it is.
export const barClass = () => {
    const first = !shown;
    shown = true;
    return first ? 'bar-in' : '';
};
