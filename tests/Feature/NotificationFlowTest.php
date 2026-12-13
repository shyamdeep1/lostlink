<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ClaimStatus;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use App\Notifications\ClaimReceived;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class NotificationFlowTest extends TestCase
{
    use RefreshDatabase;

    private function createCategory(string $name = 'Electronics'): Category
    {
        return Category::firstOrCreate([
            'name' => $name,
        ], [
            'icon' => 'box',
        ]);
    }

    private function createItem(
        User $user,
        Category $category,
        array $attributes = []
    ): Item {
        return $user->items()->create(array_merge([
            'category_id' => $category->id,
            'type' => ItemType::Lost,
            'title' => 'Lost Item '.uniqid(),
            'description' => 'Detailed description of the lost item.',
            'location' => 'Central Station',
            'date_occurred' => Carbon::now()->subDay()->toDateString(),
            'status' => ItemStatus::Active,
        ], $attributes));
    }

    /**
     * @return array{owner: User, claimant: User, item: Item, claim: Claim}
     */
    private function createClaimScenario(): array
    {
        $owner = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $claimant = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category);

        $claim = $item->claims()->create([
            'claimant_id' => $claimant->id,
            'message' => 'I lost this item yesterday near the platform.',
            'status' => ClaimStatus::Pending,
        ]);

        return [
            'owner' => $owner,
            'claimant' => $claimant,
            'item' => $item,
            'claim' => $claim,
        ];
    }

    public function test_sending_a_claim_notifies_the_item_owner(): void
    {
        $owner = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $claimant = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['title' => 'Vintage Brown Briefcase']);

        $response = $this->actingAs($claimant)->post(route('claims.store', $item), [
            'message' => 'This vintage briefcase belongs to me.',
        ]);

        $response->assertRedirect(route('items.show', $item));

        $this->assertSame(1, $owner->unreadNotifications()->count());
        $notification = $owner->unreadNotifications()->first();
        $this->assertNotNull($notification);
        $this->assertSame(ClaimReceived::class, $notification->type);
        $this->assertSame($item->id, $notification->data['item_id']);
        $this->assertSame($item->title, $notification->data['item_title']);

        $this->assertSame(0, $claimant->notifications()->count());
    }

    public function test_a_rejected_claim_sends_no_notification(): void
    {
        $owner = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category);

        $response = $this->actingAs($owner)->post(route('claims.store', $item), [
            'message' => 'This is my item and I am trying to claim it.',
        ]);

        $response->assertSessionHasErrors('message');
        $this->assertSame(0, $owner->notifications()->count());
    }

    public function test_the_dropdown_shows_the_notification_to_the_owner(): void
    {
        $data = $this->createClaimScenario();
        $owner = $data['owner'];
        $item = $data['item'];
        $claim = $data['claim'];

        $owner->notify(new ClaimReceived($claim));

        $response = $this->actingAs($owner)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Someone sent a claim for your report');
        $response->assertSee($item->title);
    }

    public function test_a_guest_does_not_see_the_bell(): void
    {
        $response = $this->get(route('items.index'));

        $response->assertOk();
        $response->assertDontSee('data-notification-dropdown', false);
    }

    public function test_mark_all_read_clears_the_unread_notifications(): void
    {
        $data = $this->createClaimScenario();
        $owner = $data['owner'];
        $claim = $data['claim'];

        $owner->notify(new ClaimReceived($claim));
        $this->assertSame(1, $owner->unreadNotifications()->count());

        $response = $this->actingAs($owner)->post(route('notifications.read-all'));

        $response->assertRedirect();
        $this->assertSame(0, $owner->unreadNotifications()->count());
        $this->assertSame(1, $owner->notifications()->count());
    }

    public function test_mark_all_read_only_affects_the_signed_in_user(): void
    {
        $data1 = $this->createClaimScenario();
        $owner1 = $data1['owner'];
        $claim1 = $data1['claim'];

        $data2 = $this->createClaimScenario();
        $owner2 = $data2['owner'];
        $claim2 = $data2['claim'];

        $owner1->notify(new ClaimReceived($claim1));
        $owner2->notify(new ClaimReceived($claim2));

        $this->assertSame(1, $owner1->unreadNotifications()->count());
        $this->assertSame(1, $owner2->unreadNotifications()->count());

        $response = $this->actingAs($owner1)->post(route('notifications.read-all'));

        $response->assertRedirect();
        $this->assertSame(0, $owner1->unreadNotifications()->count());
        $this->assertSame(1, $owner2->unreadNotifications()->count());
    }

    public function test_a_guest_cannot_mark_notifications_read(): void
    {
        $response = $this->post(route('notifications.read-all'));

        $response->assertRedirect(route('login'));
    }
}
