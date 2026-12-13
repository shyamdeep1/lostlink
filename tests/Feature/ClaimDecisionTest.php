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
use App\Notifications\ClaimStatusChanged;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ClaimDecisionTest extends TestCase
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

    private function createClaim(
        Item $item,
        User $claimant,
        array $attributes = []
    ): Claim {
        return $item->claims()->create(array_merge([
            'claimant_id' => $claimant->id,
            'message' => 'This is my lost item, please return it.',
            'status' => ClaimStatus::Pending,
        ], $attributes));
    }

    public function test_owner_can_approve_pending_claim(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $claim = $this->createClaim($item, $claimant, ['status' => ClaimStatus::Pending]);

        $response = $this->actingAs($owner)->patch(route('claims.approve', $claim));

        $response->assertRedirect(route('items.show', $item));
        $response->assertSessionHas('status', 'Claim approved. This report is now marked as resolved.');

        $this->assertSame(ClaimStatus::Approved, $claim->fresh()->status);
        $this->assertSame(ItemStatus::Resolved, $item->fresh()->status);
    }

    public function test_owner_can_reject_pending_claim(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $claim = $this->createClaim($item, $claimant, ['status' => ClaimStatus::Pending]);

        $response = $this->actingAs($owner)->patch(route('claims.reject', $claim));

        $response->assertRedirect(route('items.show', $item));
        $response->assertSessionHas('status', 'Claim rejected.');

        $this->assertSame(ClaimStatus::Rejected, $claim->fresh()->status);
        $this->assertSame(ItemStatus::Active, $item->fresh()->status);
    }

    public function test_non_owner_cannot_approve_or_reject(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $otherUser = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $claim = $this->createClaim($item, $claimant, ['status' => ClaimStatus::Pending]);

        $this->actingAs($otherUser)->patch(route('claims.approve', $claim))->assertForbidden();
        $this->assertSame(ClaimStatus::Pending, $claim->fresh()->status);

        $this->actingAs($otherUser)->patch(route('claims.reject', $claim))->assertForbidden();
        $this->assertSame(ClaimStatus::Pending, $claim->fresh()->status);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $claim = $this->createClaim($item, $claimant, ['status' => ClaimStatus::Pending]);

        $this->patch(route('claims.approve', $claim))->assertRedirect(route('login'));
        $this->assertSame(ClaimStatus::Pending, $claim->fresh()->status);

        $this->patch(route('claims.reject', $claim))->assertRedirect(route('login'));
        $this->assertSame(ClaimStatus::Pending, $claim->fresh()->status);
    }

    public function test_approving_rejects_other_pending_claims(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant1 = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant2 = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant3 = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);

        $claim1 = $this->createClaim($item, $claimant1, ['status' => ClaimStatus::Pending]);
        $claim2 = $this->createClaim($item, $claimant2, ['status' => ClaimStatus::Pending]);
        $claim3 = $this->createClaim($item, $claimant3, ['status' => ClaimStatus::Pending]);

        $this->actingAs($owner)->patch(route('claims.approve', $claim1))->assertRedirect();

        $this->assertSame(ClaimStatus::Approved, $claim1->fresh()->status);
        $this->assertSame(ClaimStatus::Rejected, $claim2->fresh()->status);
        $this->assertSame(ClaimStatus::Rejected, $claim3->fresh()->status);
    }

    public function test_cannot_decide_a_claim_that_is_not_pending(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant1 = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant2 = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);

        $approvedClaim = $this->createClaim($item, $claimant1, ['status' => ClaimStatus::Approved]);
        $rejectedClaim = $this->createClaim($item, $claimant2, ['status' => ClaimStatus::Rejected]);

        $this->actingAs($owner)->patch(route('claims.approve', $approvedClaim))->assertForbidden();
        $this->actingAs($owner)->patch(route('claims.reject', $approvedClaim))->assertForbidden();
        $this->actingAs($owner)->patch(route('claims.reject', $rejectedClaim))->assertForbidden();

        $this->assertSame(ClaimStatus::Approved, $approvedClaim->fresh()->status);
        $this->assertSame(ClaimStatus::Rejected, $rejectedClaim->fresh()->status);
    }

    public function test_cannot_decide_when_item_is_not_active(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $resolvedItem = $this->createItem($owner, $category, ['status' => ItemStatus::Resolved]);
        $claim = $this->createClaim($resolvedItem, $claimant, ['status' => ClaimStatus::Pending]);

        $this->actingAs($owner)->patch(route('claims.approve', $claim))->assertForbidden();
        $this->assertSame(ClaimStatus::Pending, $claim->fresh()->status);
        $this->assertSame(ItemStatus::Resolved, $resolvedItem->fresh()->status);

        $this->actingAs($owner)->patch(route('claims.reject', $claim))->assertForbidden();
        $this->assertSame(ClaimStatus::Pending, $claim->fresh()->status);
        $this->assertSame(ItemStatus::Resolved, $resolvedItem->fresh()->status);
    }

    public function test_approval_notifies_the_claimant(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['title' => 'Leather Wallet Black', 'status' => ItemStatus::Active]);
        $claim = $this->createClaim($item, $claimant, ['status' => ClaimStatus::Pending]);

        $this->actingAs($owner)->patch(route('claims.approve', $claim));

        $this->assertSame(1, $claimant->notifications()->count());
        $notification = $claimant->notifications()->first();
        $this->assertNotNull($notification);
        $this->assertSame(ClaimStatusChanged::class, $notification->type);
        $this->assertSame('approved', $notification->data['status']);
        $this->assertSame($claim->id, $notification->data['claim_id']);
        $this->assertSame($item->id, $notification->data['item_id']);
        $this->assertSame($item->title, $notification->data['item_title']);
    }

    public function test_rejection_notifies_the_claimant(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['title' => 'Wireless Earbuds Case', 'status' => ItemStatus::Active]);
        $claim = $this->createClaim($item, $claimant, ['status' => ClaimStatus::Pending]);

        $this->actingAs($owner)->patch(route('claims.reject', $claim));

        $this->assertSame(1, $claimant->notifications()->count());
        $notification = $claimant->notifications()->first();
        $this->assertNotNull($notification);
        $this->assertSame(ClaimStatusChanged::class, $notification->type);
        $this->assertSame('rejected', $notification->data['status']);
        $this->assertSame($claim->id, $notification->data['claim_id']);
        $this->assertSame($item->id, $notification->data['item_id']);
        $this->assertSame($item->title, $notification->data['item_title']);
    }

    public function test_auto_rejected_claimants_are_notified(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant1 = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant2 = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant3 = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);

        $claim1 = $this->createClaim($item, $claimant1, ['status' => ClaimStatus::Pending]);
        $claim2 = $this->createClaim($item, $claimant2, ['status' => ClaimStatus::Pending]);
        $claim3 = $this->createClaim($item, $claimant3, ['status' => ClaimStatus::Pending]);

        $this->actingAs($owner)->patch(route('claims.approve', $claim1));

        $this->assertSame(1, $claimant2->notifications()->count());
        $notification2 = $claimant2->notifications()->first();
        $this->assertSame(ClaimStatusChanged::class, $notification2->type);
        $this->assertSame('rejected', $notification2->data['status']);

        $this->assertSame(1, $claimant3->notifications()->count());
        $notification3 = $claimant3->notifications()->first();
        $this->assertSame(ClaimStatusChanged::class, $notification3->type);
        $this->assertSame('rejected', $notification3->data['status']);

        $this->assertSame(0, $owner->notifications()->count());
    }

    public function test_admin_who_is_not_owner_cannot_approve_or_reject_claim(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $claim = $this->createClaim($item, $claimant, ['status' => ClaimStatus::Pending]);

        $this->actingAs($admin)->patch(route('claims.approve', $claim))->assertForbidden();
        $this->assertSame(ClaimStatus::Pending, $claim->fresh()->status);

        $this->actingAs($admin)->patch(route('claims.reject', $claim))->assertForbidden();
        $this->assertSame(ClaimStatus::Pending, $claim->fresh()->status);
    }
}
