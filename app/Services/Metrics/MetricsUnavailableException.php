<?php

namespace App\Services\Metrics;

use RuntimeException;

/** VictoriaMetrics unreachable, failing or answering garbage. */
class MetricsUnavailableException extends RuntimeException {}
