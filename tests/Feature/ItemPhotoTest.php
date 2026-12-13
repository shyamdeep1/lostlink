<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Item;
use App\Models\ItemImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class ItemPhotoTest extends TestCase
{
    use RefreshDatabase;

    private function member(): User
    {
        return User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        $category = Category::firstOrCreate(
            ['name' => 'General'],
            ['icon' => 'tag']
        );

        return array_merge([
            'title' => 'Blue Canvas Backpack',
            'category_id' => $category->id,
            'description' => 'Left near the main ticket gate around evening.',
            'location' => 'Main Station',
            'date_occurred' => today()->toDateString(),
        ], $overrides);
    }

    public function test_a_post_can_have_one_photo(): void
    {
        Storage::fake('public');
        $user = $this->member();
        $file = UploadedFile::fake()->image('thing.jpg', 300, 300)->size(400);

        $response = $this->actingAs($user)
            ->post(route('items.store.lost'), $this->payload(['image' => $file]));

        $item = Item::first();
        $this->assertNotNull($item);
        $response->assertRedirect(route('items.show', $item));

        $this->assertSame(1, ItemImage::count());
        $image = ItemImage::first();
        $this->assertStringStartsWith('items/', $image->path);
        Storage::disk('public')->assertExists($image->path);
    }

    public function test_a_post_without_a_photo_still_works(): void
    {
        $user = $this->member();

        $response = $this->actingAs($user)
            ->post(route('items.store.lost'), $this->payload());

        $item = Item::first();
        $this->assertNotNull($item);
        $response->assertRedirect(route('items.show', $item));
        $this->assertSame(0, ItemImage::count());
    }

    public function test_a_non_image_file_is_rejected(): void
    {
        Storage::fake('public');
        $user = $this->member();
        $file = UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf');

        $response = $this->actingAs($user)
            ->post(route('items.store.lost'), $this->payload(['image' => $file]));

        $response->assertSessionHasErrors(['image' => 'The photo must be a JPG or PNG image.']);
        $this->assertSame(0, Item::count());
    }

    public function test_a_photo_over_1_mb_is_rejected(): void
    {
        Storage::fake('public');
        $user = $this->member();
        $file = UploadedFile::fake()->image('big.jpg')->size(2000);

        $response = $this->actingAs($user)
            ->post(route('items.store.lost'), $this->payload(['image' => $file]));

        $response->assertSessionHasErrors(['image' => 'The photo must be 1 MB or smaller.']);
        $this->assertSame(0, Item::count());
    }

    public function test_the_photo_shows_on_the_browse_page_and_the_item_page(): void
    {
        Storage::fake('public');
        $user = $this->member();
        $file = UploadedFile::fake()->image('thing.jpg', 300, 300)->size(400);

        $this->actingAs($user)
            ->post(route('items.store.lost'), $this->payload(['image' => $file]));

        $item = Item::first();
        $path = ItemImage::first()->path;

        auth()->logout();

        $this->get(route('items.index'))
            ->assertOk()
            ->assertSee('storage/'.$path, false);

        $this->get(route('items.show', $item))
            ->assertOk()
            ->assertSee('storage/'.$path, false);
    }

    public function test_the_forms_can_upload_files(): void
    {
        $user = $this->member();

        $this->actingAs($user)
            ->get(route('items.create.lost'))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false);

        $this->actingAs($user)
            ->get(route('items.create.found'))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false);
    }

    public function test_deleting_the_post_removes_the_photo_file(): void
    {
        Storage::fake('public');
        $user = $this->member();
        $file = UploadedFile::fake()->image('thing.jpg', 300, 300)->size(400);

        $this->actingAs($user)
            ->post(route('items.store.lost'), $this->payload(['image' => $file]));

        $item = Item::first();
        $path = ItemImage::first()->path;

        $this->actingAs($user)
            ->delete(route('items.destroy', $item))
            ->assertRedirect(route('my-posts'));

        Storage::disk('public')->assertMissing($path);
    }
}
