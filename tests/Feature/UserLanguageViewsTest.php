<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ClaimStatus;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class UserLanguageViewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_in_pages_render_in_gujarati_and_hindi(): void
    {
        $category = Category::create([
            'name' => 'Keys',
            'icon' => 'key',
        ]);

        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $otherUser = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $item = $user->items()->create([
            'category_id' => $category->id,
            'type' => ItemType::Lost,
            'title' => 'Test User Item',
            'description' => 'A valid item description.',
            'location' => 'Central City',
            'date_occurred' => Carbon::today(),
            'status' => ItemStatus::Active,
        ]);

        $otherItem = $otherUser->items()->create([
            'category_id' => $category->id,
            'type' => ItemType::Lost,
            'title' => 'Other User Item',
            'description' => 'A valid item description.',
            'location' => 'Town Square',
            'date_occurred' => Carbon::today(),
            'status' => ItemStatus::Active,
        ]);

        $otherItem->claims()->create([
            'claimant_id' => $user->id,
            'message' => 'A claim message of valid length.',
            'status' => ClaimStatus::Pending,
        ]);

        $pageKeys = [
            route('dashboard') => 'messages.dashboard.callout_title',
            route('my-posts') => 'messages.my_posts.heading_copy',
            route('profile.show') => 'messages.profile.about_title',
            route('profile.edit') => 'messages.edit_profile.details_title',
            route('claims.mine') => 'messages.claims_mine.heading_copy',
        ];

        foreach (['gu', 'hi'] as $locale) {
            foreach ($pageKeys as $url => $key) {
                $response = $this->actingAs($user)
                    ->withSession(['locale' => $locale])
                    ->get($url);

                $response->assertOk();
                $response->assertSee(trans($key, [], $locale));
            }
        }
    }

    public function test_the_saved_language_is_used_after_login(): void
    {
        $user = User::factory()->create([
            'name' => 'Gujarati User',
            'language' => 'gu',
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('lang="gu"', false);
        $response->assertSee(trans('messages.dashboard.callout_title', [], 'gu'));
    }
}
