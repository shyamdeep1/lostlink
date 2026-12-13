<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ItemStatus;
use App\Enums\ReportStatus;
use App\Models\Item;
use Illuminate\Support\Facades\DB;

final class PostModerationService
{
    public function approve(Item $item): void
    {
        DB::transaction(function () use ($item): void {
            $item->update(['status' => ItemStatus::Active->value]);
            $item->reports()
                ->where('status', ReportStatus::Open->value)
                ->update(['status' => ReportStatus::Dismissed->value]);
        });
    }

    public function reject(Item $item): void
    {
        DB::transaction(function () use ($item): void {
            $item->update(['status' => ItemStatus::Rejected->value]);
            $item->reports()
                ->where('status', ReportStatus::Open->value)
                ->update(['status' => ReportStatus::Reviewed->value]);
        });
    }
}
