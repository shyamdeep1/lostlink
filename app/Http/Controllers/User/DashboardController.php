<?php

declare(strict_types=1);

namespace App\Http\Controllers\User;

use App\Enums\ClaimStatus;
use App\Enums\ItemStatus;
use App\Http\Controllers\Controller;
use App\Models\Claim;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $activeCount = $user->items()->where('status', ItemStatus::Active->value)->count();
        $resolvedCount = $user->items()->where('status', ItemStatus::Resolved->value)->count();
        $pendingClaimsCount = Claim::query()->where('status', ClaimStatus::Pending->value)->whereHas('item', function ($query) use ($user): void {
            $query->where('user_id', $user->id)->where('status', ItemStatus::Active->value);
        })->count();
        $items = $user->items()->with(['category', 'images'])->latest()->limit(4)->get();
        $notifications = $user->notifications()->latest()->limit(3)->get();

        return view('user.dashboard', [
            'activeCount' => $activeCount,
            'resolvedCount' => $resolvedCount,
            'pendingClaimsCount' => $pendingClaimsCount,
            'items' => $items,
            'notifications' => $notifications,
        ]);
    }
}
