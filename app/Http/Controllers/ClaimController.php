<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ClaimStatus;
use App\Enums\ItemStatus;
use App\Http\Requests\StoreClaimRequest;
use App\Models\Claim;
use App\Models\Item;
use App\Notifications\ClaimReceived;
use App\Services\ClaimService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

final class ClaimController extends Controller
{
    public function __construct(private readonly ClaimService $claims)
    {
    }

    public function mine(Request $request): View
    {
        $claims = $request->user()->claims()
            ->with(['item:id,title,status,user_id', 'item.user:id,name,email'])
            ->latest()
            ->paginate(10);

        return view('claims.mine', [
            'claims' => $claims,
        ]);
    }

    public function store(StoreClaimRequest $request, Item $item): RedirectResponse
    {
        $user = $request->user();

        if ($item->status !== ItemStatus::Active) {
            return redirect()->route('items.show', $item)
                ->withErrors(['message' => __('messages.flash.claim_item_closed')])
                ->withInput();
        }

        if ($item->user_id === $user->id) {
            return redirect()->route('items.show', $item)
                ->withErrors(['message' => __('messages.flash.claim_own_item')])
                ->withInput();
        }

        if ($item->claims()->where('claimant_id', $user->id)->whereIn('status', [ClaimStatus::Pending->value, ClaimStatus::Approved->value])->exists()) {
            return redirect()->route('items.show', $item)
                ->withErrors(['message' => __('messages.flash.claim_duplicate')])
                ->withInput();
        }

        $claim = $item->claims()->create([
            'claimant_id' => $user->id,
            'message' => $request->validated('message'),
            'status' => ClaimStatus::Pending->value,
        ]);

        $item->user->notify(new ClaimReceived($claim));

        return redirect()->route('items.show', $item)
            ->with('status', __('messages.flash.claim_sent'));
    }

    public function approve(Claim $claim): RedirectResponse
    {
        Gate::authorize('respond', $claim);

        $this->claims->approve($claim);

        return redirect()->route('items.show', $claim->item)
            ->with('status', __('messages.flash.claim_approved'));
    }

    public function reject(Claim $claim): RedirectResponse
    {
        Gate::authorize('respond', $claim);

        $this->claims->reject($claim);

        return redirect()->route('items.show', $claim->item)
            ->with('status', __('messages.flash.claim_rejected'));
    }

    public function withdraw(Claim $claim): RedirectResponse
    {
        Gate::authorize('withdraw', $claim);

        $claim->delete();

        return redirect()->route('claims.mine')
            ->with('status', __('messages.flash.claim_withdrawn'));
    }
}
