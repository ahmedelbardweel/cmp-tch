// The icons draw themselves. Those in a tile that are on screen take turns, a few at a time with a rest between, so
// the page has nothing to do most of the time; one in a link or a button does it once, when it is pointed at or touched. Whatever comes later into the
// page is found too. The movement itself is in app.css, under [data-draw].
const TILES = ':is(.rounded-mini, .rounded-ctl, .rounded-\\[12px\\]).justify-center > svg.lucide:not(.animate-spin)';
// The bell, while something in it is unread
const BELL = 'button:has(.badge-pop) > svg.lucide';
// Large ones that stand alone, and the page that is open in the side menu
const OTHERS = 'svg.lucide:is(.w-7, .w-8, .w-9, .w-10):not(.animate-spin), aside [aria-current="page"] > svg.lucide';
const ALWAYS = `${TILES}, ${BELL}, ${OTHERS}`;
const TOGETHER = 3;
const EVERY = 2200;
const LASTS = 1100;
// Lines this thin look the same at 30 pictures a second, and the browser works a few times less than at 144
const FRAME = 33;

const known = new WeakSet();
// On screen now, the one that has waited longest first
const waiting = new Set();

// Every line counts as 1 long, so all of them are drawn in the same time
const ready = (icon) => {
    for (const line of icon.children) if (!line.hasAttribute('pathLength')) line.setAttribute('pathLength', '1');
};

const onScreen = new IntersectionObserver((entries) => {
    for (const { target, isIntersecting } of entries) {
        if (isIntersecting) waiting.add(target);
        else waiting.delete(target);
    }
});

const find = () => {
    // The bell was read, or another page is open now
    for (const icon of waiting) {
        if (icon.isConnected && icon.matches(ALWAYS)) continue;
        onScreen.unobserve(icon);
        waiting.delete(icon);
        known.delete(icon);
    }
    for (const icon of document.querySelectorAll(ALWAYS)) {
        if (known.has(icon)) continue;
        known.add(icon);
        ready(icon);
        onScreen.observe(icon);
    }
};

// Each line leaves, then is drawn again
const smooth = (x) => x * x * (3 - 2 * x);
const offset = (p) => (p < 0.3 ? -1.1 * smooth(p / 0.3) : 1.1 * (1 - smooth((p - 0.3) / 0.7)));
const redraw = (icons) => {
    const start = performance.now();
    icons.forEach((icon) => icon.setAttribute('data-draw', 'on'));
    const clock = setInterval(() => {
        const p = (performance.now() - start) / LASTS;
        if (p < 1) return icons.forEach((icon) => icon.style.setProperty('stroke-dashoffset', offset(p)));
        clearInterval(clock);
        icons.forEach((icon) => {
            icon.removeAttribute('data-draw');
            icon.style.removeProperty('stroke-dashoffset');
        });
    }, FRAME);
};

// Nothing is drawn while the page itself is moving
let scrolled = 0;
const nextTurn = () => {
    if (document.hidden || performance.now() - scrolled < 300 || document.documentElement.hasAttribute('data-theme-spread')) return;
    const icons = [...waiting].slice(0, TOGETHER);
    for (const icon of icons) {
        waiting.delete(icon);
        waiting.add(icon);
    }
    if (icons.length) redraw(icons);
};

const once = (event) => {
    const control = event.target.closest?.('a, button');
    if (!control || control.contains(event.relatedTarget)) return;
    for (const icon of control.querySelectorAll('svg.lucide:not([data-draw], .animate-spin)')) {
        ready(icon);
        icon.setAttribute('data-draw', 'once');
        setTimeout(() => { if (icon.getAttribute('data-draw') === 'once') icon.removeAttribute('data-draw'); }, 500);
    }
};

export const startIcons = () => {
    let asked = false;
    const soon = () => {
        if (asked) return;
        asked = true;
        setTimeout(() => { asked = false; find(); }, 250);
    };
    new MutationObserver(soon).observe(document.body, { childList: true, subtree: true });
    document.addEventListener('pointerover', once, { passive: true });
    document.addEventListener('scroll', () => { scrolled = performance.now(); }, { passive: true });
    find();
    setInterval(nextTurn, EVERY);
};
