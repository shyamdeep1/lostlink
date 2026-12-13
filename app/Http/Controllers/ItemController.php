<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Http\Requests\StoreItemRequest;
use App\Http\Requests\UpdateItemRequest;
use App\Models\Category;
use App\Models\Item;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

final class ItemController extends Controller
{
    public function index(Request $request): View
    {
        $query = Item::query()
            ->where('status', ItemStatus::Active->value)
            ->with(['category', 'images']);

        $type = ItemType::tryFrom((string) $request->query('type'));
        if ($type !== null) {
            $query->where('type', $type->value);
        }

        $q = mb_substr(trim((string) $request->query('q')), 0, 100);
        if ($q !== '') {
            $query->where(function ($query) use ($q): void {
                $query->where('title', 'like', "%{$q}%")
                    ->orWhere('location', 'like', "%{$q}%");
            });
        }

        if ($request->query('sort') === 'oldest') {
            $query->orderBy('created_at', 'asc');
        } else {
            $query->orderBy('created_at', 'desc');
        }

        $items = $query->paginate(12)->withQueryString();

        return view('items.index', ['items' => $items]);
    }

    public function show(Request $request, Item $item): View
    {
        $isPublic = $item->status === ItemStatus::Active || $item->status === ItemStatus::Resolved;

        if (! $isPublic) {
            $isOwner = $request->user()?->id === $item->user_id;
            $isAdmin = $request->user()?->isAdmin() === true;

            if (! $isOwner && ! $isAdmin) {
                abort(404);
            }
        }

        $item->load(['category', 'user', 'images']);

        $claims = auth()->id() === $item->user_id ? $item->claims()->with('claimant:id,name,email')->latest()->get() : collect();

        return view('items.show', [
            'item' => $item,
            'claims' => $claims,
        ]);
    }

    public function createLost(): View
    {
        return view('items.create-lost', [
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function createFound(): View
    {
        return view('items.create-found', [
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreItemRequest $request): RedirectResponse
    {
        $type = ItemType::tryFrom((string) $request->route('type'));
        if ($type === null) {
            abort(404);
        }

        $item = $request->user()->items()->create([
            ...$request->safe()->except('image'),
            'type' => $type,
            'status' => ItemStatus::tryFrom((string) config('lostlink.item_default_status')) ?? ItemStatus::Pending,
        ]);

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('items', 'public');

            try {
                $item->images()->create(['path' => $path]);
            } catch (\Throwable $e) {
                Storage::disk('public')->delete($path);

                throw $e;
            }
        }

        return redirect()->route('items.show', $item)
            ->with('status', __('messages.flash.item_created'));
    }

    public function edit(Item $item): View
    {
        $this->authorize('update', $item);

        $item->load('images');

        return view('items.edit', [
            'item' => $item,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(UpdateItemRequest $request, Item $item): RedirectResponse
    {
        $this->authorize('update', $item);

        $oldPaths = [];
        $newPath = null;

        if ($request->hasFile('image')) {
            $newPath = $request->file('image')->store('items', 'public');
            $oldPaths = $item->images()->pluck('path')->all();
        }

        try {
            DB::transaction(function () use ($request, $item, $newPath): void {
                $item->update($request->safe()->except('image'));

                if ($newPath !== null) {
                    $item->images()->delete();
                    $item->images()->create(['path' => $newPath]);
                }
            });
        } catch (\Throwable $e) {
            if ($newPath !== null) {
                Storage::disk('public')->delete($newPath);
            }

            throw $e;
        }

        if ($oldPaths !== []) {
            Storage::disk('public')->delete($oldPaths);
        }

        return redirect()->route('items.show', $item)
            ->with('status', __('messages.flash.item_updated'));
    }

    public function destroy(Request $request, Item $item): RedirectResponse
    {
        abort_unless($item->user_id === $request->user()->id, 403);
        abort_if($item->status === ItemStatus::Resolved, 422);

        $paths = $item->images()->pluck('path')->all();

        DB::transaction(fn () => $item->delete());

        Storage::disk('public')->delete($paths);

        return redirect()->route('my-posts')->with('status', __('messages.flash.item_deleted'));
    }
}
