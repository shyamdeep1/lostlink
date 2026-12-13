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

final class ContactRevealTest extends TestCase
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

    public function test_owner_sees_claimant_email_for_approved_claim(): void
    {
        $owner = User::factory()->create([
            'email' => 'owner.secret@example.test',
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $claimant = User::factory()->create([
            'email' => 'claimant.secret@example.test',
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $this->createClaim($item, $claimant, ['status' => ClaimStatus::Approved]);

        $response = $this->actingAs($owner)->get(route('items.show', $item));

        $response->assertOk();
        $response->assertSee('Contact:');
        $response->assertSee('claimant.secret@example.test');
        $response->assertSee('mailto:claimant.secret@example.test', false);
    }

    public function test_owner_does_not_see_claimant_email_for_pending_claim(): void
    {
        $owner = User::factory()->create([
            'email' => 'owner.secret@example.test',
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $claimant = User::factory()->create([
            'email' => 'claimant.secret@example.test',
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $this->createClaim($item, $claimant, ['status' => ClaimStatus::Pending]);

        $response = $this->actingAs($owner)->get(route('items.show', $item));

        $response->assertOk();
        $response->assertDontSee('Contact:');
        $response->assertDontSee('claimant.secret@example.test', false);
    }

    public function test_owner_does_not_see_claimant_email_for_rejected_claim(): void
    {
        $owner = User::factory()->create([
            'email' => 'owner.secret@example.test',
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $claimant = User::factory()->create([
            'email' => 'claimant.secret@example.test',
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $this->createClaim($item, $claimant, ['status' => ClaimStatus::Rejected]);

        $response = $this->actingAs($owner)->get(route('items.show', $item));

        $response->assertOk();
        $response->assertDontSee('Contact:');
        $response->assertDontSee('claimant.secret@example.test', false);
    }

    public function test_claimant_sees_owner_name_and_email_for_approved_claim(): void
    {
        $owner = User::factory()->create([
            'name' => 'Owner Alice',
            'email' => 'owner.secret@example.test',
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $claimant = User::factory()->create([
            'email' => 'claimant.secret@example.test',
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $this->createClaim($item, $claimant, ['status' => ClaimStatus::Approved]);

        $response = $this->actingAs($claimant)->get(route('claims.mine'));

        $response->assertOk();
        $response->assertSee('Item owner:');
        $response->assertSee('Owner Alice');
        $response->assertSee('owner.secret@example.test');
        $response->assertSee('mailto:owner.secret@example.test', false);
    }

    public function test_claimant_does_not_see_owner_email_for_pending_claim(): void
    {
        $owner = User::factory()->create([
            'email' => 'owner.secret@example.test',
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $claimant = User::factory()->create([
            'email' => 'claimant.secret@example.test',
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $this->createClaim($item, $claimant, ['status' => ClaimStatus::Pending]);

        $response = $this->actingAs($claimant)->get(route('claims.mine'));

        $response->assertOk();
        $response->assertDontSee('Item owner:');
        $response->assertDontSee('owner.secret@example.test', false);
    }

    public function test_claimant_does_not_see_owner_email_for_rejected_claim(): void
    {
        $owner = User::factory()->create([
            'email' => 'owner.secret@example.test',
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $claimant = User::factory()->create([
            'email' => 'claimant.secret@example.test',
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $this->createClaim($item, $claimant, ['status' => ClaimStatus::Rejected]);

        $response = $this->actingAs($claimant)->get(route('claims.mine'));

        $response->assertOk();
        $response->assertDontSee('Item owner:');
        $response->assertDontSee('owner.secret@example.test', false);
    }

    public function test_other_user_does_not_see_emails_on_an_item_with_an_approved_claim(): void
    {
        $owner = User::factory()->create([
            'email' => 'owner.secret@example.test',
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $claimant = User::factory()->create([
            'email' => 'claimant.secret@example.test',
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $otherUser = User::factory()->create([
            'email' => 'other.secret@example.test',
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $this->createClaim($item, $claimant, ['status' => ClaimStatus::Approved]);

        $response = $this->actingAs($otherUser)->get(route('items.show', $item));

        $response->assertOk();
        $response->assertDontSee('Contact:');
        $response->assertDontSee('claimant.secret@example.test', false);
        $response->assertDontSee('owner.secret@example.test', false);
    }

    public function test_guest_does_not_see_emails_on_an_item_with_an_approved_claim(): void
    {
        $owner = User::factory()->create([
            'email' => 'owner.secret@example.test',
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $claimant = User::factory()->create([
            'email' => 'claimant.secret@example.test',
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $this->createClaim($item, $claimant, ['status' => ClaimStatus::Approved]);

        $response = $this->get(route('items.show', $item));

        $response->assertOk();
        $response->assertDontSee('Contact:');
        $response->assertDontSee('claimant.secret@example.test', false);
        $response->assertDontSee('owner.secret@example.test', false);
    }

    public function test_rejected_claimant_does_not_see_the_approved_claimants_email(): void
    {
        $owner = User::factory()->create([
            'email' => 'owner.secret@example.test',
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $claimantA = User::factory()->create([
            'email' => 'claimant.a@example.test',
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $claimantB = User::factory()->create([
            'email' => 'claimant.b@example.test',
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $this->createClaim($item, $claimantA, ['status' => ClaimStatus::Approved]);
        $this->createClaim($item, $claimantB, ['status' => ClaimStatus::Rejected]);

        $itemResponse = $this->actingAs($claimantB)->get(route('items.show', $item));
        $itemResponse->assertOk();
        $itemResponse->assertDontSee('claimant.a@example.test', false);
        $itemResponse->assertDontSee('owner.secret@example.test', false);

        $mineResponse = $this->actingAs($claimantB)->get(route('claims.mine'));
        $mineResponse->assertOk();
        $mineResponse->assertDontSee('claimant.a@example.test', false);
        $mineResponse->assertDontSee('owner.secret@example.test', false);
    }

    public function test_user_with_no_claims_sees_no_emails_on_my_claims(): void
    {
        $owner = User::factory()->create([
            'email' => 'owner.secret@example.test',
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $claimant = User::factory()->create([
            'email' => 'claimant.secret@example.test',
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $userWithoutClaims = User::factory()->create([
            'email' => 'innocent.user@example.test',
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $this->createClaim($item, $claimant, ['status' => ClaimStatus::Approved]);

        $response = $this->actingAs($userWithoutClaims)->get(route('claims.mine'));

        $response->assertOk();
        $response->assertDontSee('owner.secret@example.test', false);
        $response->assertDontSee('claimant.secret@example.test', false);
    }

    public function test_full_flow_approval_reveals_contact_to_both_sides_only(): void
    {
        $owner = User::factory()->create([
            'email' => 'owner.secret@example.test',
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $claimantA = User::factory()->create([
            'email' => 'claimant.a@example.test',
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $claimantB = User::factory()->create([
            'email' => 'claimant.b@example.test',
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['status' => ItemStatus::Active]);
        $claimA = $this->createClaim($item, $claimantA, ['status' => ClaimStatus::Pending]);
        $this->createClaim($item, $claimantB, ['status' => ClaimStatus::Pending]);

        $approveResponse = $this->actingAs($owner)->patch(route('claims.approve', $claimA));
        $approveResponse->assertRedirect(route('items.show', $item));

        $ownerPage = $this->actingAs($owner)->get(route('items.show', $item));
        $ownerPage->assertOk();
        $ownerPage->assertSee('Contact:');
        $ownerPage->assertSee('mailto:'.$claimantA->email, false);
        $ownerPage->assertDontSee($claimantB->email, false);

        $claimantAPage = $this->actingAs($claimantA)->get(route('claims.mine'));
        $claimantAPage->assertOk();
        $claimantAPage->assertSee('Item owner:');
        $claimantAPage->assertSee('mailto:'.$owner->email, false);

        $claimantBPage = $this->actingAs($claimantB)->get(route('claims.mine'));
        $claimantBPage->assertOk();
        $claimantBPage->assertDontSee('Item owner:');
        $claimantBPage->assertDontSee($owner->email, false);
    }
}
