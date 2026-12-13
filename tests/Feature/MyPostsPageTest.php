<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ClaimStatus;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class MyPostsPageTest extends TestCase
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

    private function createItem(User $owner, array $attributes = []): Item
    {
        $category = $this->createCategory();

        return $owner->items()->create(array_merge([
            'category_id' => $category->id,
            'type' => ItemType::Lost,
            'title' => 'Sample Item '.uniqid(),
            'description' => 'A detailed description of the item.',
            'location' => 'Central Station',
            'date_occurred' => Carbon::today(),
            'status' => ItemStatus::Active,
        ], $attributes));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('my-posts'))->assertRedirect(route('login'));
    }

    public function test_shows_only_my_posts_in_any_status(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $otherUser = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);

        $this->createItem($user, ['title' => 'Mine Active', 'status' => ItemStatus::Active]);
        $this->createItem($user, ['title' => 'Mine Pending', 'status' => ItemStatus::Pending]);
        $this->createItem($user, ['title' => 'Mine Resolved', 'status' => ItemStatus::Resolved]);

        $this->createItem($otherUser, ['title' => 'Theirs Hidden', 'status' => ItemStatus::Active]);

        $response = $this->actingAs($user)->get(route('my-posts'));

        $response->assertOk();
        $response->assertSee('Mine Active');
        $response->assertSee('Mine Pending');
        $response->assertSee('Mine Resolved');
        $response->assertDontSee('Theirs Hidden');
    }

    public function test_type_and_resolved_filters_work(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);

        $this->createItem($user, [
            'title' => 'Lost Thing',
            'type' => ItemType::Lost,
            'status' => ItemStatus::Active,
        ]);
        $this->createItem($user, [
            'title' => 'Found Thing',
            'type' => ItemType::Found,
            'status' => ItemStatus::Active,
        ]);
        $this->createItem($user, [
            'title' => 'Done Thing',
            'type' => ItemType::Found,
            'status' => ItemStatus::Resolved,
        ]);

        $lostResponse = $this->actingAs($user)->get(route('my-posts', ['filter' => 'lost']));
        $lostResponse->assertOk();
        $lostResponse->assertSee('Lost Thing');
        $lostResponse->assertDontSee('Found Thing');
        $lostResponse->assertDontSee('Done Thing');

        $foundResponse = $this->actingAs($user)->get(route('my-posts', ['filter' => 'found']));
        $foundResponse->assertOk();
        $foundResponse->assertSee('Found Thing');
        $foundResponse->assertSee('Done Thing');
        $foundResponse->assertDontSee('Lost Thing');

        $resolvedResponse = $this->actingAs($user)->get(route('my-posts', ['filter' => 'resolved']));
        $resolvedResponse->assertOk();
        $resolvedResponse->assertSee('Done Thing');
        $resolvedResponse->assertDontSee('Lost Thing');
        $resolvedResponse->assertDontSee('Found Thing');
    }

    public function test_unknown_filter_falls_back_to_all(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);

        $this->createItem($user, ['title' => 'Lost Thing', 'type' => ItemType::Lost, 'status' => ItemStatus::Active]);
        $this->createItem($user, ['title' => 'Found Thing', 'type' => ItemType::Found, 'status' => ItemStatus::Active]);
        $this->createItem($user, ['title' => 'Done Thing', 'type' => ItemType::Found, 'status' => ItemStatus::Resolved]);

        $response = $this->actingAs($user)->get(route('my-posts', ['filter' => 'banana']));

        $response->assertOk();
        $response->assertSee('Lost Thing');
        $response->assertSee('Found Thing');
        $response->assertSee('Done Thing');
        $response->assertViewHas('filter', 'all');
    }

    public function test_search_matches_title_or_location_of_my_posts_only(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $otherUser = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);

        $this->createItem($user, [
            'title' => 'Blue Backpack',
            'location' => 'Riverside station',
        ]);
        $this->createItem($user, [
            'title' => 'Green Scarf',
            'location' => 'Cafe corner',
        ]);
        $this->createItem($otherUser, [
            'title' => 'Blue Backpack Copy',
            'location' => 'Riverside station',
        ]);

        $searchTitle = $this->actingAs($user)->get(route('my-posts', ['q' => 'backpack']));
        $searchTitle->assertOk();
        $searchTitle->assertSee('Blue Backpack');
        $searchTitle->assertDontSee('Green Scarf');
        $searchTitle->assertDontSee('Blue Backpack Copy');

        $searchLocation = $this->actingAs($user)->get(route('my-posts', ['q' => 'cafe corner']));
        $searchLocation->assertOk();
        $searchLocation->assertSee('Green Scarf');
        $searchLocation->assertDontSee('Blue Backpack');
        $searchLocation->assertDontSee('Blue Backpack Copy');
    }

    public function test_counts_ignore_the_filter_and_the_search(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);

        $this->createItem($user, [
            'title' => 'Lost Wallet',
            'type' => ItemType::Lost,
            'status' => ItemStatus::Active,
        ]);
        $this->createItem($user, [
            'title' => 'Lost Umbrella',
            'type' => ItemType::Lost,
            'status' => ItemStatus::Active,
        ]);
        $this->createItem($user, [
            'title' => 'Done Watch',
            'type' => ItemType::Found,
            'status' => ItemStatus::Resolved,
        ]);

        $response = $this->actingAs($user)->get(route('my-posts', [
            'filter' => 'lost',
            'q' => 'zzz',
        ]));

        $response->assertOk();
        $response->assertViewHas('totalCount', 3);
        $response->assertViewHas('lostCount', 2);
        $response->assertViewHas('foundCount', 1);
        $response->assertViewHas('resolvedCount', 1);
    }

    public function test_pending_claim_badge_only_shows_with_a_pending_claim(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $otherOwner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);

        $itemWithClaim = $this->createItem($owner, ['status' => ItemStatus::Active]);
        $itemWithClaim->claims()->create([
            'claimant_id' => $claimant->id,
            'message' => 'A message of enough length',
            'status' => ClaimStatus::Pending,
        ]);

        $this->createItem($otherOwner, ['status' => ItemStatus::Active]);

        $this->actingAs($owner)
            ->get(route('my-posts'))
            ->assertOk()
            ->assertSee('Claims to review');

        $this->actingAs($otherOwner)
            ->get(route('my-posts'))
            ->assertOk()
            ->assertDontSee('Claims to review');
    }

    public function test_lists_10_posts_per_page(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);

        for ($i = 1; $i <= 12; $i++) {
            $this->createItem($user, ['title' => "Post {$i}"]);
        }

        $page1 = $this->actingAs($user)->get(route('my-posts'));
        $page1->assertOk();
        $itemsPage1 = $page1->viewData('items');
        $this->assertSame(10, $itemsPage1->count());
        $this->assertSame(12, $itemsPage1->total());

        $page2 = $this->actingAs($user)->get(route('my-posts', ['page' => 2]));
        $page2->assertOk();
        $itemsPage2 = $page2->viewData('items');
        $this->assertSame(2, $itemsPage2->count());
    }
}
