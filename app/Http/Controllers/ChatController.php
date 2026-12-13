<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ChatRoomType;
use App\Events\MessageSent;
use App\Http\Requests\SendMessageRequest;
use App\Models\ChatRoom;
use App\Services\ChatTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class ChatController extends Controller
{
    private function room(): ChatRoom
    {
        return ChatRoom::firstOrCreate([
            'name' => 'General help',
            'type' => ChatRoomType::Group->value,
        ]);
    }

    public function show(): View
    {
        $room = $this->room();

        $messages = $room->messages()
            ->with('user:id,name')
            ->latest('id')
            ->limit(50)
            ->get()
            ->reverse()
            ->values();

        return view('chat.group-chat', [
            'room' => $room,
            'messages' => $messages,
            'socketUrl' => config('lostlink.socket_url'),
        ]);
    }

    public function token(Request $request, ChatTokenService $tokens): JsonResponse
    {
        return response()->json([
            'token' => $tokens->issue($request->user()),
        ]);
    }

    public function store(SendMessageRequest $request): JsonResponse
    {
        $room = $this->room();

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
}
