// JSON requests to the app (same-origin session). An expired session reloads the page (→ login).
export class HttpError extends Error {
    constructor(status) {
        super(`HTTP ${status}`);
        this.status = status;
    }
}

export async function getJson(url, { signal } = {}) {
    const response = await fetch(url, {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
        signal,
    });

    if (response.status === 401 || response.status === 419) {
        window.location.reload();
    }

    if (!response.ok) {
        throw new HttpError(response.status);
    }

    return response.json();
}
