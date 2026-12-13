<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\ClaimStatus;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use Illuminate\View\View;

final class DashboardController extends Controller
{
    public function index(): View
    {
        $reportsToday = Item::where('created_at', '>=', today()->startOfDay())->count();
        $reportsWeek = Item::where('created_at', '>=', today()->subDays(6)->startOfDay())->count();
        $activeMembers = User::where('is_active', true)->count();
        $newMembersWeek = User::where('created_at', '>=', today()->subDays(6)->startOfDay())->count();
        $connectionsMonth = Claim::where('status', ClaimStatus::Approved->value)
            ->where('updated_at', '>=', now()->startOfMonth())
            ->count();

        $totalItems = Item::count();
        $resolvedPct = $totalItems > 0
            ? (int) round((Item::where('status', ItemStatus::Resolved->value)->count() / $totalItems) * 100)
            : 0;

        $totalClaims = Claim::count();
        $answeredPct = $totalClaims > 0
            ? (int) round((Claim::where('status', '!=', ClaimStatus::Pending->value)->count() / $totalClaims) * 100)
            : 0;

        $startOfSevenDays = today()->subDays(6)->startOfDay();
        $countsByDate = Item::query()
            ->where('created_at', '>=', $startOfSevenDays)
            ->selectRaw('DATE(created_at) as date, count(*) as total')
            ->groupBy('date')
            ->pluck('total', 'date');

        $maxCount = $countsByDate->isNotEmpty() ? (int) $countsByDate->max() : 0;

        $chart = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = today()->subDays($i);
            $count = (int) ($countsByDate[$day->format('Y-m-d')] ?? 0);
            $height = $maxCount > 0 ? max(6, (int) round(($count / $maxCount) * 100)) : 6;

            $chart[] = [
                'label' => $day->translatedFormat('D'),
                'count' => $count,
                'height' => $height,
            ];
        }

        $openReports = fn ($r) => $r->where('status', ReportStatus::Open->value);

        $queue = Item::query()
            ->where(function ($q) use ($openReports): void {
                $q->where('status', ItemStatus::Pending->value)
                    ->orWhere(function ($q2) use ($openReports): void {
                        $q2->where('status', ItemStatus::Active->value)
                            ->whereHas('reports', $openReports);
                    });
            })
            ->with('user:id,name')
            ->withCount(['reports as open_reports_count' => $openReports])
            ->latest()
            ->limit(5)
            ->get();

        $recentUsers = User::query()->latest()->limit(3)->get()->map(fn (User $user): array => [
            'name' => $user->name,
            'text' => __('messages.admin.joined_lostlink'),
            'label' => __('messages.admin.new_badge'),
            'at' => $user->created_at,
        ]);

        $recentItems = Item::query()->with('user:id,name')->latest()->limit(3)->get()->map(fn (Item $item): array => [
            'name' => $item->user->name,
            'text' => $item->type === ItemType::Lost
                ? __('messages.admin.posted_lost_item')
                : __('messages.admin.posted_found_item'),
            'label' => __('messages.admin.active_badge'),
            'at' => $item->created_at,
        ]);

        $activity = $recentUsers->concat($recentItems)
            ->sortByDesc('at')
            ->values()
            ->take(3);

        return view('admin.dashboard', compact(
            'reportsToday',
            'reportsWeek',
            'activeMembers',
            'newMembersWeek',
            'connectionsMonth',
            'resolvedPct',
            'answeredPct',
            'chart',
            'queue',
            'activity'
        ));
    }
}
