// French formatting of raw metric values and timestamps.
// Values mirror app/Services/Metrics/MetricFormat.php (keep both aligned).
const BYTE_UNITS = ['o', 'Ko', 'Mo', 'Go', 'To'];
const NBSP = ' ';
const numberFormats = new Map();

export function formatNumber(value, decimals = 0) {
    if (!numberFormats.has(decimals)) {
        numberFormats.set(decimals, new Intl.NumberFormat('fr-FR', { minimumFractionDigits: decimals, maximumFractionDigits: decimals }));
    }

    return numberFormats.get(decimals).format(value);
}

export function splitBytes(bytes) {
    let i = 0;
    while (Math.abs(bytes) >= 1024 && i < BYTE_UNITS.length - 1) {
        bytes /= 1024;
        i++;
    }

    const decimals = i === 0 ? 0 : Math.abs(bytes) < 10 ? 2 : Math.abs(bytes) < 100 ? 1 : 0;

    return [formatNumber(bytes, decimals), BYTE_UNITS[i]];
}

export function formatDuration(seconds) {
    const minutes = Math.floor(seconds / 60);
    const [d, h, m] = [Math.floor(minutes / 1440), Math.floor((minutes % 1440) / 60), minutes % 60];

    if (d > 0) return `${d}${NBSP}j ${h}${NBSP}h`;
    if (h > 0) return `${h}${NBSP}h ${m}${NBSP}min`;
    return `${m}${NBSP}min`;
}

// [value, unit] of a raw value in a catalog unit ('%', '°C', 'B', 'B/s', 's', '').
export function splitValue(value, unit) {
    if (value === null || value === undefined || !Number.isFinite(value)) {
        return ['—', unit === 'B' || unit === 'B/s' ? '' : unit];
    }

    switch (unit) {
        case '%':
            return [formatNumber(value, value < 10 ? 1 : 0), '%'];
        case '°C':
            return [formatNumber(value, 1), '°C'];
        case 'B':
            return splitBytes(value);
        case 'B/s': {
            const [number, bytes] = splitBytes(value);
            return [number, `${bytes}/s`];
        }
        case 's':
            return [formatDuration(value), ''];
        default:
            return [formatNumber(value, 2), unit];
    }
}

export function formatValue(value, unit) {
    return splitValue(value, unit).filter((part) => part !== '').join(NBSP);
}

const dateFormats = {
    time: new Intl.DateTimeFormat('fr-FR', { hour: '2-digit', minute: '2-digit' }),
    day: new Intl.DateTimeFormat('fr-FR', { weekday: 'short', day: 'numeric' }),
    date: new Intl.DateTimeFormat('fr-FR', { day: 'numeric', month: 'short' }),
    month: new Intl.DateTimeFormat('fr-FR', { month: 'short', year: '2-digit' }),
    full: new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium', timeStyle: 'short' }),
};

// Timestamp (seconds) in a style: time | day | date | month | full.
export function formatTimestamp(seconds, style = 'full') {
    return dateFormats[style].format(new Date(seconds * 1000));
}
