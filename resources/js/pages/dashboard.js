// Dashboard: tile sparklines (last hour, GET /metrics/sparklines) + live updates (Reverb, see core/live.js).
// Each live payload (Dashboard::live()) is also re-dispatched as 'metrics:live' for the history chart.
import { getJson } from '../core/http';
import { listen } from '../core/live';

const SPARKLINE_SECONDS = 3600;

export default function dashboard(root) {
    let sparklines = {};

    const drawAll = () => {
        for (const [metric, points] of Object.entries(sparklines)) {
            const svg = root.querySelector(`[data-metric="${metric}"] [data-sparkline]`);
            if (svg) drawSparkline(svg, points);
        }
    };

    const loadSparklines = async () => {
        try {
            sparklines = await getJson(root.dataset.sparklinesUrl);
            drawAll();
        } catch {
            // Tiles keep their values, without curve (or with the live points received so far).
        }
    };

    listen('metrics', 'metrics.updated', (payload) => {
        update(root, payload);
        appendSparklines(sparklines, payload);
        drawAll();
        document.dispatchEvent(new CustomEvent('metrics:live', { detail: payload }));
    });
    document.addEventListener('live:resync', loadSparklines);

    loadSparklines();
}

// Server-formatted values of a live payload → tiles, system line, storage bars, Pi card, "unavailable" banner.
function update(root, { available, tiles, system, disks, pi }) {
    root.querySelector('[data-unavailable]').hidden = available;

    for (const tile of tiles) {
        const el = root.querySelector(`[data-metric="${tile.metric}"]`);
        if (!el) continue;

        el.dataset.level = tile.level;
        el.querySelector('[data-value]').textContent = tile.value;
        el.querySelector('[data-unit]').textContent = tile.unit;
        el.querySelector('[data-sub]').textContent = tile.sub;
    }

    for (const [key, value] of Object.entries(system)) {
        const el = root.querySelector(`[data-system="${key}"]`);
        if (el) el.textContent = value;
    }

    // Known mountpoints only (a new mount shows up on the next page load).
    for (const disk of disks) {
        const el = root.querySelector(`[data-mount="${CSS.escape(disk.mount)}"]`);
        if (!el) continue;

        el.dataset.level = disk.level;
        el.querySelector('[data-value]').textContent = disk.value;
        el.querySelector('[data-bar]').style.width = `${disk.percent}%`;
    }

    if (pi) updatePi(root, pi);
}

// Raspberry Pi card: SoC temperature, power badge level/label, current / since-boot flags, note.
function updatePi(root, { temp, power, note }) {
    const texts = { temp, label: power.label, now: power.now, past: power.past, note };
    for (const [key, value] of Object.entries(texts)) {
        const el = root.querySelector(`[data-pi="${key}"]`);
        if (el) el.textContent = value;
    }

    for (const row of root.querySelectorAll('[data-pi-row]')) row.hidden = texts[row.dataset.piRow] === '';
    root.querySelector('[data-pi-power]').dataset.level = power.level;
}

// Adds the live point of each tile and drops points older than one hour.
function appendSparklines(sparklines, { ts, available, tiles }) {
    if (!available) return;

    for (const { metric, raw } of tiles) {
        const points = (sparklines[metric] ??= []);
        if (points.length && points.at(-1)[0] >= ts) continue;

        points.push([ts, raw]);
        while (points[0][0] < ts - SPARKLINE_SECONDS) points.shift();
    }
}

// Fills the polyline/polygon of a 100×30 sparkline SVG with [timestamp, value] points (null = gap, skipped).
export function drawSparkline(svg, points) {
    const values = points.filter(([, value]) => value !== null);
    if (values.length < 2) return;

    const ys = values.map(([, value]) => value);
    const [min, max] = [Math.min(...ys), Math.max(...ys)];
    const spread = max - min || 1;
    const [t0, t1] = [values[0][0], values.at(-1)[0]];

    const coords = values.map(([t, value]) => {
        const x = ((t - t0) / (t1 - t0)) * 100;
        const y = 28 - ((value - min) / spread) * 24;
        return `${x.toFixed(1)},${y.toFixed(1)}`;
    });

    svg.querySelector('polyline').setAttribute('points', coords.join(' '));
    svg.querySelector('polygon').setAttribute('points', `0,30 ${coords.join(' ')} 100,30`);
}
