<?php

/*
| Ori Control Center settings. Env variables are prefixed with OCC_.
| Each roadmap step adds the keys it needs (see .env.example).
*/

return [

    // Displayed in the header. Prod (network_mode: host) → the Pi's hostname.
    'hostname' => env('OCC_HOSTNAME') ?: gethostname(),

];
