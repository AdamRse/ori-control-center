// Dashboard: draws the tile sparklines (last hour) from GET /metrics/sparklines.
import { getJson } from '../core/http';

export default async function dashboard(root) {
    let sparklines;

    try {
        sparklines = await getJson(root.dataset.sparklinesUrl);
    } catch {
        return; // Tiles keep their server-rendered values, without curve.
    }

    for (const [metric, points] of Object.entries(sparklines)) {
        const svg = root.querySelector(`[data-metric="${metric}"] [data-sparkline]`);
        if (svg) drawSparkline(svg, points);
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
