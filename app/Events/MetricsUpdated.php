<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/** Live dashboard update pushed by occ:live (sent synchronously: no queue worker). */
class MetricsUpdated implements ShouldBroadcastNow
{
    public const CHANNEL = 'metrics';

    /** @param  array<string, mixed>  $payload  see Dashboard::live() */
    public function __construct(public readonly array $payload) {}

    /** @return list<PrivateChannel> */
    public function broadcastOn(): array
    {
        return [new PrivateChannel(self::CHANNEL)];
    }

    public function broadcastAs(): string
    {
        return 'metrics.updated';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return $this->payload;
    }
}
