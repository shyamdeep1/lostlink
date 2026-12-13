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
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class WithdrawClaimTest extends TestCase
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

    public function test_claimant_can_withdraw_pending_claim(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $claim = $this->createClaim($item, $claimant, ['status' => ClaimStatus::Pending]);

        $response = $this->actingAs($claimant)->delete(route('claims.withdraw', $claim));

        $response->assertRedirect(route('claims.mine'));
        $response->assertSessionHas('status', 'Claim withdrawn.');
        $this->assertModelMissing($claim);
    }

    public function test_other_user_cannot_withdraw_a_claim(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $otherUser = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $claim = $this->createClaim($item, $claimant, ['status' => ClaimStatus::Pending]);

        $response = $this->actingAs($otherUser)->delete(route('claims.withdraw', $claim));

        $response->assertForbidden();
        $this->assertModelExists($claim);
    }

    public function test_item_owner_cannot_withdraw_the_claimants_claim(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $claim = $this->createClaim($item, $claimant, ['status' => ClaimStatus::Pending]);

        $response = $this->actingAs($owner)->delete(route('claims.withdraw', $claim));

        $response->assertForbidden();
        $this->assertModelExists($claim);
    }

    public function test_admin_cannot_withdraw_a_claim(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $claim = $this->createClaim($item, $claimant, ['status' => ClaimStatus::Pending]);

        $response = $this->actingAs($admin)->delete(route('claims.withdraw', $claim));

        $response->assertForbidden();
        $this->assertModelExists($claim);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $claim = $this->createClaim($item, $claimant, ['status' => ClaimStatus::Pending]);

        $response = $this->delete(route('claims.withdraw', $claim));

        $response->assertRedirect(route('login'));
        $this->assertModelExists($claim);
    }

    public function test_approved_or_rejected_claims_cannot_be_withdrawn(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item1 = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $item2 = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);

        $approvedClaim = $this->createClaim($item1, $claimant, ['status' => ClaimStatus::Approved]);
        $rejectedClaim = $this->createClaim($item2, $claimant, ['status' => ClaimStatus::Rejected]);

        $responseApproved = $this->actingAs($claimant)->delete(route('claims.withdraw', $approvedClaim));
        $responseApproved->assertForbidden();
        $this->assertModelExists($approvedClaim);

        $responseRejected = $this->actingAs($claimant)->delete(route('claims.withdraw', $rejectedClaim));
        $responseRejected->assertForbidden();
        $this->assertModelExists($rejectedClaim);
    }

    public function test_inactive_user_cannot_withdraw(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $inactiveClaimant = User::factory()->create(['role' => UserRole::User, 'is_active' => false]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $claim = $this->createClaim($item, $inactiveClaimant, ['status' => ClaimStatus::Pending]);

        $response = $this->actingAs($inactiveClaimant)->delete(route('claims.withdraw', $claim));

        $response->assertRedirect(route('account.disabled'));
        $this->assertModelExists($claim);
    }

    public function test_claimant_can_send_a_new_claim_after_withdrawing(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $claim = $this->createClaim($item, $claimant, ['status' => ClaimStatus::Pending]);

        $withdrawResponse = $this->actingAs($claimant)->delete(route('claims.withdraw', $claim));
        $withdrawResponse->assertRedirect(route('claims.mine'));
        $this->assertModelMissing($claim);

        $storeResponse = $this->actingAs($claimant)->post(route('claims.store', $item), [
            'message' => 'This is my newly submitted replacement claim.',
        ]);

        $storeResponse->assertRedirect(route('items.show', $item));
        $this->assertDatabaseHas('claims', [
            'item_id' => $item->id,
            'claimant_id' => $claimant->id,
            'status' => ClaimStatus::Pending->value,
            'message' => 'This is my newly submitted replacement claim.',
        ]);
        $this->assertSame(1, $item->claims()->where('claimant_id', $claimant->id)->count());
    }

    public function test_pending_claim_still_blocks_a_duplicate(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $claim = $this->createClaim($item, $claimant, ['status' => ClaimStatus::Pending]);

        $duplicateResponse = $this->actingAs($claimant)->post(route('claims.store', $item), [
            'message' => 'Attempting to send a second duplicate claim.',
        ]);

        $duplicateResponse->assertRedirect(route('items.show', $item));
        $duplicateResponse->assertSessionHasErrors(['message' => 'You have already sent a claim for this report.']);
        $this->assertSame(1, $item->claims()->where('claimant_id', $claimant->id)->count());

        $withdrawResponse = $this->actingAs($claimant)->delete(route('claims.withdraw', $claim));
        $withdrawResponse->assertRedirect(route('claims.mine'));
        $this->assertModelMissing($claim);

        $newClaimResponse = $this->actingAs($claimant)->post(route('claims.store', $item), [
            'message' => 'New claim sent successfully after withdrawal.',
        ]);

        $newClaimResponse->assertRedirect(route('items.show', $item));
        $newClaimResponse->assertSessionHasNoErrors();
        $this->assertSame(1, $item->claims()->where('claimant_id', $claimant->id)->count());
    }

    public function test_withdrawn_claim_disappears_from_the_owner_block(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $claim = $this->createClaim($item, $claimant, [
            'message' => 'Original distinct message that will be withdrawn.',
            'status' => ClaimStatus::Pending,
        ]);

        $withdrawResponse = $this->actingAs($claimant)->delete(route('claims.withdraw', $claim));
        $withdrawResponse->assertRedirect(route('claims.mine'));
        $this->assertModelMissing($claim);

        $ownerResponse = $this->actingAs($owner)->get(route('items.show', $item));
        $ownerResponse->assertOk();
        $ownerResponse->assertDontSee('Original distinct message that will be withdrawn.');
        $ownerResponse->assertSee('No claims yet.');
    }

    public function test_my_claims_shows_withdraw_only_for_pending(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();

        $item1 = $this->createItem($owner, $category, ['title' => 'Pending Item', 'status' => ItemStatus::Active]);
        $item2 = $this->createItem($owner, $category, ['title' => 'Approved Item', 'status' => ItemStatus::Active]);
        $item3 = $this->createItem($owner, $category, ['title' => 'Rejected Item', 'status' => ItemStatus::Active]);

        $pendingClaim = $this->createClaim($item1, $claimant, [
            'message' => 'Pending claim message waiting decision.',
            'status' => ClaimStatus::Pending,
        ]);
        $approvedClaim = $this->createClaim($item2, $claimant, [
            'message' => 'Approved claim message on item 2.',
            'status' => ClaimStatus::Approved,
        ]);
        $rejectedClaim = $this->createClaim($item3, $claimant, [
            'message' => 'Rejected claim message on item 3.',
            'status' => ClaimStatus::Rejected,
        ]);

        $response = $this->actingAs($claimant)->get(route('claims.mine'));
        $response->assertOk();
        $response->assertSee(route('claims.withdraw', $pendingClaim), false);
        $response->assertDontSee(route('claims.withdraw', $approvedClaim), false);
        $response->assertDontSee(route('claims.withdraw', $rejectedClaim), false);

        $deleteResponse = $this->actingAs($claimant)->delete(route('claims.withdraw', $pendingClaim));
        $deleteResponse->assertRedirect(route('claims.mine'));

        $pageResponse = $this->actingAs($claimant)->get(route('claims.mine'));
        $pageResponse->assertOk();
        $pageResponse->assertSee('Claim withdrawn.');
        $pageResponse->assertDontSee('Pending claim message waiting decision.');
    }

    public function test_withdraw_route_is_rate_limited(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $unauthorizedUser = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $claim = $this->createClaim($item, $claimant, ['status' => ClaimStatus::Pending]);

        for ($i = 0; $i < 20; $i++) {
            $response = $this->actingAs($unauthorizedUser)->delete(route('claims.withdraw', $claim));
            $this->assertNotEquals(429, $response->getStatusCode(), "Request {$i} should not be rate limited.");
            $response->assertForbidden();
        }

        $tooManyRequestsResponse = $this->actingAs($unauthorizedUser)->delete(route('claims.withdraw', $claim));
        $tooManyRequestsResponse->assertStatus(429);
        $this->assertModelExists($claim);
    }
}
