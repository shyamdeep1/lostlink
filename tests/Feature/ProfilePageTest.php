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

final class ProfilePageTest extends TestCase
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

    public function test_guest_is_redirected_from_the_profile_pages(): void
    {
        $this->get(route('profile.show'))->assertRedirect(route('login'));
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
    }

    public function test_profile_shows_the_real_details(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
            'name' => 'Demo Person',
            'email' => 'demo.person@example.test',
            'area' => 'Riverside district',
        ]);

        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('<em>Person.</em>', false)
            ->assertSee('demo.person@example.test')
            ->assertSee('Riverside district')
            ->assertDontSee('Jane Smith');
    }

    public function test_profile_shows_a_placeholder_when_no_area_is_set(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
            'area' => null,
        ]);

        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Not added yet');
    }

    public function test_profile_counts_are_my_own(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $otherUser = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);

        $this->createItem($user, ['status' => ItemStatus::Active]);
        $this->createItem($user, ['status' => ItemStatus::Resolved]);

        $otherItem1 = $this->createItem($otherUser, ['status' => ItemStatus::Active]);
        $this->createItem($otherUser, ['status' => ItemStatus::Active]);
        $this->createItem($otherUser, ['status' => ItemStatus::Active]);

        $otherItem1->claims()->create([
            'claimant_id' => $user->id,
            'message' => 'A message of enough length',
            'status' => ClaimStatus::Pending,
        ]);

        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertViewHas('reportsCount', 2)
            ->assertViewHas('returnedCount', 1)
            ->assertViewHas('claimsSentCount', 1);
    }

    public function test_profile_shows_the_photo_when_one_is_set(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
            'avatar' => 'avatars/me.jpg',
        ]);

        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('storage/avatars/me.jpg', false);
    }

    public function test_edit_page_shows_the_saved_values(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
            'area' => 'Cafe corner',
            'language' => 'hi',
        ]);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('value="Cafe corner"', false)
            ->assertViewHas('user', fn ($user): bool => $user->language === 'hi');
    }
}
