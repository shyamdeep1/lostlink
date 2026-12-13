<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ChatRoomType;
use App\Enums\UserRole;
use App\Events\MessageSent;
use App\Models\ChatMessage;
use App\Models\ChatRoom;
use App\Models\User;
use App\Services\ChatTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

final class ChatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'lostlink.chat_secret' => 'test-secret',
            'lostlink.socket_url' => 'http://127.0.0.1:3001',
        ]);
    }

    private function createUser(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => UserRole::User,
            'is_active' => true,
        ], $attributes));
    }

    public function test_guest_is_redirected_from_all_chat_routes(): void
    {
        $this->get(route('chat.group'))->assertRedirect(route('login'));
        $this->get(route('chat.token'))->assertRedirect(route('login'));
        $this->post(route('chat.messages.store'))->assertRedirect(route('login'));
    }

    public function test_the_page_creates_the_general_room_once(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)->get(route('chat.group'))->assertOk();
        $this->actingAs($user)->get(route('chat.group'))->assertOk();

        $this->assertSame(1, ChatRoom::count());

        $room = ChatRoom::first();
        $this->assertNotNull($room);
        $this->assertSame('General help', $room->name);
        $this->assertSame(ChatRoomType::Group, $room->type);
    }

    public function test_history_is_oldest_first(): void
    {
        $user = $this->createUser();
        $room = ChatRoom::firstOrCreate([
            'name' => 'General help',
            'type' => ChatRoomType::Group->value,
        ]);

        $u1 = $this->createUser(['name' => 'User One']);
        $u2 = $this->createUser(['name' => 'User Two']);
        $u3 = $this->createUser(['name' => 'User Three']);

        $room->messages()->create(['user_id' => $u1->id, 'body' => 'First']);
        $room->messages()->create(['user_id' => $u2->id, 'body' => 'Second']);
        $room->messages()->create(['user_id' => $u3->id, 'body' => 'Third']);

        $this->actingAs($user)
            ->get(route('chat.group'))
            ->assertOk()
            ->assertViewHas('messages', fn ($messages) => $messages->pluck('body')->all() === ['First', 'Second', 'Third']);
    }

    public function test_history_is_limited_to_the_last_50(): void
    {
        $user = $this->createUser();
        $room = ChatRoom::firstOrCreate([
            'name' => 'General help',
            'type' => ChatRoomType::Group->value,
        ]);

        for ($i = 1; $i <= 55; $i++) {
            $room->messages()->create([
                'user_id' => $user->id,
                'body' => 'Message '.$i,
            ]);
        }

        $this->actingAs($user)
            ->get(route('chat.group'))
            ->assertOk()
            ->assertViewHas('messages', fn ($messages) => $messages->count() === 50
                && $messages->first()->body === 'Message 6'
                && $messages->last()->body === 'Message 55');
    }

    public function test_user_can_send_a_message(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)->post(route('chat.messages.store'), [
            'body' => 'Hello room',
        ]);

        $response->assertStatus(201);
        $response->assertJsonPath('message.body', 'Hello room');
        $response->assertJsonPath('message.user.name', $user->name);

        $this->assertDatabaseHas('chat_messages', [
            'user_id' => $user->id,
            'body' => 'Hello room',
        ]);
    }

    public function test_empty_and_too_long_messages_are_rejected(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->postJson(route('chat.messages.store'), ['body' => ''])
            ->assertStatus(422);

        $this->actingAs($user)
            ->postJson(route('chat.messages.store'), ['body' => str_repeat('a', 1001)])
            ->assertStatus(422);

        $this->assertSame(0, ChatMessage::count());
    }

    public function test_sending_dispatches_the_event(): void
    {
        Event::fake([MessageSent::class]);

        $user = $this->createUser();

        $this->actingAs($user)
            ->post(route('chat.messages.store'), ['body' => 'Hello event'])
            ->assertStatus(201);

        Event::assertDispatched(MessageSent::class, function (MessageSent $event) use ($user) {
            return $event->message->body === 'Hello event' && $event->message->user_id === $user->id;
        });
    }

    public function test_the_listener_pushes_to_the_socket_server(): void
    {
        Http::fake();

        $user = $this->createUser();
        $room = ChatRoom::firstOrCreate([
            'name' => 'General help',
            'type' => ChatRoomType::Group->value,
        ]);

        $this->actingAs($user)
            ->post(route('chat.messages.store'), ['body' => 'Hello room'])
            ->assertStatus(201);

        Http::assertSent(function ($request) use ($room) {
            return $request->url() === 'http://127.0.0.1:3001/emit'
                && $request->hasHeader('Authorization', 'Bearer test-secret')
                && $request['room_id'] === $room->id
                && $request['message']['body'] === 'Hello room';
        });
    }

    public function test_sending_still_works_when_the_socket_server_is_down(): void
    {
        Http::fake(function () {
            throw new ConnectionException('down');
        });

        $user = $this->createUser();

        $response = $this->actingAs($user)->post(route('chat.messages.store'), [
            'body' => 'Still works',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('chat_messages', [
            'user_id' => $user->id,
            'body' => 'Still works',
        ]);
    }

    public function test_the_token_is_valid_and_short_lived(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)->get(route('chat.token'));
        $response->assertOk();

        $token = (string) $response->json('token');
        $parts = explode('.', $token);

        $this->assertCount(2, $parts);

        $decodeBase64Url = function (string $input): string {
            $remainder = strlen($input) % 4;
            if ($remainder > 0) {
                $input .= str_repeat('=', 4 - $remainder);
            }

            return (string) base64_decode(strtr($input, '-_', '+/'));
        };

        $encodeBase64Url = function (string $input): string {
            return rtrim(strtr(base64_encode($input), '+/', '-_'), '=');
        };

        $payload = json_decode($decodeBase64Url($parts[0]), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame($user->id, $payload['uid']);
        $this->assertGreaterThanOrEqual(time() + 50, $payload['exp']);
        $this->assertLessThanOrEqual(time() + 61, $payload['exp']);

        $expectedSignature = $encodeBase64Url(hash_hmac('sha256', $parts[0], 'test-secret', true));
        $this->assertSame($expectedSignature, $parts[1]);

        config(['lostlink.chat_secret' => '']);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('CHAT_SOCKET_SECRET is not set.');

        app(ChatTokenService::class)->issue($user);
    }

    public function test_a_disabled_user_cannot_send_or_get_a_token(): void
    {
        $inactiveUser = $this->createUser(['is_active' => false]);

        $this->actingAs($inactiveUser)
            ->post(route('chat.messages.store'), ['body' => 'Should fail'])
            ->assertRedirect(route('account.disabled'));

        $this->assertSame(0, ChatMessage::count());

        $this->actingAs($inactiveUser)
            ->get(route('chat.token'))
            ->assertRedirect(route('account.disabled'));
    }
}
