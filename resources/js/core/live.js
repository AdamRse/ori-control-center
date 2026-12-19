// Real-time updates: one shared Reverb connection per page, opened by the first listen().
// Document events: 'live:status' (detail: connecting | live | offline | paused) for the header indicator,
// 'live:resync' after a gap (reconnection, tab back from pause) so pages reload what they missed.
// WebSocket down → silent fallback: values stay as they are, pusher-js retries on its own.
import { createEcho, liveConfig } from './echo';

const STATUS = { initialized: 'connecting', connecting: 'connecting', connected: 'live' };

let echo = null;
let paused = false;

function emit(name, detail) {
    document.dispatchEvent(new CustomEvent(name, { detail }));
}

// Hidden tab: close the WebSocket after the configured delay (the server stops querying when nobody listens).
function pauseWhenHidden(pusher, seconds) {
    if (!seconds) return;

    let timer = null;
    document.addEventListener('visibilitychange', () => {
        clearTimeout(timer);

        if (document.hidden) {
            timer = setTimeout(() => {
                paused = true;
                pusher.disconnect();
            }, seconds * 1000);
        } else if (paused) {
            paused = false;
            pusher.connect(); // Channels are re-subscribed by pusher-js once connected.
        }
    });
}

function start(config) {
    echo = createEcho(config);
    const pusher = echo.connector.pusher;
    let connectedOnce = false;

    pusher.connection.bind('state_change', ({ current }) => {
        if (current === 'connected') {
            if (connectedOnce) emit('live:resync');
            connectedOnce = true;
        }

        emit('live:status', STATUS[current] ?? (paused ? 'paused' : 'offline'));
    });

    emit('live:status', 'connecting');
    pauseWhenHidden(pusher, config.hiddenTimeout);
}

// Calls callback(payload) for each `event` (broadcastAs name) on the private `channel`.
export function listen(channel, event, callback) {
    const config = liveConfig();
    if (!config?.key) return; // Real time not configured: the page keeps its server-rendered values.

    if (!echo) start(config);
    echo.private(channel).listen(`.${event}`, callback);
}
