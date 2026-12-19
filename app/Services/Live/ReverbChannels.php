<?php

namespace App\Services\Live;

use Illuminate\Broadcasting\Broadcasters\PusherBroadcaster;
use Illuminate\Support\Facades\Broadcast;

/** Channel state on the Reverb server (Pusher HTTP API, local request). */
class ReverbChannels
{
    /**
     * Whether at least one client is subscribed to the channel (prefixed name, e.g. "private-metrics").
     *
     * @throws \Throwable Reverb unreachable or refusing the request.
     */
    public function occupied(string $channel): bool
    {
        /** @var PusherBroadcaster $broadcaster */
        $broadcaster = Broadcast::connection('reverb');

        return (bool) ($broadcaster->getPusher()->getChannelInfo($channel)->occupied ?? false);
    }
}
