<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Js;
use Tests\TestCase;

final class AdminLocalizationTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(string $language = 'en'): User
    {
        return User::factory()->create([
            'role' => UserRole::Admin,
            'is_active' => true,
            'language' => $language,
        ]);
    }

    private function makeItem(User $owner, ItemStatus $status = ItemStatus::Pending): Item
    {
        $category = Category::firstOrCreate(['name' => 'Keys'], ['icon' => 'key']);

        return $owner->items()->create([
            'category_id' => $category->id,
            'type' => ItemType::Lost,
            'title' => 'Silver Keychain',
            'description' => 'Lost near the north gate entrance.',
            'location' => 'North Gate',
            'date_occurred' => Carbon::yesterday()->toDateString(),
            'status' => $status,
        ]);
    }

    public function test_admin_dashboard_renders_in_en_gu_and_hi(): void
    {
        $admin = $this->makeAdmin();
        $member = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $this->makeItem($member, ItemStatus::Pending);

        foreach (['en', 'gu', 'hi'] as $locale) {
            $response = $this->actingAs($admin)
                ->withSession(['locale' => $locale])
                ->get(route('admin.dashboard'));

            $response->assertOk();
            $response->assertSee(trans('messages.admin.administration_kicker', [], $locale));
            $response->assertSee(trans('messages.admin.joined_lostlink', [], $locale));
            $response->assertSee(trans('messages.admin.posted_lost_item', [], $locale));
            $response->assertSee(trans('messages.status.lost', [], $locale));
        }
    }

    public function test_admin_posts_page_and_confirm_render_in_en_gu_and_hi(): void
    {
        $admin = $this->makeAdmin();
        $member = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $this->makeItem($member, ItemStatus::Pending);

        foreach (['en', 'gu', 'hi'] as $locale) {
            $response = $this->actingAs($admin)
                ->withSession(['locale' => $locale])
                ->get(route('admin.posts.index'));

            $response->assertOk();
            $response->assertSee(trans('messages.admin.posts_subtitle', [], $locale));
            $response->assertSee(Js::from(trans('messages.confirm.remove_post', [], $locale))->toHtml(), false);
        }
    }

    public function test_admin_post_moderation_flash_messages_follow_locale(): void
    {
        $admin = $this->makeAdmin();
        $member = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $pendingItem = $this->makeItem($member, ItemStatus::Pending);
        $liveItem = $this->makeItem($member, ItemStatus::Active);

        $this->actingAs($admin)
            ->withSession(['locale' => 'gu'])
            ->patch(route('admin.posts.approve', $pendingItem))
            ->assertSessionHas('status', trans('messages.flash.admin_post_approved', ['title' => $pendingItem->title], 'gu'));

        $this->actingAs($admin)
            ->withSession(['locale' => 'hi'])
            ->patch(route('admin.posts.reject', $liveItem))
            ->assertSessionHas('status', trans('messages.flash.admin_post_rejected', ['title' => $liveItem->title], 'hi'));
    }

    public function test_admin_users_page_dates_and_confirm_render_in_en_gu_and_hi(): void
    {
        $admin = $this->makeAdmin();
        $member = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
            'created_at' => Carbon::create(2026, 1, 15, 10, 0, 0),
        ]);

        foreach (['en', 'gu', 'hi'] as $locale) {
            $response = $this->actingAs($admin)
                ->withSession(['locale' => $locale])
                ->get(route('admin.users.index'));

            $response->assertOk();
            $response->assertSee(trans('messages.admin.users_panel_title', [], $locale));
            $response->assertSee($member->created_at->copy()->locale($locale)->translatedFormat('M d, Y'));
            $response->assertSee(Js::from(trans('messages.confirm.disable_member', [], $locale))->toHtml(), false);
        }
    }

    public function test_admin_user_toggle_flash_messages_follow_locale(): void
    {
        $admin = $this->makeAdmin();
        $member = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);

        $this->actingAs($admin)
            ->withSession(['locale' => 'gu'])
            ->patch(route('admin.users.toggle-status', $member))
            ->assertSessionHas('status', trans('messages.flash.admin_user_disabled', ['name' => $member->name], 'gu'));

        $this->actingAs($admin)
            ->withSession(['locale' => 'hi'])
            ->patch(route('admin.users.toggle-status', $member))
            ->assertSessionHas('status', trans('messages.flash.admin_user_enabled', ['name' => $member->name], 'hi'));
    }
}
