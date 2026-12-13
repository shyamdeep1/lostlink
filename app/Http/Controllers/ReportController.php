<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ItemStatus;
use App\Enums\ReportStatus;
use App\Http\Requests\StoreReportRequest;
use App\Models\Item;
use Illuminate\Http\RedirectResponse;

final class ReportController extends Controller
{
    public function store(StoreReportRequest $request, Item $item): RedirectResponse
    {
        abort_unless($item->status === ItemStatus::Active, 404);

        if ($item->user_id === $request->user()->id) {
            return back()->withErrors(['reason' => __('messages.flash.report_own_post')])->withInput();
        }

        $report = $item->reports()->firstOrCreate(
            ['reporter_id' => $request->user()->id],
            [
                'reason' => $request->validated('reason'),
                'status' => ReportStatus::Open->value,
            ]
        );

        return back()->with(
            'status',
            $report->wasRecentlyCreated
                ? __('messages.flash.report_created')
                : __('messages.flash.report_duplicate')
        );
    }
}
