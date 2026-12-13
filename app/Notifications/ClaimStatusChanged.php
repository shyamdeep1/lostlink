<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Claim;
use Illuminate\Notifications\Notification;

final class ClaimStatusChanged extends Notification
{
    public function __construct(private readonly Claim $claim)
    {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'claim_id' => $this->claim->id,
            'item_id' => $this->claim->item_id,
            'item_title' => $this->claim->item->title,
            'status' => $this->claim->status->value,
        ];
    }
}
