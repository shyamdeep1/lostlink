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
use App\Notifications\ClaimReceived;
use App\Notifications\ClaimStatusChanged;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class DashboardPageTest extends TestCase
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
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_greets_the_user_by_first_name(): void
    {
        $user = User::factory()->create([
            'name' => 'Demo Person',
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('<em>Demo.</em>', false);
    }

    public function test_shows_my_active_and_resolved_counts(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $otherUser = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);

        $this->createItem($user, ['status' => ItemStatus::Active]);
        $this->createItem($user, ['status' => ItemStatus::Active]);
        $this->createItem($user, ['status' => ItemStatus::Resolved]);

        $this->createItem($otherUser, ['status' => ItemStatus::Active]);
        $this->createItem($otherUser, ['status' => ItemStatus::Active]);
        $this->createItem($otherUser, ['status' => ItemStatus::Active]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('activeCount', 2)
            ->assertViewHas('resolvedCount', 1);
    }

    public function test_counts_only_pending_claims_on_my_active_reports(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $otherUser = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);

        $activeItem1 = $this->createItem($user, ['status' => ItemStatus::Active]);
        $activeItem2 = $this->createItem($user, ['status' => ItemStatus::Active]);
        $resolvedItem = $this->createItem($user, ['status' => ItemStatus::Resolved]);
        $otherActiveItem = $this->createItem($otherUser, ['status' => ItemStatus::Active]);

        // (a) a Pending claim on my Active item (counts)
        $activeItem1->claims()->create([
            'claimant_id' => $claimant->id,
            'message' => 'A message of enough length',
            'status' => ClaimStatus::Pending,
        ]);

        // (b) an Approved claim on my Active item (does not count)
        $activeItem2->claims()->create([
            'claimant_id' => $claimant->id,
            'message' => 'A message of enough length',
            'status' => ClaimStatus::Approved,
        ]);

        // (c) a Pending claim on my Resolved item (does not count)
        $resolvedItem->claims()->create([
            'claimant_id' => $claimant->id,
            'message' => 'A message of enough length',
            'status' => ClaimStatus::Pending,
        ]);

        // (d) a Pending claim on SOMEONE ELSE's Active item (does not count)
        $otherActiveItem->claims()->create([
            'claimant_id' => $claimant->id,
            'message' => 'A message of enough length',
            'status' => ClaimStatus::Pending,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('pendingClaimsCount', 1);
    }

    public function test_shows_only_my_reports_and_at_most_four(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $otherUser = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);

        for ($i = 1; $i <= 5; $i++) {
            $this->createItem($user, ['title' => "My Report {$i}"]);
        }

        $this->createItem($otherUser, ['title' => 'Someone Elses Report']);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertViewHas('items', fn ($items): bool => $items->count() === 4);
        $response->assertDontSee('Someone Elses Report');
    }

    public function test_activity_shows_my_notifications_only(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $differentUser = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);

        $item = $this->createItem($owner);
        $claim = $item->claims()->create([
            'claimant_id' => $claimant->id,
            'message' => 'A message of enough length',
            'status' => ClaimStatus::Pending,
        ]);

        $owner->notify(new ClaimReceived($claim));

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Someone sent a claim for your report');

        $this->actingAs($differentUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Someone sent a claim for your report');
    }

    public function test_activity_shows_the_decision_text(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant1 = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant2 = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);

        $item1 = $this->createItem($owner);
        $claim1 = $item1->claims()->create([
            'claimant_id' => $claimant1->id,
            'message' => 'A message of enough length 1',
            'status' => ClaimStatus::Approved,
        ]);
        $claimant1->notify(new ClaimStatusChanged($claim1));

        $this->actingAs($claimant1)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Your claim was approved');

        $item2 = $this->createItem($owner);
        $claim2 = $item2->claims()->create([
            'claimant_id' => $claimant2->id,
            'message' => 'A message of enough length 2',
            'status' => ClaimStatus::Rejected,
        ]);
        $claimant2->notify(new ClaimStatusChanged($claim2));

        $this->actingAs($claimant2)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Your claim was not accepted');
    }

    public function test_a_new_user_sees_the_empty_messages(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('You have not posted any reports yet.')
            ->assertSee('No activity yet.');
    }
}
