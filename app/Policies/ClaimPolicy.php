<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\ClaimStatus;
use App\Enums\ItemStatus;
use App\Models\Claim;
use App\Models\User;

final class ClaimPolicy
{
    public function respond(User $user, Claim $claim): bool
    {
        return $claim->item->user_id === $user->id && $claim->status === ClaimStatus::Pending && $claim->item->status === ItemStatus::Active;
    }

    public function withdraw(User $user, Claim $claim): bool
    {
        return $claim->claimant_id === $user->id && $claim->status === ClaimStatus::Pending;
    }
}
