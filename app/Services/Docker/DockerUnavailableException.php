<?php

namespace App\Services\Docker;

use RuntimeException;

/** docker-proxy unreachable, request refused by its filter or by Docker, or garbage answer. */
class DockerUnavailableException extends RuntimeException {}
