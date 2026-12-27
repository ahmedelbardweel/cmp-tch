import { router } from '@inertiajs/vue3';

/**
 * The host has no queue worker, so waiting mail is sent by a request of its own once the page is shown
 * (app/Services/MailOutbox.php). The visitor never waits for it, and it carries no data.
 */
let running = false;

const run = async () => {
    if (running) return;
    running = true;

    try {
        let more = true;
        while (more) {
            const response = await fetch('/api/mail/run', { method: 'POST', keepalive: true, credentials: 'omit' });
            more = response.ok && (await response.json()).more;
        }
    } catch {
        // Offline or closed: the next page, or the next visitor, continues
    } finally {
        running = false;
    }
};

const check = (page) => {
    if (page?.props?.mailWaiting) run();
};

export function startMailRunner(initialPage) {
    check(initialPage);
    router.on('success', (event) => check(event.detail.page));
}
