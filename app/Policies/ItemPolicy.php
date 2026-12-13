<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\User;

final class ItemPolicy
{
    public function update(User $user, Item $item): bool
    {
        return $user->id === $item->user_id
            && $item->status !== ItemStatus::Resolved;
    }

    public function delete(User $user, Item $item): bool
    {
        return $this->update($user, $item);
    }
}
