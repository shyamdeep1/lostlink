<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class UserController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        if ($status !== 'active' && $status !== 'disabled') {
            $status = 'all';
        }

        $q = trim((string) $request->query('q', ''));

        $totalCount = User::count();
        $activeCount = User::where('is_active', true)->count();
        $disabledCount = $totalCount - $activeCount;

        $query = User::query()->withCount('items');

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'disabled') {
            $query->where('is_active', false);
        }

        if ($q !== '') {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $query->where(function ($query) use ($like): void {
                $query->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like);
            });
        }

        $users = $query->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'status' => $status,
            'q' => $q,
            'totalCount' => $totalCount,
            'activeCount' => $activeCount,
            'disabledCount' => $disabledCount,
        ]);
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 403);

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('status', $user->is_active
            ? __('messages.flash.admin_user_enabled', ['name' => $user->name])
            : __('messages.flash.admin_user_disabled', ['name' => $user->name]));
    }
}
