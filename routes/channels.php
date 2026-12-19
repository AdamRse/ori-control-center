<?php

use Illuminate\Support\Facades\Broadcast;

// Live dashboard metrics (occ:live): any signed-in user (single account).
Broadcast::channel('metrics', fn ($user) => true);
// Live systemd units of the Services page (occ:live).
Broadcast::channel('services', fn ($user) => true);
