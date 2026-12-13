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

final class MyClaimsTest extends TestCase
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

    public function test_guest_is_redirected_to_login_from_my_claims(): void
    {
        $response = $this->get(route('claims.mine'));

        $response->assertRedirect(route('login'));
    }

    public function test_user_sees_only_their_own_claims(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimantA = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimantB = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category);

        $claimA = $this->createClaim($item, $claimantA, ['message' => 'Claimant A message unique content']);
        $claimB = $this->createClaim($item, $claimantB, ['message' => 'Claimant B message unique content']);

        $response = $this->actingAs($claimantA)->get(route('claims.mine'));

        $response->assertOk();
        $response->assertSee($claimA->message);
        $response->assertDontSee($claimB->message);
    }

    public function test_empty_state_is_shown_when_user_has_no_claims(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);

        $response = $this->actingAs($user)->get(route('claims.mine'));

        $response->assertOk();
        $response->assertSee('You have not sent any claims yet.');
    }

    public function test_each_status_shows_its_note(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();

        $item1 = $this->createItem($owner, $category, ['title' => 'Item 1 Pending Report']);
        $item2 = $this->createItem($owner, $category, ['title' => 'Item 2 Approved Report']);
        $item3 = $this->createItem($owner, $category, ['title' => 'Item 3 Rejected Report']);

        $this->createClaim($item1, $claimant, ['status' => ClaimStatus::Pending]);
        $this->createClaim($item2, $claimant, ['status' => ClaimStatus::Approved]);
        $this->createClaim($item3, $claimant, ['status' => ClaimStatus::Rejected]);

        $response = $this->actingAs($claimant)->get(route('claims.mine'));

        $response->assertOk();
        $response->assertSee('Waiting for the owner to decide.');
        $response->assertSee('Approved. The report is marked as resolved.');
        $response->assertSee('The owner did not accept this claim.');
    }

    public function test_item_title_links_to_the_item_page(): void
    {
        $owner = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $claimant = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, ['title' => 'Special Vintage Camera']);

        $this->createClaim($item, $claimant);

        $response = $this->actingAs($claimant)->get(route('claims.mine'));

        $response->assertOk();
        $response->assertSee(route('items.show', $item));
        $response->assertSee('Special Vintage Camera');
    }

    public function test_owner_email_is_never_shown(): void
    {
        $owner = User::factory()->create([
            'email' => 'private-owner-email@lostlink.test',
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $claimant = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category);

        $this->createClaim($item, $claimant);

        $response = $this->actingAs($claimant)->get(route('claims.mine'));

        $response->assertOk();
        $response->assertDontSee($owner->email);
    }

    public function test_inactive_user_cannot_open_my_claims(): void
    {
        $inactiveUser = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => false,
        ]);

        $response = $this->actingAs($inactiveUser)->get(route('claims.mine'));

        $response->assertRedirect(route('account.disabled'));
    }

    public function test_navbar_shows_my_claims_link_for_a_signed_in_user(): void
    {
        $guestResponse = $this->get(route('items.index'));
        $guestResponse->assertOk();
        $guestResponse->assertDontSee('My claims');
        $guestResponse->assertDontSee(route('claims.mine'), false);

        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);

        $userResponse = $this->actingAs($user)->get(route('claims.mine'));
        $userResponse->assertOk();
        $userResponse->assertSee('My claims');
        $userResponse->assertSee(route('claims.mine'));
    }
}
