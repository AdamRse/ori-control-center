// Docker page: host containers, actions with confirmation (see pages/docker.blade.php).
// The first render has no CPU/RAM (fast): they are loaded right away, then arrive live as 'docker:live'
// (pages/docker.js, keeps pusher-js out of the main bundle).
import { getJson, HttpError, postJson } from '../core/http';

const LABELS = { start: 'Démarrage', stop: 'Arrêt', restart: 'Redémarrage' };

export default (initial) => ({
    reachable: initial.reachable,
    containers: initial.containers,
    urls: initial.urls,
    loaded: false, // CPU/RAM received at least once
    pending: null, // { id, name, action } awaiting confirmation
    busy: false,
    message: '',
    failed: false,

    init() {
        document.addEventListener('docker:live', (event) => this.apply(event.detail));
        document.addEventListener('live:resync', () => this.refresh());
        this.refresh();
    },

    get summary() {
        const running = this.containers.filter((c) => c.running).length;
        return `${running} en marche sur ${this.containers.length}`;
    },

    // CPU/RAM cell: '…' until the first stats, '—' when not running.
    usage(container, key) {
        return container[key] ?? (this.loaded || !container.running ? '—' : '…');
    },

    apply(data) {
        this.reachable = data.reachable;
        this.containers = data.containers;
        this.loaded = true;
    },

    async refresh() {
        try {
            this.apply(await getJson(this.urls.containers));
        } catch {
            // Keep the current values; the next live update or action will refresh them.
        }
    },

    ask(container, action) {
        this.pending = { id: container.id, name: container.name, action }; // The dialog focuses its cancel button.
    },

    cancel() {
        this.pending = null;
    },

    // Docker actions are synchronous (stop can take up to 10 s): the response carries the final state.
    async confirm() {
        const { id, name, action } = this.pending;
        this.pending = null;
        this.busy = true;
        this.notify(`${LABELS[action]} de ${name}…`, false);

        try {
            const url = this.urls.action.replace('__id__', id).replace('__action__', action);
            const data = await postJson(url);
            this.apply(data);
            this.notify(data.message, false);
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
