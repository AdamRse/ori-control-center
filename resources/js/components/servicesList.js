// Services page: whitelisted systemd units, actions with confirmation (see pages/services.blade.php).
// Live updates arrive as 'services:live' (pages/services.js, keeps pusher-js out of the main bundle).
import { getJson, HttpError, postJson } from '../core/http';

// Systemd jobs are queued (--no-block): one follow-up read shortly after an action shows the outcome.
const FOLLOW_UP_MS = 2500;

export default (initial) => ({
    reachable: initial.reachable,
    units: initial.units,
    urls: initial.urls,
    pending: null, // { unit, action } awaiting confirmation
    busy: false,
    message: '',
    failed: false,

    init() {
        document.addEventListener('services:live', (event) => this.apply(event.detail));
        document.addEventListener('live:resync', () => this.refresh());
    },

    apply(data) {
        this.reachable = data.reachable;
        this.units = data.units;
    },

    async refresh() {
        try {
            this.apply(await getJson(this.urls.units));
        } catch {
            // Keep the current values; the next live update or action will refresh them.
        }
    },

    ask(unit, action) {
        this.pending = { unit, action }; // The dialog focuses its cancel button.
    },

    cancel() {
        this.pending = null;
    },

    async confirm() {
        const { unit, action } = this.pending;
        this.pending = null;
        this.busy = true;

        try {
            const url = this.urls.action.replace('__unit__', encodeURIComponent(unit)).replace('__action__', action);
            const data = await postJson(url);
            this.apply(data);
            this.notify(data.message, false);
            setTimeout(() => this.refresh(), FOLLOW_UP_MS);
        } catch (error) {
            this.notify(error instanceof HttpError ? error.message : 'Erreur réseau.', true);
        } finally {
            this.busy = false;
        }
    },

    notify(message, failed) {
        this.message = message;
        this.failed = failed;
    },
});
