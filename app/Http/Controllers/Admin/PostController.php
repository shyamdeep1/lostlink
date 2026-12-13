<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\ItemStatus;
use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Services\PostModerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class PostController extends Controller
{
    public function __construct(
        private readonly PostModerationService $moderation
    ) {
    }

    public function index(Request $request): View
    {
        $status = (string) $request->query('status');
        if (! in_array($status, ['pending', 'flagged', 'approved', 'rejected'], true)) {
            $status = 'pending';
        }

        $q = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $openReports = fn ($r) => $r->where('status', ReportStatus::Open->value);

        $pendingCount = Item::where('status', ItemStatus::Pending->value)->count();
        $flaggedCount = Item::where('status', ItemStatus::Active->value)->whereHas('reports', $openReports)->count();
        $approvedCount = Item::where('status', ItemStatus::Active->value)->whereDoesntHave('reports', $openReports)->count();
        $rejectedCount = Item::where('status', ItemStatus::Rejected->value)->count();

        $query = Item::query()
            ->with(['user:id,name', 'reports' => $openReports])
            ->withCount(['reports as open_reports_count' => $openReports]);

        match ($status) {
            'pending' => $query->where('status', ItemStatus::Pending->value),
            'flagged' => $query->where('status', ItemStatus::Active->value)->whereHas('reports', $openReports),
            'approved' => $query->where('status', ItemStatus::Active->value)->whereDoesntHave('reports', $openReports),
            'rejected' => $query->where('status', ItemStatus::Rejected->value),
        };

        if ($q !== '') {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $query->where(function ($search) use ($like): void {
                $search->where('title', 'like', $like)
                    ->orWhere('location', 'like', $like)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like));
            });
        }

        $items = $query->latest()->orderByDesc('id')->paginate(15)->withQueryString();

        return view('admin.posts.index', compact(
            'items',
            'status',
            'q',
            'pendingCount',
            'flaggedCount',
            'approvedCount',
            'rejectedCount'
        ));
    }

    public function approve(Item $item): RedirectResponse
    {
        abort_if($item->status === ItemStatus::Resolved, 422);

        $this->moderation->approve($item);

        return back()->with('status', __('messages.flash.admin_post_approved', ['title' => $item->title]));
    }

    public function reject(Item $item): RedirectResponse
    {
        abort_if($item->status === ItemStatus::Resolved, 422);

        $this->moderation->reject($item);

        return back()->with('status', __('messages.flash.admin_post_rejected', ['title' => $item->title]));
    }
}
