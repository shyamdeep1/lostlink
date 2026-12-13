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

final class ItemClaimsBlockTest extends TestCase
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

    public function test_owner_sees_claims_block_with_pending_claim(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create(['name' => 'Alice Claimant', 'role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $claim = $this->createClaim($item, $claimant, [
            'message' => 'I lost this blue backpack near the stairs.',
            'status' => ClaimStatus::Pending,
        ]);

        $response = $this->actingAs($owner)->get(route('items.show', $item));

        $response->assertOk();
        $response->assertSee('Claims for this report');
        $response->assertSee('Alice Claimant');
        $response->assertSee('I lost this blue backpack near the stairs.');
        $response->assertSee('Pending');
        $response->assertSee('Approve');
        $response->assertSee('Reject');
        $response->assertSee(route('claims.approve', $claim), false);
        $response->assertSee(route('claims.reject', $claim), false);
    }

    public function test_owner_sees_empty_state_when_no_claims(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);

        $response = $this->actingAs($owner)->get(route('items.show', $item));

        $response->assertOk();
        $response->assertSee('Claims for this report');
        $response->assertSee('No claims yet.');
    }

    public function test_other_user_does_not_see_claims_block(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create(['name' => 'Alice Claimant', 'role' => UserRole::User, 'is_active' => true]);
        $otherUser = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $this->createClaim($item, $claimant, [
            'message' => 'Unique secret claim message from Alice.',
            'status' => ClaimStatus::Pending,
        ]);

        $response = $this->actingAs($otherUser)->get(route('items.show', $item));

        $response->assertOk();
        $response->assertDontSee('Claims for this report');
        $response->assertDontSee('Alice Claimant');
        $response->assertDontSee('Unique secret claim message from Alice.');
    }

    public function test_guest_does_not_see_claims_block(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create(['name' => 'Alice Claimant', 'role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $this->createClaim($item, $claimant, [
            'message' => 'Unique secret claim message from Alice.',
            'status' => ClaimStatus::Pending,
        ]);

        $response = $this->get(route('items.show', $item));

        $response->assertOk();
        $response->assertDontSee('Claims for this report');
        $response->assertDontSee('Alice Claimant');
        $response->assertDontSee('Unique secret claim message from Alice.');
    }

    public function test_claimant_does_not_see_other_claims_in_the_block(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimantA = User::factory()->create(['name' => 'Claimant Alpha', 'role' => UserRole::User, 'is_active' => true]);
        $claimantB = User::factory()->create(['name' => 'Claimant Beta', 'role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);

        $this->createClaim($item, $claimantA, ['message' => 'Message from Alpha claimant.']);
        $this->createClaim($item, $claimantB, ['message' => 'Message from Beta claimant.']);

        $response = $this->actingAs($claimantA)->get(route('items.show', $item));

        $response->assertOk();
        $response->assertDontSee('Claims for this report');
        $response->assertDontSee('Claimant Beta');
        $response->assertDontSee('Message from Beta claimant.');
    }

    public function test_claimant_email_is_never_shown_to_the_owner(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create([
            'email' => 'private-claimant-hidden@lostlink.test',
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $this->createClaim($item, $claimant);

        $response = $this->actingAs($owner)->get(route('items.show', $item));

        $response->assertOk();
        $response->assertDontSee($claimant->email);
    }

    public function test_message_is_escaped(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $this->createClaim($item, $claimant, [
            'message' => '<script>alert(1)</script>',
        ]);

        $response = $this->actingAs($owner)->get(route('items.show', $item));

        $response->assertOk();
        $response->assertDontSee('<script>alert(1)</script>', false);
        $response->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_decided_claims_have_no_buttons(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant1 = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant2 = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);

        $approvedClaim = $this->createClaim($item, $claimant1, ['status' => ClaimStatus::Approved]);
        $rejectedClaim = $this->createClaim($item, $claimant2, ['status' => ClaimStatus::Rejected]);

        $response = $this->actingAs($owner)->get(route('items.show', $item));

        $response->assertOk();
        $response->assertSee('Approved');
        $response->assertSee('Rejected');
        $response->assertDontSee(route('claims.approve', $approvedClaim), false);
        $response->assertDontSee(route('claims.reject', $approvedClaim), false);
        $response->assertDontSee(route('claims.approve', $rejectedClaim), false);
        $response->assertDontSee(route('claims.reject', $rejectedClaim), false);
    }

    public function test_resolved_item_owner_sees_page_without_buttons(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $claim = $this->createClaim($item, $claimant, ['status' => ClaimStatus::Pending]);

        $patchResponse = $this->actingAs($owner)->patch(route('claims.approve', $claim));
        $patchResponse->assertRedirect(route('items.show', $item));

        $pageResponse = $this->actingAs($owner)->get(route('items.show', $item));
        $pageResponse->assertOk();
        $pageResponse->assertSee('Claims for this report');
        $pageResponse->assertSee('Approved');
        $pageResponse->assertDontSee('>Approve</button>', false);
        $pageResponse->assertDontSee('>Reject</button>', false);
        $pageResponse->assertDontSee(route('claims.approve', $claim), false);
        $pageResponse->assertDontSee(route('claims.reject', $claim), false);
    }

    public function test_approve_and_reject_routes_are_rate_limited(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $claim = $this->createClaim($item, $claimant, ['status' => ClaimStatus::Pending]);

        for ($i = 0; $i < 20; $i++) {
            $response = $this->actingAs($owner)->patch(route('claims.reject', $claim));
            $this->assertNotEquals(429, $response->getStatusCode(), "Request {$i} should not be rate limited.");
        }

        $tooManyRequestsResponse = $this->actingAs($owner)->patch(route('claims.reject', $claim));
        $tooManyRequestsResponse->assertStatus(429);
    }
}
