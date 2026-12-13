<?php

declare(strict_types=1);

namespace App\Http\Controllers\User;

use App\Enums\ClaimStatus;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class MyPostsController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $filter = $request->query('filter');
        if ($filter !== 'lost' && $filter !== 'found' && $filter !== 'resolved') {
            $filter = 'all';
        }

        $q = mb_substr(trim((string) $request->query('q', '')), 0, 100);

        $totalCount = $user->items()->count();
        $lostCount = $user->items()->where('type', ItemType::Lost->value)->count();
        $foundCount = $user->items()->where('type', ItemType::Found->value)->count();
        $resolvedCount = $user->items()->where('status', ItemStatus::Resolved->value)->count();

        $query = $user->items()->with(['category', 'images'])->withCount(['claims as pending_claims_count' => function ($claims): void {
            $claims->where('status', ClaimStatus::Pending->value);
        }]);

        if ($filter === 'lost') {
            $query->where('type', ItemType::Lost->value);
        } elseif ($filter === 'found') {
            $query->where('type', ItemType::Found->value);
        } elseif ($filter === 'resolved') {
            $query->where('status', ItemStatus::Resolved->value);
        }

        if ($q !== '') {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $query->where(function ($search) use ($like): void {
                $search->where('title', 'like', $like)->orWhere('location', 'like', $like);
            });
        }

        $items = $query->latest()->orderByDesc('id')->paginate(10)->withQueryString();

        return view('user.my-posts', [
            'items' => $items,
            'filter' => $filter,
            'q' => $q,
            'totalCount' => $totalCount,
            'lostCount' => $lostCount,
            'foundCount' => $foundCount,
            'resolvedCount' => $resolvedCount,
        ]);
    }
}
