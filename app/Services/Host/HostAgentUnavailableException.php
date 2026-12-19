<?php

namespace App\Services\Host;

use RuntimeException;

/** host-agent not configured, unreachable, failing or answering garbage. */
class HostAgentUnavailableException extends RuntimeException {}
