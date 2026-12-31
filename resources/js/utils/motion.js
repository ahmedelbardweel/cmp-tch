import { router } from '@inertiajs/vue3';
import { animate } from 'motion/mini';
import { inView, spring } from 'motion';
import autoAnimate from '@formkit/auto-animate';
import { startIcons } from './icons';

// The movement every page shares. It works on what is in the page, so a new page gets it without asking:
// what is under the fold comes in when it is reached, and lists slide to their new places.
// Loaded after the site is on screen. A person who asks for less motion never gets it.
const DEEPEST = 7;
const LISTS = 'ul, ol, tbody, .grid';
// Longer lists change at once: moving hundreds of rows would be slow
const LONGEST = 40;

let root = null;
let lists = [];
let stopWatching = null;
let together = 0;
// Watching the lists can wait until the page has come in
let listsLater = 0;
const whenQuiet = window.requestIdleCallback ? (run) => requestIdleCallback(run, { timeout: 1500 }) : (run) => setTimeout(run, 100);
const watchListsLater = () => {
    clearTimeout(listsLater);
    listsLater = setTimeout(() => whenQuiet(watchLists), 500);
};

const fixed = (el) => ['fixed', 'sticky'].includes(getComputedStyle(el).position);

// Only what cannot be seen yet is held back, so nothing on screen ever disappears
const below = (el, depth = 0, found = []) => {
    const fold = window.innerHeight;
    for (const child of el.children) {
        const box = child.getBoundingClientRect();
        if (!box.height || box.bottom <= fold || child.style.opacity || child.style.transform || fixed(child)) continue;
        const splits = depth < DEEPEST && child.children.length && !child.matches('svg, video, iframe, select, [data-still]');
        if (box.top >= fold && (box.height < fold * 0.6 || !splits)) found.push(child);
        else if (splits) below(child, depth + 1, found);
    }
    return found;
};

const arrive = (el) => {
    if (!el.hasAttribute('data-wait')) return;
    // What arrives in the same moment follows one after the other
    const place = together++;
    if (!place) setTimeout(() => { together = 0; }, 60);
    el.removeAttribute('data-wait');
    // The page tour measures these, so they fade in without moving
    const still = el.closest('[data-tour]') || el.querySelector('[data-tour]');
    const frames = still ? { opacity: [0, 1] } : { opacity: [0, 1], transform: ['translateY(14px)', 'translateY(0px)'] };
    const run = animate(el, frames, { type: spring, bounce: 0, duration: 0.35, delay: Math.min(place, 6) * 0.03 });
    run.finished.catch(() => {}).then(() => {
        run.cancel();
        el.style.removeProperty('opacity');
        el.style.removeProperty('transform');
    });
};

const watchLists = () => {
    if (!root?.isConnected) return;
    for (const list of root.querySelectorAll(LISTS)) {
        if (lists.length >= 30) return;
        if (list.children.length > LONGEST || list.closest('[data-still]') || lists.some(([el]) => el === list)) continue;
        lists.push([list, autoAnimate(list, { duration: 180, easing: 'cubic-bezier(0.2, 0.7, 0.2, 1)' })]);
    }
};

const enter = () => {
    const now = document.querySelector('#app main');
    if (now === root) {
        if (root) watchListsLater();
        return;
    }
    stopWatching?.();
    lists.forEach(([, control]) => control.destroy?.());
    lists = [];
    root = now;
    if (!root) return;
    const waiting = below(root);
    waiting.forEach((el) => el.setAttribute('data-wait', ''));
    stopWatching = waiting.length ? inView(waiting, arrive) : null;
    watchListsLater();
};

const soon = () => requestAnimationFrame(() => requestAnimationFrame(enter));

export const startMotion = () => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    router.on('navigate', soon);
    soon();
    startIcons();
};
