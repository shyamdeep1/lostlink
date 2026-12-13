<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ChatRoomType;
use App\Enums\UserRole;
use App\Models\ChatRoom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ChatPageTest extends TestCase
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

    private function createRoom(): ChatRoom
    {
        return ChatRoom::firstOrCreate([
            'name' => 'General help',
            'type' => ChatRoomType::Group->value,
        ]);
    }

    public function test_history_is_rendered_oldest_first_with_ids(): void
    {
        $room = $this->createRoom();
        $user1 = $this->createUser(['name' => 'First User']);
        $user2 = $this->createUser(['name' => 'Second User']);

        $m1 = $room->messages()->create(['user_id' => $user1->id, 'body' => 'First message text']);
        $m2 = $room->messages()->create(['user_id' => $user2->id, 'body' => 'Second message text']);

        $response = $this->actingAs($user1)->get(route('chat.group'));
        $response->assertOk();

        $response->assertSeeInOrder(['First message text', 'Second message text']);
        $response->assertSee('data-message-id="'.$m1->id.'"', false);
        $response->assertSee('data-message-id="'.$m2->id.'"', false);
        $response->assertSee('Second User');
    }

    public function test_message_text_is_escaped(): void
    {
        $room = $this->createRoom();
        $user = $this->createUser();
        $room->messages()->create(['user_id' => $user->id, 'body' => '<script>alert(1)</script>']);

        $response = $this->actingAs($user)->get(route('chat.group'));
        $response->assertOk();

        $response->assertDontSee('<script>alert(1)</script>', false);
        $response->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_page_exposes_what_the_script_needs_and_no_secret(): void
    {
        $user = $this->createUser();
        $room = $this->createRoom();

        $response = $this->actingAs($user)->get(route('chat.group'));
        $response->assertOk();

        $response->assertSee('data-token-url="'.route('chat.token').'"', false);
        $response->assertSee('data-send-url="'.route('chat.messages.store').'"', false);
        $response->assertSee('data-room-id="'.$room->id.'"', false);
        $response->assertSee('data-user-id="'.$user->id.'"', false);
        $response->assertSee('http://127.0.0.1:3001/socket.io/socket.io.js', false);
        $response->assertDontSee('test-secret', false);
    }

    public function test_an_empty_room_shows_the_empty_message(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)->get(route('chat.group'));
        $response->assertOk();

        $response->assertSee(trans('messages.group_chat.empty'));
    }

    public function test_page_renders_in_gujarati_and_hindi(): void
    {
        $user = $this->createUser();

        foreach (['gu', 'hi'] as $locale) {
            $response = $this->actingAs($user)
                ->withSession(['locale' => $locale])
                ->get(route('chat.group'));

            $response->assertOk();
            $response->assertSee(trans('messages.group_chat.kicker', [], $locale));
        }
    }
}
