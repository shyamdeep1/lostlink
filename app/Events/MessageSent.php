<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\ChatMessage;
use Illuminate\Foundation\Events\Dispatchable;

final class MessageSent
{
    use Dispatchable;

    public function __construct(public readonly ChatMessage $message)
    {
    }
}
