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

final class ClaimFlowTest extends TestCase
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

    public function test_guest_is_redirected_to_login(): void
    {
        $owner = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category);

        $response = $this->post(route('claims.store', $item), [
            'message' => 'This is my lost item that was dropped yesterday.',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertDatabaseCount('claims', 0);
    }

    public function test_active_user_can_send_a_claim(): void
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

        $claimMessage = 'I lost this item yesterday near platform 2.';

        $response = $this->actingAs($claimant)->post(route('claims.store', $item), [
            'message' => $claimMessage,
        ]);

        $response->assertRedirect(route('items.show', $item));
        $response->assertSessionHas('status');

        $this->assertDatabaseCount('claims', 1);
        $this->assertDatabaseHas('claims', [
            'item_id' => $item->id,
            'claimant_id' => $claimant->id,
            'message' => $claimMessage,
            'status' => ClaimStatus::Pending->value,
        ]);
    }

    public function test_owner_cannot_claim_own_report(): void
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

        $response->assertRedirect(route('items.show', $item));
        $response->assertSessionHasErrors([
            'message' => 'You cannot claim your own report.',
        ]);
        $this->assertDatabaseCount('claims', 0);
    }

    public function test_cannot_claim_a_report_that_is_not_active(): void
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
        $item = $this->createItem($owner, $category, [
            'status' => ItemStatus::Resolved,
        ]);

        $response = $this->actingAs($claimant)->post(route('claims.store', $item), [
            'message' => 'I would like to claim this resolved report.',
        ]);

        $response->assertRedirect(route('items.show', $item));
        $response->assertSessionHasErrors([
            'message' => 'This report is no longer open for claims.',
        ]);
        $this->assertDatabaseCount('claims', 0);
    }

    public function test_cannot_send_a_second_claim_for_the_same_report(): void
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

        $firstResponse = $this->actingAs($claimant)->post(route('claims.store', $item), [
            'message' => 'This is the first valid claim message.',
        ]);
        $firstResponse->assertRedirect(route('items.show', $item));
        $firstResponse->assertSessionHas('status');
        $this->assertDatabaseCount('claims', 1);

        $secondResponse = $this->actingAs($claimant)->post(route('claims.store', $item), [
            'message' => 'This is a second attempt to claim the item.',
        ]);
        $secondResponse->assertRedirect(route('items.show', $item));
        $secondResponse->assertSessionHasErrors([
            'message' => 'You have already sent a claim for this report.',
        ]);
        $this->assertDatabaseCount('claims', 1);
    }

    public function test_message_must_be_at_least_10_characters(): void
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

        $response = $this->actingAs($claimant)->post(route('claims.store', $item), [
            'message' => 'short',
        ]);

        $response->assertSessionHasErrors('message');
        $this->assertDatabaseCount('claims', 0);
    }

    public function test_disabled_user_is_sent_to_the_disabled_page(): void
    {
        $owner = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $disabledUser = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => false,
        ]);
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category);

        $response = $this->actingAs($disabledUser)->post(route('claims.store', $item), [
            'message' => 'Attempting to send a claim with an inactive account.',
        ]);

        $response->assertRedirect(route('account.disabled'));
        $this->assertDatabaseCount('claims', 0);
    }
}
