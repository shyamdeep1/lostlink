<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ChatRoomType;
use App\Enums\ClaimStatus;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Enums\UserRole;
use App\Events\MessageSent;
use App\Models\Category;
use App\Models\ChatRoom;
use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

final class DirectChatTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{owner: User, claimant: User, outsider: User, item: Item, claim: Claim}
     */
    private function makeScenario(ClaimStatus $status = ClaimStatus::Pending): array
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true, 'name' => 'Owner Person']);
        $claimant = User::factory()->create(['role' => UserRole::User, 'is_active' => true, 'name' => 'Claimant Person']);
        $outsider = User::factory()->create(['role' => UserRole::User, 'is_active' => true, 'name' => 'Outsider Person']);
        $category = Category::firstOrCreate(['name' => 'Keys'], ['icon' => 'key']);

        $item = $owner->items()->create([
            'category_id' => $category->id,
            'type' => ItemType::Lost,
            'title' => 'Brass House Key',
            'description' => 'Lost near the library.',
            'location' => 'Main Library',
            'date_occurred' => Carbon::yesterday()->toDateString(),
            'status' => ItemStatus::Active,
        ]);

        $claim = $item->claims()->create([
            'claimant_id' => $claimant->id,
            'message' => 'I found a brass key by the steps.',
            'status' => $status,
        ]);

        return compact('owner', 'claimant', 'outsider', 'item', 'claim');
    }

    public function test_guest_is_redirected_from_direct_chat_routes(): void
    {
        $data = $this->makeScenario();

        $this->get(route('chat.direct', $data['claim']))->assertRedirect(route('login'));
        $this->postJson(route('chat.direct.store', $data['claim']), ['body' => 'Hello'])->assertUnauthorized();
    }

    public function test_owner_and_claimant_can_open_direct_chat_with_real_data(): void
    {
        $data = $this->makeScenario(ClaimStatus::Approved);

        $ownerView = $this->actingAs($data['owner'])->get(route('chat.direct', $data['claim']));
        $ownerView->assertOk();
        $ownerView->assertSee('Claimant Person');
        $ownerView->assertSee('Brass House Key');
        $ownerView->assertSee(route('items.show', $data['item']), false);
        $ownerView->assertDontSee('Riya Patel');

        $claimantView = $this->actingAs($data['claimant'])->get(route('chat.direct', $data['claim']));
        $claimantView->assertOk();
        $claimantView->assertSee('Owner Person');
        $claimantView->assertSee('Brass House Key');
    }

    public function test_unrelated_user_cannot_view_or_post_in_direct_chat(): void
    {
        $data = $this->makeScenario();

        $this->actingAs($data['outsider'])
            ->get(route('chat.direct', $data['claim']))
            ->assertForbidden();

        $this->actingAs($data['outsider'])
            ->postJson(route('chat.direct.store', $data['claim']), ['body' => 'Sneaky message'])
            ->assertForbidden();
    }

    public function test_rejected_claim_direct_chat_is_forbidden(): void
    {
        $data = $this->makeScenario(ClaimStatus::Rejected);

        $this->actingAs($data['claimant'])
            ->get(route('chat.direct', $data['claim']))
            ->assertForbidden();

        $this->actingAs($data['owner'])
            ->postJson(route('chat.direct.store', $data['claim']), ['body' => 'Hello'])
            ->assertForbidden();
    }

    public function test_disabled_user_is_blocked_from_direct_chat(): void
    {
        $data = $this->makeScenario();
        $data['claimant']->update(['is_active' => false]);

        $this->actingAs($data['claimant'])
            ->get(route('chat.direct', $data['claim']))
            ->assertRedirect(route('account.disabled'));
    }

    public function test_messages_are_persisted_dispatched_and_rendered_oldest_first(): void
    {
        Event::fake([MessageSent::class]);

        $data = $this->makeScenario();

        $res1 = $this->actingAs($data['claimant'])
            ->postJson(route('chat.direct.store', $data['claim']), ['body' => 'First private message']);
        $res1->assertCreated()->assertJsonPath('message.body', 'First private message');

        $res2 = $this->actingAs($data['owner'])
            ->postJson(route('chat.direct.store', $data['claim']), ['body' => 'Second private message']);
        $res2->assertCreated()->assertJsonPath('message.body', 'Second private message');

        Event::assertDispatchedTimes(MessageSent::class, 2);

        $this->assertDatabaseHas('chat_rooms', [
            'type' => ChatRoomType::Direct->value,
            'item_id' => $data['item']->id,
            'name' => 'direct-claim-'.$data['claim']->id,
        ]);

        $room = ChatRoom::where('name', 'direct-claim-'.$data['claim']->id)->firstOrFail();
        $this->assertSame(2, $room->messages()->count());

        $page = $this->actingAs($data['owner'])->get(route('chat.direct', $data['claim']));
        $page->assertOk();
        $page->assertSeeInOrder(['First private message', 'Second private message']);
    }

    public function test_empty_and_too_long_messages_are_rejected(): void
    {
        $data = $this->makeScenario();

        $this->actingAs($data['claimant'])
            ->postJson(route('chat.direct.store', $data['claim']), ['body' => '   '])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('body');

        $this->actingAs($data['claimant'])
            ->postJson(route('chat.direct.store', $data['claim']), ['body' => str_repeat('a', 1001)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('body');
    }

    public function test_direct_chat_store_is_rate_limited(): void
    {
        Event::fake([MessageSent::class]);

        $data = $this->makeScenario();

        for ($i = 0; $i < 30; $i++) {
            $this->actingAs($data['claimant'])
                ->postJson(route('chat.direct.store', $data['claim']), ['body' => 'Message '.$i])
                ->assertCreated();
        }

        $this->actingAs($data['claimant'])
            ->postJson(route('chat.direct.store', $data['claim']), ['body' => 'Over limit'])
            ->assertTooManyRequests();
    }
}
