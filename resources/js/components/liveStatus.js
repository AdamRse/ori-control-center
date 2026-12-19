// Header indicator of the real-time connection (core/live.js); hidden on pages without live updates.
const LABELS = { connecting: 'Connexion…', live: 'En direct', offline: 'Hors ligne', paused: 'En pause' };

export default () => ({
    status: null,

    init() {
        this.onStatus = (event) => (this.status = event.detail);
        document.addEventListener('live:status', this.onStatus);
    },

    destroy() {
        document.removeEventListener('live:status', this.onStatus);
    },

    get label() {
        return LABELS[this.status] ?? '';
    },
});
