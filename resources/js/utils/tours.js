import { reactive, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import axios from 'axios';

// The guided tour goes through the menu page by page and opens each page itself.
// The pages and their texts are in tourStops.js, loaded only when they are needed.
const KEY = 'cmptch_tour';
const read = (store) => {
    try {
        return JSON.parse(store().getItem(KEY)) || {};
    } catch {
        return {};
    }
};
const write = (store, value) => {
    try {
        store().setItem(KEY, JSON.stringify(value));
    } catch {
        // Storage unavailable
    }
};

/**
 * mode: '' (closed), 'all' (the guided tour), or 'page' (only the open page is explained)
 * at: the page the tour has reached; kept between visits so it can be continued
 * hrefs: addresses found on the way, such as the first subject
 */
export const tour = reactive({
    mode: '',
    at: 0,
    hrefs: {},
    opening: false,
    ended: false,
    asked: false,
    ...read(() => sessionStorage),
    at: read(() => localStorage).at || 0,
});
watch(tour, ({ mode, hrefs, at }) => {
    // A reload in the middle of the tour continues it
    write(() => sessionStorage, mode === 'all' ? { mode, hrefs } : {});
    write(() => localStorage, { at });
}, { deep: true, flush: 'sync' });

const WITHOUT = ['System/Reset', 'Finance/Checkout', 'Curriculum/Builder', 'Curriculum/Distribution', 'Edu/StagesGrades', 'Edu/Subjects', 'Edu/Tracks', 'Edu/ContentTypes'];
export const canExplain = (component) => !WITHOUT.includes(component);

const unseen = ({ props }) => !tour.ended && Boolean(props.tours?.length);
/** On a first visit an admin is offered the tour. A teacher came for a file, so it opens only when they ask for it. */
export const isOffered = (page) => unseen(page) && (page.component === 'Dashboard' || (page.component === 'TeacherHome' && tour.asked));
/** Until then a line on the teacher's home page mentions it */
export const isMentioned = (page) => unseen(page) && !tour.asked && tour.mode !== 'all';
export const askForTour = () => { tour.asked = true; };

export const explainPage = () => { tour.mode = 'page'; };

export const endTour = (finished) => {
    if (tour.mode !== 'page') {
        tour.ended = true;
        tour.asked = false;
        if (finished) tour.at = 0;
        // Not saved only means the tour is offered once more
        axios.post('/tours', { tour: 'guide' }).catch(() => {});
    }
    tour.mode = '';
};

export const restartTour = () => {
    tour.ended = false;
    tour.asked = true;
    router.delete('/tours');
};
