<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ChatRoomType;
use App\Enums\ClaimStatus;
use App\Events\MessageSent;
use App\Http\Requests\SendMessageRequest;
use App\Models\ChatRoom;
use App\Models\Claim;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class DirectChatController extends Controller
{
    public function show(Request $request, ?Claim $claim = null): View|RedirectResponse
    {
        $user = $request->user();

        if ($claim === null) {
            $latest = Claim::query()
                ->where('status', '!=', ClaimStatus::Rejected->value)
                ->whereHas('item')
                ->where(function ($q) use ($user): void {
                    $q->where('claimant_id', $user->id)
                        ->orWhereHas('item', fn ($iq) => $iq->where('user_id', $user->id));
                })
                ->latest('id')
                ->first();

            return $latest !== null
                ? redirect()->route('chat.direct', $latest)
                : redirect()->route('claims.mine');
        }

        $this->authorizeAccess($user, $claim);

        $room = $this->roomFor($claim);

        $messages = $room->messages()
            ->with('user:id,name')
            ->latest('id')
            ->limit(50)
            ->get()
            ->reverse()
            ->values();

        $otherUser = $claim->item->user_id === $user->id
            ? $claim->claimant
            : $claim->item->user;

        return view('chat.direct-chat', [
            'claim' => $claim,
            'item' => $claim->item,
            'otherUser' => $otherUser,
            'room' => $room,
            'messages' => $messages,
            'socketUrl' => config('lostlink.socket_url'),
        ]);
    }

    public function store(SendMessageRequest $request, Claim $claim): JsonResponse
    {
        $this->authorizeAccess($request->user(), $claim);

        $room = $this->roomFor($claim);

        $message = $room->messages()->create([
            'user_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        $message->load('user:id,name');

        MessageSent::dispatch($message);

        return response()->json([
            'message' => $message->toBroadcastArray(),
        ], 201);
    }

    private function authorizeAccess(User $user, Claim $claim): void
    {
        $claim->loadMissing('item.user', 'claimant');

        abort_if($claim->item === null || $claim->claimant === null, 404);
        abort_if($claim->status === ClaimStatus::Rejected, 403);

        $isParticipant = $claim->claimant_id === $user->id
            || $claim->item->user_id === $user->id;

        abort_unless($isParticipant, 403);
    }

    private function roomFor(Claim $claim): ChatRoom
    {
        return ChatRoom::firstOrCreate([
            'type' => ChatRoomType::Direct->value,
            'item_id' => $claim->item_id,
            'name' => 'direct-claim-'.$claim->id,
        ]);
    }
}
