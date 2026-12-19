// History chart of the dashboard: domain tabs × period, uPlot loaded lazily when the card becomes visible.
// Live: 'metrics:live' payloads (pages/dashboard.js) add a point in the 1h period; 'live:resync' reloads after a gap.
// Config (data-*): charts = { key: { label, series: [{ metric, label, unit, color }] } }, periods = { value: label }, url = /metrics.
import { formatTimestamp, formatValue } from '../core/format';
import { getJson } from '../core/http';

const KEYS = { chart: 'occ-history-chart', period: 'occ-history-period' };
const LIVE_PERIOD = '1h';
const LIVE_SECONDS = 3600;
const AXIS_DATE_STYLE = { '1h': 'time', '6h': 'time', '24h': 'time', '7d': 'day', '30d': 'date', '1y': 'month' };

function stored(key, allowed, fallback) {
    try {
        const value = localStorage.getItem(key);
        return allowed.includes(value) ? value : fallback;
    } catch {
        return fallback;
    }
}

function store(key, value) {
    try {
        localStorage.setItem(key, value);
    } catch {
        // Storage unavailable: choice kept for this page only.
    }
}

// Aligns the series of several range responses on the union of their timestamps.
function merge(ranges) {
    const maps = ranges.map((range) => new Map(range.series[0]?.points ?? []));
    const xs = [...new Set(maps.flatMap((map) => [...map.keys()]))].sort((a, b) => a - b);

    return [xs, ...maps.map((map) => xs.map((x) => map.get(x) ?? null))];
}

function lastValue(values) {
    for (let i = values.length - 1; i >= 0; i--) {
        if (values[i] !== null) return values[i];
    }
    return null;
}

function scaleRange(unit) {
    if (unit === '%') return () => [0, 100];
    if (unit === '°C') return (u, min, max) => (min === null ? [0, 100] : [Math.floor(min - 5), Math.ceil(max + 5)]);
    return (u, min, max) => [0, max > 0 ? max * 1.1 : 1];
}

export default () => {
    // Kept outside Alpine's reactive state (no proxy on uPlot / big arrays).
    let uPlot = null;
    let plot = null;
    let data = null;
    let bounds = null;
    let request = null;
    let loaded = null; // "chart:period" of the data currently shown.
    let listeners = {};

    return {
        charts: {},
        chart: 'cpu',
        period: '24h',
        status: 'loading',
        legend: [],

        init() {
            const { charts, periods, url } = this.$el.dataset;
            this.charts = JSON.parse(charts);
            this.url = url;
            this.chart = stored(KEYS.chart, Object.keys(this.charts), Object.keys(this.charts)[0]);
            this.period = stored(KEYS.period, Object.keys(JSON.parse(periods)), '24h');

            const visible = new IntersectionObserver((entries) => {
                if (entries.some((entry) => entry.isIntersecting)) {
                    visible.disconnect();
                    this.load();
                }
            });
            visible.observe(this.$el);

            new ResizeObserver(() => plot?.setSize(this.size())).observe(this.$refs.plot);
            new MutationObserver(() => this.render()).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

            listeners = { 'metrics:live': (event) => this.append(event.detail), 'live:resync': () => data && this.load() };
            Object.entries(listeners).forEach(([name, listener]) => document.addEventListener(name, listener));
        },

        destroy() {
            request?.abort();
            plot?.destroy();
            Object.entries(listeners).forEach(([name, listener]) => document.removeEventListener(name, listener));
        },

        setChart(key) {
            this.chart = key;
            store(KEYS.chart, key);
            this.load();
        },

        setPeriod(period) {
            this.period = period;
            store(KEYS.period, period);
            this.load();
        },

        async load() {
            request?.abort();
            const current = (request = new AbortController());
            this.status = 'loading';

            try {
                const [[{ default: lib }], ranges] = await Promise.all([
                    Promise.all([import('uplot'), import('uplot/dist/uPlot.min.css')]),
                    Promise.all(this.series().map((s) => getJson(`${this.url}/${s.metric}?period=${this.period}`, { signal: current.signal }))),
                ]);

                uPlot = lib;
                data = merge(ranges);
                loaded = `${this.chart}:${this.period}`;
                bounds = [Math.min(...ranges.map((r) => r.start)), Math.max(...ranges.map((r) => r.end))];
                this.render();
            } catch (error) {
                if (error.name !== 'AbortError') this.status = 'error';
            }
        },

        // Live point (raw values of Dashboard::live()) appended to the 1h chart; older points slide out.
        append({ ts, available, values }) {
            if (!available || !data || loaded !== `${this.chart}:${LIVE_PERIOD}` || this.period !== LIVE_PERIOD) return;
            if (data[0].length && data[0].at(-1) >= ts) return;

            data[0].push(ts);
            this.series().forEach((s, i) => data[i + 1].push(values[s.metric] ?? null));
            while (data[0][0] < ts - LIVE_SECONDS) data.forEach((column) => column.shift());
            bounds = [ts - LIVE_SECONDS, ts];

            plot ? plot.setData(data) : this.render();
            if (plot && plot.cursor.idx == null) this.updateLegend();
        },

        series() {
            return this.charts[this.chart].series;
        },

        size() {
            return { width: this.$refs.plot.clientWidth, height: this.$refs.plot.clientHeight };
        },

        updateLegend(index = null) {
            this.legend = this.series().map((s, i) => ({
                ...s,
                last: formatValue(index === null ? lastValue(data[i + 1]) : data[i + 1][index], s.unit),
            }));
        },

        render() {
            if (!uPlot || !data) return;

            plot?.destroy();
            plot = null;
            this.updateLegend();

            if (!data.slice(1).some((values) => values.some((v) => v !== null))) {
                this.status = 'empty';
                return;
            }

            const dark = document.documentElement.classList.contains('dark');
            const text = dark ? 'rgba(226, 232, 240, 0.7)' : 'rgba(15, 23, 42, 0.7)';
            const grid = dark ? 'rgba(255, 255, 255, 0.08)' : 'rgba(15, 23, 42, 0.08)';
            const series = this.series();
            const units = [...new Set(series.map((s) => s.unit))];
            const dateStyle = AXIS_DATE_STYLE[this.period] ?? 'time';

            plot = new uPlot(
                {
                    ...this.size(),
                    legend: { show: false },
                    cursor: { points: { size: 6 } },
                    scales: {
                        x: { time: true, range: () => bounds },
                        ...Object.fromEntries(units.map((unit) => [unit, { range: scaleRange(unit) }])),
                    },
                    series: [
                        {},
                        ...series.map((s, i) => ({
                            label: s.label,
                            scale: s.unit,
                            stroke: s.color,
                            width: 2,
                            fill: i === 0 ? `${s.color}26` : undefined,
                            points: { show: false },
                        })),
                    ],
                    axes: [
                        {
                            stroke: text,
                            grid: { stroke: grid, width: 1 },
                            ticks: { show: false },
                            values: (u, splits) => splits.map((ts) => formatTimestamp(ts, dateStyle)),
                        },
                        ...units.map((unit, i) => ({
                            scale: unit,
                            side: i === 0 ? 3 : 1,
                            size: 64,
                            stroke: text,
                            grid: { show: i === 0, stroke: grid, width: 1 },
                            ticks: { show: false },
                            values: (u, splits) => splits.map((v) => formatValue(v, unit)),
                        })),
                    ],
                    hooks: {
                        setCursor: [(u) => this.updateLegend(u.cursor.idx ?? null)],
                    },
                },
                data,
                this.$refs.plot,
            );

            this.status = 'ready';
        },
    };
};
