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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class ItemEditTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(bool $active = true): User
    {
        return User::factory()->create([
            'role' => UserRole::User,
            'is_active' => $active,
        ]);
    }

    private function makeItem(User $owner, ItemStatus $status = ItemStatus::Active): Item
    {
        $category = Category::firstOrCreate(['name' => 'Keys'], ['icon' => 'key']);

        return $owner->items()->create([
            'category_id' => $category->id,
            'type' => ItemType::Lost,
            'title' => 'Original Keyring',
            'description' => 'Original detailed description of the keyring.',
            'location' => 'Central Park',
            'date_occurred' => Carbon::yesterday()->toDateString(),
            'status' => $status,
        ]);
    }

    public function test_guest_is_redirected_from_edit_and_update(): void
    {
        $owner = $this->makeUser();
        $item = $this->makeItem($owner);

        $this->get(route('items.edit', $item))->assertRedirect(route('login'));
        $this->put(route('items.update', $item), ['title' => 'Updated'])->assertRedirect(route('login'));
    }

    public function test_owner_can_open_edit_and_update_fields(): void
    {
        $owner = $this->makeUser();
        $item = $this->makeItem($owner);
        $newCategory = Category::firstOrCreate(['name' => 'Technology'], ['icon' => 'laptop']);

        $this->actingAs($owner)
            ->get(route('items.edit', $item))
            ->assertOk()
            ->assertSee('Original Keyring')
            ->assertSee('Central Park');

        $newDate = Carbon::today()->toDateString();

        $this->actingAs($owner)
            ->put(route('items.update', $item), [
                'title' => 'Updated Keyring',
                'category_id' => $newCategory->id,
                'description' => 'Updated description with enough characters.',
                'location' => 'Train Station',
                'date_occurred' => $newDate,
            ])
            ->assertRedirect(route('items.show', $item))
            ->assertSessionHas('status', 'Your post has been updated.');

        $fresh = $item->fresh();
        $this->assertSame('Updated Keyring', $fresh->title);
        $this->assertSame($newCategory->id, $fresh->category_id);
        $this->assertSame('Train Station', $fresh->location);
        $this->assertSame($newDate, $fresh->date_occurred->toDateString());
    }

    public function test_replacing_image_deletes_old_file(): void
    {
        Storage::fake('public');

        $owner = $this->makeUser();
        $item = $this->makeItem($owner);

        $oldPath = UploadedFile::fake()->image('old.jpg')->store('items', 'public');
        $item->images()->create(['path' => $oldPath]);
        Storage::disk('public')->assertExists($oldPath);

        $newFile = UploadedFile::fake()->image('new.png');

        $this->actingAs($owner)
            ->put(route('items.update', $item), [
                'title' => 'Updated With Photo',
                'category_id' => $item->category_id,
                'description' => 'Updated description with a brand new photo.',
                'location' => 'North Exit',
                'date_occurred' => Carbon::yesterday()->toDateString(),
                'image' => $newFile,
            ])
            ->assertRedirect(route('items.show', $item));

        Storage::disk('public')->assertMissing($oldPath);
        $this->assertSame(1, $item->images()->count());
        Storage::disk('public')->assertExists($item->images()->firstOrFail()->path);
    }

    public function test_non_owner_gets_403_on_edit_and_update(): void
    {
        $owner = $this->makeUser();
        $other = $this->makeUser();
        $item = $this->makeItem($owner);

        $this->actingAs($other)->get(route('items.edit', $item))->assertForbidden();
        $this->actingAs($other)->put(route('items.update', $item), [
            'title' => 'Hijacked Title',
            'category_id' => $item->category_id,
            'description' => 'Attempting to edit someone else post.',
            'location' => 'Elsewhere',
            'date_occurred' => Carbon::yesterday()->toDateString(),
        ])->assertForbidden();

        $this->assertSame('Original Keyring', $item->fresh()->title);
    }

    public function test_resolved_item_cannot_be_edited_or_updated(): void
    {
        $owner = $this->makeUser();
        $item = $this->makeItem($owner, ItemStatus::Resolved);

        $this->actingAs($owner)->get(route('items.edit', $item))->assertForbidden();
        $this->actingAs($owner)->put(route('items.update', $item), [
            'title' => 'Should Not Save',
            'category_id' => $item->category_id,
            'description' => 'Resolved items must remain locked.',
            'location' => 'Central Park',
            'date_occurred' => Carbon::yesterday()->toDateString(),
        ])->assertForbidden();

        $this->assertSame('Original Keyring', $item->fresh()->title);
    }

    public function test_disabled_user_is_blocked_from_editing(): void
    {
        $owner = $this->makeUser(false);
        $item = $this->makeItem($owner);

        $this->actingAs($owner)
            ->get(route('items.edit', $item))
            ->assertRedirect(route('account.disabled'));
    }

    public function test_validation_errors_reject_invalid_input(): void
    {
        $owner = $this->makeUser();
        $item = $this->makeItem($owner);

        $this->actingAs($owner)
            ->put(route('items.update', $item), [
                'title' => 'Ab',
                'category_id' => 999999,
                'description' => 'Short',
                'location' => '',
                'date_occurred' => Carbon::tomorrow()->toDateString(),
                'image' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors(['title', 'category_id', 'description', 'location', 'date_occurred', 'image']);

        $this->assertSame('Original Keyring', $item->fresh()->title);
    }

    public function test_edit_page_renders_in_gujarati_and_hindi(): void
    {
        $owner = $this->makeUser();
        $item = $this->makeItem($owner);

        foreach (['gu', 'hi'] as $locale) {
            $this->actingAs($owner)
                ->withSession(['locale' => $locale])
                ->get(route('items.edit', $item))
                ->assertOk()
                ->assertSee(trans('messages.edit_item.form_title', [], $locale))
                ->assertSee(trans('messages.categories.keys', [], $locale));
        }
    }
}
