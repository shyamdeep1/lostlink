<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\MessageSent;
use Illuminate\Support\Facades\Http;

final class PushMessageToSocketServer
{
    public function handle(MessageSent $event): void
    {
        $message = $event->message->loadMissing('user');

        rescue(
            fn () => Http::timeout(2)
                ->withToken((string) config('lostlink.chat_secret'))
                ->post(rtrim((string) config('lostlink.socket_url'), '/').'/emit', [
                    'room_id' => $message->room_id,
                    'message' => $message->toBroadcastArray(),
                ]),
            null,
            false
        );
    }
}
