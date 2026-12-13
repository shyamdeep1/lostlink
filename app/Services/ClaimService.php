<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ClaimStatus;
use App\Enums\ItemStatus;
use App\Models\Claim;
use App\Notifications\ClaimStatusChanged;
use Illuminate\Support\Facades\DB;

final class ClaimService
{
    public function approve(Claim $claim): void
    {
        $others = $claim->item->claims()
            ->where('id', '!=', $claim->id)
            ->where('status', ClaimStatus::Pending->value)
            ->get();

        DB::transaction(function () use ($claim, $others): void {
            $claim->update(['status' => ClaimStatus::Approved]);
            $claim->item->update(['status' => ItemStatus::Resolved]);

            foreach ($others as $other) {
                $other->update(['status' => ClaimStatus::Rejected]);
            }
        });

        $claim->claimant->notify(new ClaimStatusChanged($claim));

        foreach ($others as $other) {
            $other->claimant->notify(new ClaimStatusChanged($other));
        }
    }

    public function reject(Claim $claim): void
    {
        $claim->update(['status' => ClaimStatus::Rejected]);

        $claim->claimant->notify(new ClaimStatusChanged($claim));
    }
}
