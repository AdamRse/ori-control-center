<?php

namespace App\Http\Controllers;

use App\Http\Requests\MetricRangeRequest;
use App\Services\Metrics\Dashboard;
use App\Services\Metrics\Metric;
use App\Services\Metrics\MetricsService;
use App\Services\Metrics\MetricsUnavailableException;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

/** JSON history for the dashboard charts. Short cache: VM range queries are the costly part. */
class MetricController extends Controller
{
    /** History of one metric over a period; cached for one step (15 s … 1 h). */
    public function range(MetricRangeRequest $request, Metric $metric, MetricsService $metrics): JsonResponse
    {
        $period = $request->period();

        return $this->cached(
            "occ:metrics:range:{$metric->value}:{$period->value}",
            min(max($period->step(), 15), 3600),
            fn () => $metrics->range($metric, $period),
        );
    }

    /** Last hour of the tile metrics (sparklines); cached for one point (60 s). */
    public function sparklines(Dashboard $dashboard): JsonResponse
    {
        return $this->cached('occ:metrics:sparklines', 60, fn () => $dashboard->sparklines());
    }

    private function cached(string $key, int $ttl, Closure $callback): JsonResponse
    {
        try {
            return response()->json(Cache::remember($key, $ttl, $callback));
        } catch (MetricsUnavailableException $e) {
            report($e);

            return response()->json(['message' => 'Métriques indisponibles.'], 503);
        }
    }
}
