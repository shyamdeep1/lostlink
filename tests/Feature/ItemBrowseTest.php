<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ItemBrowseTest extends TestCase
{
    use RefreshDatabase;

    private function createCategory(string $name = 'Electronics'): Category
    {
        return Category::create([
            'name' => $name,
            'icon' => 'box',
        ]);
    }

    private function createItem(
        User $user,
        Category $category,
        array $attributes = []
    ): Item {
        $item = $user->items()->create(array_merge([
            'category_id' => $category->id,
            'type' => ItemType::Lost,
            'title' => 'Sample Item '.uniqid(),
            'description' => 'Detailed description for test item.',
            'location' => 'Central Station',
            'date_occurred' => Carbon::now()->subDay()->toDateString(),
            'status' => ItemStatus::Active,
        ], $attributes));

        if (isset($attributes['created_at'])) {
            $item->forceFill(['created_at' => $attributes['created_at']])->save();
        }

        return $item;
    }

    public function test_guest_browsing_items_sees_active_items_and_does_not_see_pending_or_rejected_items(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory('General');

        $activeItem = $this->createItem($user, $category, [
            'title' => 'Active Silver Watch',
            'status' => ItemStatus::Active,
        ]);
        $pendingItem = $this->createItem($user, $category, [
            'title' => 'Pending Gold Ring',
            'status' => ItemStatus::Pending,
        ]);
        $rejectedItem = $this->createItem($user, $category, [
            'title' => 'Rejected Bronze Coin',
            'status' => ItemStatus::Rejected,
        ]);

        $response = $this->get(route('items.index'));

        $response->assertOk();
        $response->assertSee($activeItem->title);
        $response->assertDontSee($pendingItem->title);
        $response->assertDontSee($rejectedItem->title);
    }

    public function test_type_lost_shows_only_lost_items_and_type_found_shows_only_found_items(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory('Bags');

        $lostItem = $this->createItem($user, $category, [
            'title' => 'Lost Black Leather Backpack',
            'type' => ItemType::Lost,
            'status' => ItemStatus::Active,
        ]);
        $foundItem = $this->createItem($user, $category, [
            'title' => 'Found Blue Travel Duffel',
            'type' => ItemType::Found,
            'status' => ItemStatus::Active,
        ]);

        $lostResponse = $this->get(route('items.index', ['type' => 'lost']));
        $lostResponse->assertOk();
        $lostResponse->assertSee($lostItem->title);
        $lostResponse->assertDontSee($foundItem->title);

        $foundResponse = $this->get(route('items.index', ['type' => 'found']));
        $foundResponse->assertOk();
        $foundResponse->assertSee($foundItem->title);
        $foundResponse->assertDontSee($lostItem->title);
    }

    public function test_invalid_type_value_is_ignored_and_shows_all_active_items(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory('Accessories');

        $lostItem = $this->createItem($user, $category, [
            'title' => 'Lost Vintage Umbrella',
            'type' => ItemType::Lost,
            'status' => ItemStatus::Active,
        ]);
        $foundItem = $this->createItem($user, $category, [
            'title' => 'Found Woolen Beanie',
            'type' => ItemType::Found,
            'status' => ItemStatus::Active,
        ]);

        $response = $this->get(route('items.index', ['type' => 'banana']));

        $response->assertOk();
        $response->assertSee($lostItem->title);
        $response->assertSee($foundItem->title);
    }

    public function test_q_finds_item_by_word_in_title_and_by_word_in_location_and_hides_non_matching_items(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory('Tech');

        $matchedByTitle = $this->createItem($user, $category, [
            'title' => 'Wireless Headphones Galaxy',
            'location' => 'Library Quiet Area',
            'status' => ItemStatus::Active,
        ]);
        $matchedByLocation = $this->createItem($user, $category, [
            'title' => 'Silver Metal Keychain',
            'location' => 'Galaxy Cinema Lobby',
            'status' => ItemStatus::Active,
        ]);
        $nonMatching = $this->createItem($user, $category, [
            'title' => 'Reading Glasses Brown',
            'location' => 'Central Bus Stop',
            'status' => ItemStatus::Active,
        ]);

        $response = $this->get(route('items.index', ['q' => 'Galaxy']));

        $response->assertOk();
        $response->assertSee($matchedByTitle->title);
        $response->assertSee($matchedByLocation->title);
        $response->assertDontSee($nonMatching->title);
    }

    public function test_sort_oldest_lists_oldest_item_before_newest_and_default_order_lists_newest_first(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory('Documents');

        $olderItem = $this->createItem($user, $category, [
            'title' => 'Older College ID Card',
            'created_at' => Carbon::now()->subDays(10),
            'status' => ItemStatus::Active,
        ]);
        $newerItem = $this->createItem($user, $category, [
            'title' => 'Newer Driver License Card',
            'created_at' => Carbon::now()->subDay(),
            'status' => ItemStatus::Active,
        ]);

        $defaultResponse = $this->get(route('items.index'));
        $defaultResponse->assertOk();
        $defaultResponse->assertSeeInOrder([$newerItem->title, $olderItem->title]);

        $oldestResponse = $this->get(route('items.index', ['sort' => 'oldest']));
        $oldestResponse->assertOk();
        $oldestResponse->assertSeeInOrder([$olderItem->title, $newerItem->title]);
    }

    public function test_with_13_active_items_page_1_shows_12_and_page_2_shows_1_with_pagination_keeping_type(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory('Books');

        $items = [];
        for ($i = 1; $i <= 13; $i++) {
            $items[] = $this->createItem($user, $category, [
                'title' => sprintf('Unique Lost Book Number %02d', $i),
                'type' => ItemType::Lost,
                'created_at' => Carbon::now()->subHours(20 - $i),
                'status' => ItemStatus::Active,
            ]);
        }

        $page1Response = $this->get(route('items.index', ['type' => 'lost']));
        $page1Response->assertOk();

        // 13 items created in ascending time (newest is #13, oldest is #1)
        // Page 1 should contain items 13 down to 2 (12 items)
        for ($i = 2; $i <= 13; $i++) {
            $page1Response->assertSee($items[$i - 1]->title);
        }
        $page1Response->assertDontSee($items[0]->title);
        $page1Response->assertSee('type=lost');

        $page2Response = $this->get(route('items.index', ['type' => 'lost', 'page' => 2]));
        $page2Response->assertOk();
        $page2Response->assertSee($items[0]->title);
        for ($i = 2; $i <= 13; $i++) {
            $page2Response->assertDontSee($items[$i - 1]->title);
        }
    }

    public function test_guest_can_open_an_active_items_page_and_sees_title_and_location(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory('Jewelry');

        $item = $this->createItem($user, $category, [
            'title' => 'Active Diamond Pendant',
            'location' => 'Metropolitan Museum Hall',
            'status' => ItemStatus::Active,
        ]);

        $response = $this->get(route('items.show', $item));

        $response->assertOk();
        $response->assertSee($item->title);
        $response->assertSee($item->location);
    }

    public function test_guest_can_open_a_resolved_items_page(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory('Electronics');

        $item = $this->createItem($user, $category, [
            'title' => 'Resolved Apple iPad Pro',
            'status' => ItemStatus::Resolved,
        ]);

        $response = $this->get(route('items.show', $item));

        $response->assertOk();
        $response->assertSee($item->title);
    }

    public function test_pending_item_returns_404_for_guest_and_different_user_and_200_for_owner_and_admin(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $otherUser = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        $category = $this->createCategory('Wallets');

        $item = $this->createItem($owner, $category, [
            'title' => 'Pending Brown Billfold',
            'status' => ItemStatus::Pending,
        ]);

        $this->get(route('items.show', $item))->assertNotFound();
        $this->actingAs($otherUser)->get(route('items.show', $item))->assertNotFound();
        $this->actingAs($owner)->get(route('items.show', $item))->assertOk();
        $this->actingAs($admin)->get(route('items.show', $item))->assertOk();
    }

    public function test_rejected_item_returns_404_for_guest_and_different_user_and_200_for_owner_and_admin(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $otherUser = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        $category = $this->createCategory('Keys');

        $item = $this->createItem($owner, $category, [
            'title' => 'Rejected Brass House Key',
            'status' => ItemStatus::Rejected,
        ]);

        $this->get(route('items.show', $item))->assertNotFound();
        $this->actingAs($otherUser)->get(route('items.show', $item))->assertNotFound();
        $this->actingAs($owner)->get(route('items.show', $item))->assertOk();
        $this->actingAs($admin)->get(route('items.show', $item))->assertOk();
    }

    public function test_non_existent_item_id_returns_404(): void
    {
        $response = $this->get(route('items.show', 999999));

        $response->assertNotFound();
    }
}
