import { createApp, defineAsyncComponent, h, Transition } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { asked } from './utils/confirm';
import { startMailRunner } from './utils/mailRunner';
import { startVisits } from './utils/visits';
import { loadMotion, pageVisit } from './utils/pageMotion';

// Loaded the first time something has to be confirmed
const ConfirmWindow = defineAsyncComponent(() => import('./Components/UI/ConfirmWindow.vue'));

createInertiaApp({
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.vue');
        return pages[`./Pages/${name}.vue`]();
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => [h(App, props), h(Transition, { name: 'leave' }, () => (asked.value ? h(ConfirmWindow) : null))] })
            .use(plugin)
            .mount(el);
        startMailRunner(props.initialPage);
        loadMotion();
        startVisits(props.initialPage);
    },
    defaults: { visitOptions: pageVisit },
    progress: {
        color: '#D98A3A',
        showSpinner: false,
    },
});
