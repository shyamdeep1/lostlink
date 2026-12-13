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
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class PostActionsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);
    }

    private function member(bool $active = true): User
    {
        return User::factory()->create([
            'role' => UserRole::User,
            'is_active' => $active,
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
            'title' => 'Test Lost Backpack',
            'description' => 'A detailed description of the lost backpack.',
            'location' => 'Main Station',
            'lat' => null,
            'lng' => null,
            'date_occurred' => today()->toDateString(),
            'status' => ItemStatus::Active,
        ], $overrides));
    }

    public function test_guest_cannot_flag_or_delete(): void
    {
        $owner = $this->member();
        $item = $this->createItem($owner);

        $this->post(route('reports.store', $item), ['reason' => 'Looks like spam'])
            ->assertRedirect(route('login'));

        $this->delete(route('items.destroy', $item))
            ->assertRedirect(route('login'));
    }

    public function test_user_can_flag_a_live_post(): void
    {
        $owner = $this->member();
        $reporter = $this->member();
        $item = $this->createItem($owner);

        $response = $this->actingAs($reporter)
            ->from(route('items.show', $item))
            ->post(route('reports.store', $item), ['reason' => 'Looks like spam']);

        $response->assertRedirect(route('items.show', $item));
        $response->assertSessionHas('status');

        $this->assertSame(1, Report::count());
        $report = Report::first();
        $this->assertSame($reporter->id, $report->reporter_id);
        $this->assertSame('Looks like spam', $report->reason);
        $this->assertSame(ReportStatus::Open, $report->status);
    }

    public function test_flagging_twice_creates_one_report(): void
    {
        $owner = $this->member();
        $reporter = $this->member();
        $item = $this->createItem($owner);

        $this->actingAs($reporter)
            ->post(route('reports.store', $item), ['reason' => 'Looks like spam']);

        $secondResponse = $this->actingAs($reporter)
            ->post(route('reports.store', $item), ['reason' => 'Still looks like spam']);

        $this->assertSame(1, Report::count());
        $secondResponse->assertSessionHas('status', 'You already reported this post. Our team will take a look.');
    }

    public function test_owner_cannot_flag_their_own_post(): void
    {
        $owner = $this->member();
        $item = $this->createItem($owner);

        $response = $this->actingAs($owner)
            ->post(route('reports.store', $item), ['reason' => 'Testing own flag']);

        $response->assertSessionHasErrors(['reason' => 'You cannot report your own post.']);
        $this->assertSame(0, Report::count());
    }

    public function test_only_live_posts_can_be_flagged(): void
    {
        $owner = $this->member();
        $reporter = $this->member();
        $pendingItem = $this->createItem($owner, ['status' => ItemStatus::Pending]);
        $resolvedItem = $this->createItem($owner, ['status' => ItemStatus::Resolved]);

        $this->actingAs($reporter)
            ->post(route('reports.store', $pendingItem), ['reason' => 'Looks suspicious'])
            ->assertNotFound();

        $this->actingAs($reporter)
            ->post(route('reports.store', $resolvedItem), ['reason' => 'Looks suspicious'])
            ->assertNotFound();

        $this->assertSame(0, Report::count());
    }

    public function test_the_reason_is_required_and_needs_3_characters(): void
    {
        $owner = $this->member();
        $reporter = $this->member();
        $item = $this->createItem($owner);

        $this->actingAs($reporter)
            ->post(route('reports.store', $item), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->actingAs($reporter)
            ->post(route('reports.store', $item), ['reason' => 'ab'])
            ->assertSessionHasErrors('reason');

        $this->assertSame(0, Report::count());
    }

    public function test_a_flagged_post_shows_up_in_the_admin_flagged_tab(): void
    {
        $owner = $this->member();
        $reporter = $this->member();
        $admin = $this->admin();
        $item = $this->createItem($owner, ['title' => 'Suspicious Wallet Offer']);

        $this->actingAs($reporter)
            ->post(route('reports.store', $item), ['reason' => 'Looks like spam']);

        $response = $this->actingAs($admin)
            ->get(route('admin.posts.index', ['status' => 'flagged']));

        $response->assertOk();
        $response->assertSee('Suspicious Wallet Offer');
        $response->assertSee('Looks like spam');
    }

    public function test_a_disabled_user_cannot_flag(): void
    {
        $owner = $this->member();
        $disabledUser = $this->member(false);
        $item = $this->createItem($owner);

        $response = $this->actingAs($disabledUser)
            ->post(route('reports.store', $item), ['reason' => 'Looks like spam']);

        $response->assertRedirect(route('account.disabled'));
        $this->assertSame(0, Report::count());
    }

    public function test_owner_can_delete_their_post_with_its_claims_and_reports(): void
    {
        $owner = $this->member();
        $other = $this->member();
        $item = $this->createItem($owner);

        $claim = $item->claims()->create([
            'claimant_id' => $other->id,
            'message' => 'A message of enough length',
            'status' => ClaimStatus::Pending,
        ]);

        $report = $item->reports()->create([
            'reporter_id' => $other->id,
            'reason' => 'Minor issue',
            'status' => ReportStatus::Open,
        ]);

        $response = $this->actingAs($owner)->delete(route('items.destroy', $item));

        $response->assertRedirect(route('my-posts'));
        $response->assertSessionHas('status', 'Your post was deleted.');
        $this->assertDatabaseMissing('items', ['id' => $item->id]);
        $this->assertDatabaseMissing('claims', ['id' => $claim->id]);
        $this->assertDatabaseMissing('reports', ['id' => $report->id]);
    }

    public function test_other_users_cannot_delete_a_post(): void
    {
        $owner = $this->member();
        $other = $this->member();
        $item = $this->createItem($owner);

        $this->actingAs($other)
            ->delete(route('items.destroy', $item))
            ->assertForbidden();

        $this->assertDatabaseHas('items', ['id' => $item->id]);
    }

    public function test_resolved_posts_cannot_be_deleted(): void
    {
        $owner = $this->member();
        $item = $this->createItem($owner, ['status' => ItemStatus::Resolved]);

        $this->actingAs($owner)
            ->delete(route('items.destroy', $item))
            ->assertStatus(422);

        $this->assertDatabaseHas('items', ['id' => $item->id]);
    }

    public function test_image_files_are_removed_with_the_post(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('items/photo.jpg', 'fake-image-content');

        $owner = $this->member();
        $item = $this->createItem($owner);
        $item->images()->create(['path' => 'items/photo.jpg']);

        $this->actingAs($owner)->delete(route('items.destroy', $item));

        Storage::disk('public')->assertMissing('items/photo.jpg');
    }

    public function test_the_item_page_shows_the_right_controls(): void
    {
        $owner = $this->member();
        $other = $this->member();
        $activeItem = $this->createItem($owner, ['status' => ItemStatus::Active]);
        $resolvedItem = $this->createItem($owner, ['status' => ItemStatus::Resolved]);

        // Owner viewing active item sees delete control, not report control
        $this->actingAs($owner)
            ->get(route('items.show', $activeItem))
            ->assertOk()
            ->assertSee('action="'.route('items.destroy', $activeItem).'"', false)
            ->assertDontSee(route('reports.store', $activeItem), false);

        // Other signed-in user viewing active item sees report control, not delete control
        $this->actingAs($other)
            ->get(route('items.show', $activeItem))
            ->assertOk()
            ->assertSee(route('reports.store', $activeItem), false)
            ->assertDontSee('action="'.route('items.destroy', $activeItem).'"', false);

        // Guest viewing active item sees neither
        auth()->logout();
        $this->get(route('items.show', $activeItem))
            ->assertOk()
            ->assertDontSee(route('reports.store', $activeItem), false)
            ->assertDontSee('action="'.route('items.destroy', $activeItem).'"', false);

        // Owner viewing resolved item does not see delete control
        $this->actingAs($owner)
            ->get(route('items.show', $resolvedItem))
            ->assertOk()
            ->assertDontSee('action="'.route('items.destroy', $resolvedItem).'"', false);
    }

    public function test_the_my_posts_page_shows_the_deleted_message(): void
    {
        $owner = $this->member();
        $item = $this->createItem($owner);

        $response = $this->actingAs($owner)
            ->followingRedirects()
            ->delete(route('items.destroy', $item));

        $response->assertOk();
        $response->assertSee('Your post was deleted.');
    }

    public function test_the_new_texts_render_in_gujarati_and_hindi(): void
    {
        $owner = $this->member();
        $other = $this->member();
        $item = $this->createItem($owner, ['status' => ItemStatus::Active]);

        foreach (['gu', 'hi'] as $locale) {
            $this->actingAs($other)
                ->withSession(['locale' => $locale])
                ->get(route('items.show', $item))
                ->assertOk()
                ->assertSee(trans('messages.items_show.flag_summary', [], $locale));
        }
    }
}
