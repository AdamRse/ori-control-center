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

];
