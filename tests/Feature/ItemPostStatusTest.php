<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ItemStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ItemPostStatusTest extends TestCase
{
    use RefreshDatabase;

    private function createCategory(string $name = 'Electronics'): Category
    {
        return Category::create([
            'name' => $name,
            'icon' => 'box',
        ]);
    }

    public function test_posts_go_live_immediately_by_default(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $category = $this->createCategory('Personal item');

        $response = $this->actingAs($user)->post(route('items.store.lost'), [
            'title' => 'Lost Leather Wallet',
            'category_id' => $category->id,
            'description' => 'Black leather wallet with cards and cash.',
            'location' => 'Central Library',
            'date_occurred' => Carbon::today()->toDateString(),
        ]);

        $item = Item::first();
        $this->assertNotNull($item);
        $this->assertSame(ItemStatus::Active, $item->status);

        $response->assertRedirect(route('items.show', $item));

        $indexResponse = $this->get(route('items.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('Lost Leather Wallet');
    }

    public function test_posts_wait_for_approval_when_the_config_says_pending(): void
    {
        config(['lostlink.item_default_status' => 'pending']);

        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $category = $this->createCategory('Technology');

        $response = $this->actingAs($user)->post(route('items.store.found'), [
            'title' => 'Found Blue Umbrella',
            'category_id' => $category->id,
            'description' => 'Blue folding umbrella left on seat.',
            'location' => 'Subway Station',
            'date_occurred' => Carbon::today()->toDateString(),
        ]);

        $item = Item::first();
        $this->assertNotNull($item);
        $this->assertSame(ItemStatus::Pending, $item->status);

        $indexResponse = $this->get(route('items.index'));
        $indexResponse->assertOk();
        $indexResponse->assertDontSee('Found Blue Umbrella');
    }

    public function test_a_wrong_config_value_falls_back_to_pending(): void
    {
        config(['lostlink.item_default_status' => 'nonsense']);

        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);
        $category = $this->createCategory('Accessories');

        $this->actingAs($user)->post(route('items.store.lost'), [
            'title' => 'Lost Silver Watch',
            'category_id' => $category->id,
            'description' => 'Silver wristwatch with metal band.',
            'location' => 'City Park',
            'date_occurred' => Carbon::today()->toDateString(),
        ]);

        $item = Item::first();
        $this->assertNotNull($item);
        $this->assertSame(ItemStatus::Pending, $item->status);
    }
}
