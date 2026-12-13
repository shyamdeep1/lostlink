<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ClaimStatus;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);
    }

    private function member(): User
    {
        return User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);
    }

    private function category(): Category
    {
        return Category::firstOrCreate(
            ['name' => 'General'],
            ['icon' => 'tag']
        );
    }

    private function createItem(User $user, array $overrides = []): Item
    {
        return $user->items()->create(array_merge([
            'category_id' => $this->category()->id,
            'type' => ItemType::Lost,
            'title' => 'Test Item',
            'description' => 'A test item description.',
            'location' => 'Main Street',
            'lat' => null,
            'lng' => null,
            'date_occurred' => today()->toDateString(),
            'status' => ItemStatus::Pending,
        ], $overrides));
    }

    public function test_only_admins_can_open_the_dashboard(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

        $user = $this->member();
        $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();

        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_dashboard_shows_real_numbers(): void
    {
        $admin = $this->admin();
        $userA = $this->member();
        $userB = $this->member();

        $item1 = $this->createItem($userA, ['status' => ItemStatus::Pending, 'created_at' => now()]);
        $item2 = $this->createItem($userA, ['status' => ItemStatus::Active, 'created_at' => now()]);
        $this->createItem($userA, ['status' => ItemStatus::Resolved, 'created_at' => now()]);

        $claim1 = $item1->claims()->create([
            'claimant_id' => $userB->id,
            'message' => 'Found this',
            'status' => ClaimStatus::Approved,
        ]);
        $claim1->update(['updated_at' => now()->startOfMonth()->addDay()]);

        $item2->claims()->create([
            'claimant_id' => $userB->id,
            'message' => 'Might be mine',
            'status' => ClaimStatus::Pending,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertViewHas('reportsToday', 3);
        $response->assertViewHas('connectionsMonth', 1);
        $response->assertViewHas('activeMembers', User::where('is_active', true)->count());
        $response->assertDontSee('1,284');
    }

    public function test_chart_has_seven_days_and_counts_todays_posts(): void
    {
        $admin = $this->admin();
        $user = $this->member();

        $this->createItem($user, ['created_at' => now()]);
        $this->createItem($user, ['created_at' => now()]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertViewHas('chart', fn ($chart): bool => count($chart) === 7
            && $chart[6]['count'] === 2
            && $chart[6]['height'] === 100
        );
    }

    public function test_queue_lists_pending_and_flagged_posts_only_and_the_sidebar_badge_is_real(): void
    {
        $admin = $this->admin();
        $user = $this->member();
        $reporter = $this->member();

        $this->createItem($user, [
            'title' => 'Pending Queue Post',
            'status' => ItemStatus::Pending,
        ]);

        $flagged = $this->createItem($user, [
            'title' => 'Flagged Queue Post',
            'status' => ItemStatus::Active,
        ]);
        $flagged->reports()->create([
            'reporter_id' => $reporter->id,
            'reason' => 'Suspicious post',
            'status' => ReportStatus::Open,
        ]);

        $this->createItem($user, [
            'title' => 'Clean Live Post',
            'status' => ItemStatus::Active,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Pending Queue Post');
        $response->assertSee('Flagged Queue Post');
        $response->assertDontSee('Clean Live Post');
        $response->assertViewHas('attentionCount', 2);
    }
}
