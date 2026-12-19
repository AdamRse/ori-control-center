<?php

use Illuminate\Support\Facades\Broadcast;

// Live dashboard metrics (occ:live): any signed-in user (single account).
Broadcast::channel('metrics', fn ($user) => true);
