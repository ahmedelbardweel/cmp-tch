import { reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import axios from 'axios';

// Ended during this visit: the page props still list them until the next page
const ended = reactive(new Set());

/** The tour of the open page, when this person has not finished it. Steps are in tourSteps.js */
export const tourOf = ({ component, props }) => {
    const name = {
        Dashboard: 'home',
        TeacherHome: 'home',
        'Library/Index': props.curriculum && 'subject',
        'Content/Index': props.curriculum && 'subject',
        'Content/Form': !props.item && 'file',
    }[component];
    return name && props.tours?.includes(name) && !ended.has(name) ? name : '';
};

/** Skipping one tour ends them all */
export const endTour = (name, skipped) => {
    (skipped ? ['home', 'subject', 'file'] : [name]).forEach((key) => ended.add(key));
    // Not saved only means the tour is offered once more
    axios.post('/tours', { tour: skipped ? 'all' : name }).catch(() => {});
};

export const restartTours = () => {
    ended.clear();
    router.delete('/tours');
};
