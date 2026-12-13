<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AdminPostsTest extends TestCase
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
            ['name' => 'Electronics'],
            ['icon' => 'device']
        );
    }

    private function createItem(User $user, array $overrides = []): Item
    {
        return $user->items()->create(array_merge([
            'category_id' => $this->category()->id,
            'type' => ItemType::Lost,
            'title' => 'Test Item',
            'description' => 'A detailed description of the test item.',
            'location' => 'Central Park',
            'lat' => null,
            'lng' => null,
            'date_occurred' => today()->toDateString(),
            'status' => ItemStatus::Pending,
        ], $overrides));
    }

    public function test_guest_and_normal_user_cannot_open_the_posts_page(): void
    {
        $this->get(route('admin.posts.index'))->assertRedirect(route('login'));

        $user = $this->member();
        $this->actingAs($user)->get(route('admin.posts.index'))->assertForbidden();
    }

    public function test_the_default_tab_is_pending(): void
    {
        $admin = $this->admin();
        $user = $this->member();
        $this->createItem($user, ['title' => 'Waiting Post', 'status' => ItemStatus::Pending]);
        $this->createItem($user, ['title' => 'Live Post', 'status' => ItemStatus::Active]);

        $response = $this->actingAs($admin)->get(route('admin.posts.index'));

        $response->assertOk();
        $response->assertSee('Waiting Post');
        $response->assertDontSee('Live Post');
    }

    public function test_flagged_tab_shows_live_posts_with_open_reports_and_the_reason(): void
    {
        $admin = $this->admin();
        $user = $this->member();
        $reporter = $this->member();

        $flaggedItem = $this->createItem($user, ['title' => 'Flagged Item', 'status' => ItemStatus::Active]);
        $flaggedItem->reports()->create([
            'reporter_id' => $reporter->id,
            'reason' => 'Looks like spam',
            'status' => ReportStatus::Open,
        ]);

        $dismissedItem = $this->createItem($user, ['title' => 'Dismissed Item', 'status' => ItemStatus::Active]);
        $dismissedItem->reports()->create([
            'reporter_id' => $reporter->id,
            'reason' => 'Old false flag',
            'status' => ReportStatus::Dismissed,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.posts.index', ['status' => 'flagged']));

        $response->assertOk();
        $response->assertSee('Flagged Item');
        $response->assertSee('Looks like spam');
        $response->assertDontSee('Dismissed Item');
    }

    public function test_approved_tab_excludes_flagged_posts(): void
    {
        $admin = $this->admin();
        $user = $this->member();
        $reporter = $this->member();

        $cleanItem = $this->createItem($user, ['title' => 'Clean Live Item', 'status' => ItemStatus::Active]);

        $flaggedItem = $this->createItem($user, ['title' => 'Flagged Live Item', 'status' => ItemStatus::Active]);
        $flaggedItem->reports()->create([
            'reporter_id' => $reporter->id,
            'reason' => 'Offensive content',
            'status' => ReportStatus::Open,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.posts.index', ['status' => 'approved']));

        $response->assertOk();
        $response->assertSee('Clean Live Item');
        $response->assertDontSee('Flagged Live Item');
    }

    public function test_rejected_tab_shows_rejected_posts_with_restore(): void
    {
        $admin = $this->admin();
        $user = $this->member();

        $this->createItem($user, ['title' => 'Rejected Item Title', 'status' => ItemStatus::Rejected]);

        $response = $this->actingAs($admin)->get(route('admin.posts.index', ['status' => 'rejected']));

        $response->assertOk();
        $response->assertSee('Rejected Item Title');
        $response->assertSee('Restore');
    }

    public function test_search_matches_title_location_or_owner_name_inside_the_tab(): void
    {
        $admin = $this->admin();
        $ownerA = User::factory()->create(['name' => 'Alice Wonder', 'role' => UserRole::User, 'is_active' => true]);
        $ownerB = User::factory()->create(['name' => 'Bob Builder', 'role' => UserRole::User, 'is_active' => true]);

        $this->createItem($ownerA, [
            'title' => 'Golden Necklace',
            'location' => 'Metropolis Station',
            'status' => ItemStatus::Active,
        ]);

        $this->createItem($ownerB, [
            'title' => 'Silver Watch',
            'location' => 'Gotham Square',
            'status' => ItemStatus::Active,
        ]);

        $resTitle = $this->actingAs($admin)->get(route('admin.posts.index', ['status' => 'approved', 'q' => 'Golden']));
        $resTitle->assertSee('Golden Necklace');
        $resTitle->assertDontSee('Silver Watch');

        $resLoc = $this->actingAs($admin)->get(route('admin.posts.index', ['status' => 'approved', 'q' => 'Gotham']));
        $resLoc->assertSee('Silver Watch');
        $resLoc->assertDontSee('Golden Necklace');

        $resOwner = $this->actingAs($admin)->get(route('admin.posts.index', ['status' => 'approved', 'q' => 'Alice']));
        $resOwner->assertSee('Golden Necklace');
        $resOwner->assertDontSee('Silver Watch');
    }

    public function test_approving_a_pending_post_makes_it_live(): void
    {
        $admin = $this->admin();
        $user = $this->member();
        $item = $this->createItem($user, ['title' => 'Pending Gadget', 'status' => ItemStatus::Pending]);

        $response = $this->actingAs($admin)
            ->from(route('admin.posts.index'))
            ->patch(route('admin.posts.approve', $item));

        $response->assertRedirect(route('admin.posts.index'));
        $response->assertSessionHas('status', '"Pending Gadget" is live on the public board.');
        $this->assertSame(ItemStatus::Active, $item->fresh()->status);
    }

    public function test_rejecting_a_post_removes_it_and_marks_open_reports_reviewed(): void
    {
        $admin = $this->admin();
        $user = $this->member();
        $reporter = $this->member();
        $item = $this->createItem($user, ['title' => 'Spam Post', 'status' => ItemStatus::Active]);
        $report = $item->reports()->create([
            'reporter_id' => $reporter->id,
            'reason' => 'Spam',
            'status' => ReportStatus::Open,
        ]);

        $response = $this->actingAs($admin)
            ->from(route('admin.posts.index'))
            ->patch(route('admin.posts.reject', $item));

        $response->assertRedirect(route('admin.posts.index'));
        $response->assertSessionHas('status', '"Spam Post" was removed from the public board.');
        $this->assertSame(ItemStatus::Rejected, $item->fresh()->status);
        $this->assertSame(ReportStatus::Reviewed, $report->fresh()->status);
    }

    public function test_approving_a_flagged_post_dismisses_its_reports_and_keeps_it_live(): void
    {
        $admin = $this->admin();
        $user = $this->member();
        $reporter = $this->member();
        $item = $this->createItem($user, ['title' => 'Innocent Post', 'status' => ItemStatus::Active]);
        $report = $item->reports()->create([
            'reporter_id' => $reporter->id,
            'reason' => 'Mistaken flag',
            'status' => ReportStatus::Open,
        ]);

        $response = $this->actingAs($admin)
            ->from(route('admin.posts.index'))
            ->patch(route('admin.posts.approve', $item));

        $response->assertRedirect(route('admin.posts.index'));
        $this->assertSame(ItemStatus::Active, $item->fresh()->status);
        $this->assertSame(ReportStatus::Dismissed, $report->fresh()->status);
    }

    public function test_resolved_posts_cannot_be_moderated(): void
    {
        $admin = $this->admin();
        $user = $this->member();
        $item = $this->createItem($user, ['status' => ItemStatus::Resolved]);

        $this->actingAs($admin)
            ->patch(route('admin.posts.approve', $item))
            ->assertStatus(422);

        $this->assertSame(ItemStatus::Resolved, $item->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('admin.posts.reject', $item))
            ->assertStatus(422);

        $this->assertSame(ItemStatus::Resolved, $item->fresh()->status);
    }

    public function test_normal_users_and_guests_cannot_moderate(): void
    {
        $user = $this->member();
        $item = $this->createItem($user, ['status' => ItemStatus::Pending]);

        $this->actingAs($user)
            ->patch(route('admin.posts.approve', $item))
            ->assertForbidden();

        $this->actingAs($user)
            ->patch(route('admin.posts.reject', $item))
            ->assertForbidden();

        $this->assertSame(ItemStatus::Pending, $item->fresh()->status);

        auth()->logout();

        $this->patch(route('admin.posts.approve', $item))
            ->assertRedirect(route('login'));

        $this->patch(route('admin.posts.reject', $item))
            ->assertRedirect(route('login'));

        $this->assertSame(ItemStatus::Pending, $item->fresh()->status);
    }

    public function test_the_list_shows_15_posts_per_page(): void
    {
        $admin = $this->admin();
        $user = $this->member();

        for ($i = 1; $i <= 17; $i++) {
            $this->createItem($user, ['title' => "Pending Item {$i}", 'status' => ItemStatus::Pending]);
        }

        $response1 = $this->actingAs($admin)->get(route('admin.posts.index'));
        $response1->assertOk();
        $items1 = $response1->viewData('items');
        $this->assertSame(15, $items1->count());
        $this->assertSame(17, $items1->total());

        $response2 = $this->actingAs($admin)->get(route('admin.posts.index', ['page' => 2]));
        $response2->assertOk();
        $items2 = $response2->viewData('items');
        $this->assertSame(2, $items2->count());
    }
}
