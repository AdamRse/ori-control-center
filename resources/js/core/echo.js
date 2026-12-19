// Reverb connection (laravel-echo + pusher-js), imported lazily by core/live.js so other pages don't load it.
// Config: <meta name="occ-live"> (key, port; null port = same origin as the page, proxied by the host NGINX on /app).
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

export function liveConfig() {
    try {
        return JSON.parse(document.querySelector('meta[name="occ-live"]')?.content ?? 'null');
    } catch {
        return null;
    }
}

export function createEcho({ key, port }) {
    const tls = window.location.protocol === 'https:';
    const wsPort = Number(port || window.location.port || (tls ? 443 : 80));

    // CSRF token for /broadcasting/auth: read by Echo from <meta name="csrf-token">.
    return new Echo({
        broadcaster: 'reverb',
        Pusher,
        key,
        wsHost: window.location.hostname,
        wsPort,
        wssPort: wsPort,
        forceTLS: tls,
        enabledTransports: ['ws', 'wss'],
    });
}
