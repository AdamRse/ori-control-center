<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/** Live state of the host containers pushed by occ:live while the Docker page is open. */
class DockerUpdated implements ShouldBroadcastNow
{
    public const CHANNEL = 'docker';

    /** @param  array{reachable: bool, containers: list<array<string, mixed>>}  $payload  see Docker::containers() */
    public function __construct(public readonly array $payload) {}

    /** @return list<PrivateChannel> */
    public function broadcastOn(): array
    {
        return [new PrivateChannel(self::CHANNEL)];
    }

    public function broadcastAs(): string
    {
        return 'docker.updated';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return $this->payload;
    }
}
