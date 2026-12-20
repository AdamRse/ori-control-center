<?php

/*
| Ori Control Center settings. Env variables are prefixed with OCC_.
| Each roadmap step adds the keys it needs (see .env.example).
*/

return [

    // Displayed in the header. Prod (network_mode: host) → the Pi's hostname.
    'hostname' => env('OCC_HOSTNAME') ?: gethostname(),

    // VictoriaMetrics (time series). Dev: sail service; prod (host network): 127.0.0.1.
    'metrics' => [
        'url' => env('OCC_VM_URL') ?: 'http://127.0.0.1:'.env('OCC_VM_PORT', 8428),
        // Seconds. Local service: fail fast instead of hanging a page.
        'timeout' => 3,
        // Must match .docker/victoriametrics/scrape.yml.
        'scrape_interval' => 15,
    ],

    // Real time (Reverb + occ:live).
    'live' => [
        // Seconds between two live updates (VictoriaMetrics only gets new samples every scrape_interval).
        'interval' => max(1, (int) env('OCC_LIVE_INTERVAL', 15)),
        // Seconds before a hidden tab closes its WebSocket (0 = never).
        'hidden_timeout' => max(0, (int) env('OCC_LIVE_HIDDEN_TIMEOUT', 60)),
        // WebSocket port of the browser; empty = same origin as the page (host NGINX proxies /app).
        'client_port' => env('OCC_WS_CLIENT_PORT') ?: null,
    ],

    // Privileged bridge to the host (host-agent container), reached through its Unix socket (shared volume).
    'host_agent' => [
        'socket' => env('OCC_AGENT_SOCKET', '/run/occ-agent/agent.sock'),
        // Empty = agent considered unavailable (no request).
        'token' => env('OCC_AGENT_TOKEN'),
        // Seconds. Host commands time out after 2 s on the agent side.
        'timeout' => 5,
    ],

    // Docker API through docker-proxy (.docker/docker-proxy/haproxy.cfg), reached through its Unix socket (shared volume).
    'docker' => [
        'socket' => env('OCC_DOCKER_SOCKET', '/run/occ-docker/docker.sock'),
        // Seconds. Lists/stats (stats take ~1 s: Docker samples the CPU twice).
        'timeout' => 5,
        // Seconds. docker stop/restart wait up to 10 s for the process to exit.
        'action_timeout' => 25,
        // Parallel stats requests (each one waits ~1-2 s on Docker, almost no CPU): one round for a typical Pi.
        'concurrency' => 16,
        // Compose project of OCC itself: its containers are shown without actions (dev compose sets occ-dev).
        'project' => env('OCC_DOCKER_PROJECT', 'occ'),
    ],

    // systemd units shown on the Services page (start/stop/restart). Also enforced by the host-agent (same env).
    'systemd_units' => array_values(array_filter(array_map('trim', explode(',', (string) env('OCC_SYSTEMD_UNITS', ''))))),

    // Visual levels of the dashboard: [warn, crit] per metric key (value >= threshold).
    // Env format: "warn,crit", e.g. OCC_THRESHOLD_CPU_TEMP=70,80.
    'thresholds' => array_map(
        fn (string $pair) => array_map('floatval', explode(',', $pair, 2)) + [1 => INF],
        [
            'cpu' => env('OCC_THRESHOLD_CPU', '75,90'),
            'cpu_temp' => env('OCC_THRESHOLD_CPU_TEMP', '70,80'),
            'memory' => env('OCC_THRESHOLD_MEMORY', '80,90'),
            'swap' => env('OCC_THRESHOLD_SWAP', '50,80'),
            'disk_usage' => env('OCC_THRESHOLD_DISK', '80,90'),
        ],
    ),

];
