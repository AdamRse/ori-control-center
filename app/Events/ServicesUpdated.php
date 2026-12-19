<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/** Live state of the systemd units pushed by occ:live while the Services page is open. */
class ServicesUpdated implements ShouldBroadcastNow
{
    public const CHANNEL = 'services';

    /** @param  array{reachable: bool, units: list<array<string, mixed>>}  $payload  see Systemd::units() */
    public function __construct(public readonly array $payload) {}

    /** @return list<PrivateChannel> */
    public function broadcastOn(): array
    {
        return [new PrivateChannel(self::CHANNEL)];
    }

    public function broadcastAs(): string
    {
        return 'services.updated';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return $this->payload;
    }
}
