// The icons draw themselves. One in a tile draws itself again and again for as long as it is on screen, each in its
// own turn; one in a link or a button does it once, when it is pointed at or touched. Whatever comes later into the
// page is found too. The movement itself is in app.css, under [data-draw].
const TILES = ':is(.rounded-mini, .rounded-ctl, .rounded-\\[12px\\]).justify-center > svg.lucide:not(.animate-spin)';
// The bell, while something in it is unread
const BELL = 'button:has(.badge-pop) > svg.lucide';
// Large ones that stand alone, and the page that is open in the side menu
const OTHERS = 'svg.lucide:is(.w-7, .w-8, .w-9, .w-10):not(.animate-spin), aside [aria-current="page"] > svg.lucide';
const ALWAYS = `${TILES}, ${BELL}, ${OTHERS}`;
const TURNS = 7;

const known = new WeakSet();
let turn = 0;

// Every line counts as 1 long, so all of them are drawn in the same time
const ready = (icon) => {
    for (const line of icon.children) if (!line.hasAttribute('pathLength')) line.setAttribute('pathLength', '1');
};

const onScreen = new IntersectionObserver((entries) => {
    for (const { target, isIntersecting } of entries) {
        if (isIntersecting) target.setAttribute('data-draw', 'on');
        else target.removeAttribute('data-draw');
    }
});

const find = () => {
    // The bell was read, or another page is open now
    for (const icon of document.querySelectorAll('[data-draw="on"]')) {
        if (icon.matches(ALWAYS)) continue;
        onScreen.unobserve(icon);
        icon.removeAttribute('data-draw');
        known.delete(icon);
    }
    for (const icon of document.querySelectorAll(ALWAYS)) {
        if (known.has(icon)) continue;
        known.add(icon);
        ready(icon);
        icon.style.setProperty('--turn', `${(turn++ % TURNS) * 0.55}s`);
        onScreen.observe(icon);
    }
};

const once = (event) => {
    const control = event.target.closest?.('a, button');
    if (!control || control.contains(event.relatedTarget)) return;
    for (const icon of control.querySelectorAll('svg.lucide:not([data-draw], .animate-spin)')) {
        ready(icon);
        icon.setAttribute('data-draw', 'once');
        setTimeout(() => { if (icon.getAttribute('data-draw') === 'once') icon.removeAttribute('data-draw'); }, 750);
    }
};

export const startIcons = () => {
    let asked = false;
    const soon = () => {
        if (asked) return;
        asked = true;
        requestAnimationFrame(() => { asked = false; find(); });
    };
    new MutationObserver(soon).observe(document.body, { childList: true, subtree: true });
    document.addEventListener('pointerover', once, { passive: true });
    find();
};
