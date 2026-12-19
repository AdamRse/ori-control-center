// JSON requests to the app (same-origin session). An expired session/CSRF token reloads the page (→ login).
export class HttpError extends Error {
    constructor(status, body = null) {
        super(body?.message ?? `HTTP ${status}`);
        this.status = status;
        this.body = body;
    }
}

const HEADERS = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };

async function send(url, options) {
    const response = await fetch(url, { credentials: 'same-origin', ...options });

    if (response.status === 401 || response.status === 419) {
        window.location.reload();
    }

    const body = await response.json().catch(() => null);
    if (!response.ok) {
        throw new HttpError(response.status, body);
    }

    return body;
}

export function getJson(url, { signal } = {}) {
    return send(url, { headers: HEADERS, signal });
}

// POST with the session CSRF token (<meta name="csrf-token">). Errors: HttpError with the JSON body (message, errors).
export function postJson(url, data = {}) {
    return send(url, {
        method: 'POST',
        headers: {
            ...HEADERS,
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
        },
        body: JSON.stringify(data),
    });
}
