import { router } from '@inertiajs/vue3';

/**
 * Tells the site that someone is here (app/Services/VisitRecorder.php): when a page opens in front of them, and while
 * they use it, at most once every five minutes. The tabs of a browser share one note, so together they speak once.
 */
const EVERY = 5 * 60_000;
const GAP = 30 * 60_000;
const NOTE = 'here';

let who = 0;
let kept = {};
const read = () => {
    try { return JSON.parse(localStorage.getItem(NOTE)) || {}; } catch { return kept; }
};
const write = (note) => {
    kept = note;
    try { localStorage.setItem(NOTE, JSON.stringify(note)); } catch { /* No storage: this tab remembers */ }
};

const here = () => {
    if (document.visibilityState !== 'visible') return;

    const note = read();
    const now = Date.now();
    const idle = now - (note.at || 0);
    const due = now - (note.sent || 0) >= EVERY || idle >= GAP || note.who !== who;
    // Scrolling says this many times a second
    if (!due && idle < 10_000) return;

    write({ at: now, sent: due ? now : note.sent, who });
    if (!due) return;
    fetch('/present', {
        method: 'POST',
        keepalive: true,
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify(note.at ? { idle: Math.max(0, Math.round(idle / 1000)) } : {}),
    }).then((response) => { if (!response.ok) throw response; })
        // Not heard: the next sign of the person says it again, as if this one never was
        .catch(() => write(note));
};

const arrived = (page) => {
    who = page?.props?.auth?.user?.id || 0;
    here();
};

export function startVisits(initialPage) {
    // Programs that drive a browser are not people
    if (navigator.webdriver) return;

    arrived(initialPage);
    router.on('success', (event) => arrived(event.detail.page));
    document.addEventListener('visibilitychange', here);
    ['pointerdown', 'keydown', 'scroll'].forEach((name) => addEventListener(name, here, { passive: true, capture: true }));
    // A lesson that plays takes the clicks for itself
    setInterval(() => { if (document.activeElement?.tagName === 'IFRAME') here(); }, 60_000);
}
