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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Tests\TestCase;

final class LocalizedMessagesTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $language = 'en'): User
    {
        return User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
            'language' => $language,
        ]);
    }

    private function makeCategory(string $name = 'Keys'): Category
    {
        return Category::firstOrCreate(['name' => $name], ['icon' => 'key']);
    }

    private function makeItem(User $owner, Category $category, array $extra = []): Item
    {
        return $owner->items()->create(array_merge([
            'category_id' => $category->id,
            'type' => ItemType::Lost,
            'title' => 'Test Item',
            'description' => 'A description for testing purposes.',
            'location' => 'Test City',
            'date_occurred' => Carbon::yesterday()->toDateString(),
            'status' => ItemStatus::Active,
        ], $extra));
    }

    // (a) Flash messages follow the active locale
    public function test_flash_messages_follow_the_language(): void
    {
        $this->withSession(['locale' => 'gu'])
            ->post(route('contact.store'), [
                'name' => 'Test User',
                'email' => 'test@example.com',
                'message' => 'Hello world from a test.',
            ])
            ->assertSessionHas('status', trans('messages.flash.contact_received', [], 'gu'));

        $this->assertNotSame(
            trans('messages.flash.contact_received', [], 'gu'),
            trans('messages.flash.contact_received', [], 'en'),
        );
    }

    // (b) Flash message with a placeholder in Hindi
    public function test_flash_message_with_a_placeholder_in_hindi(): void
    {
        $user = $this->makeUser('hi');
        $category = $this->makeCategory();
        $item = $this->makeItem($user, $category);

        $this->actingAs($user)
            ->withSession(['locale' => 'hi'])
            ->delete(route('items.destroy', $item))
            ->assertSessionHas('status', trans('messages.flash.item_deleted', [], 'hi'));
    }

    // (c) Error messages follow the locale
    public function test_error_messages_follow_the_language(): void
    {
        $owner = $this->makeUser('gu');
        $category = $this->makeCategory();
        $item = $this->makeItem($owner, $category);

        $this->actingAs($owner)
            ->withSession(['locale' => 'gu'])
            ->post(route('claims.store', $item), ['message' => 'I think this is mine.'])
            ->assertSessionHasErrors(['message' => trans('messages.flash.claim_own_item', [], 'gu')]);
    }

    // (d) Laravel validation messages are translated
    public function test_validation_messages_are_translated(): void
    {
        $expected = trans('validation.required', [
            'attribute' => trans('validation.attributes.email', [], 'gu'),
        ], 'gu');

        $this->withSession(['locale' => 'gu'])
            ->post(route('login.store'), ['email' => '', 'password' => ''])
            ->assertSessionHasErrors(['email' => $expected]);
    }

    // (e) Custom photo validation messages are translated
    public function test_custom_photo_messages_are_translated(): void
    {
        $user = $this->makeUser('hi');
        $category = $this->makeCategory();
        $fakeFile = UploadedFile::fake()->create('test.pdf', 100, 'application/pdf');

        $this->actingAs($user)
            ->withSession(['locale' => 'hi'])
            ->post(route('items.store.lost'), [
                'title' => 'Test Lost',
                'description' => 'Description here.',
                'location' => 'Somewhere',
                'category_id' => $category->id,
                'date_occurred' => Carbon::yesterday()->toDateString(),
                'image' => $fakeFile,
            ])
            ->assertSessionHasErrors(['image' => trans('messages.flash.photo_must_be_jpg_png', [], 'hi')]);
    }

    // (f) Category names are translated but IDs are not
    public function test_category_names_are_translated_but_ids_are_not(): void
    {
        $user = $this->makeUser('gu');
        $category = $this->makeCategory('Keys');

        $response = $this->actingAs($user)
            ->withSession(['locale' => 'gu'])
            ->get(route('items.create.lost'));

        $response->assertSee(trans('messages.categories.keys', [], 'gu'));
        $response->assertSee('value="'.$category->id.'"', false);

        // A category with no translation key falls back to its raw name
        $gadgets = Category::firstOrCreate(['name' => 'Gadgets'], ['icon' => 'gadget']);
        $this->actingAs($user)
            ->withSession(['locale' => 'gu'])
            ->get(route('items.create.lost'))
            ->assertSee('Gadgets');
    }

    // (g) Relative times are translated
    public function test_relative_times_are_translated(): void
    {
        Carbon::setTestNow('2026-01-15 09:55:00');

        $owner = $this->makeUser('gu');
        $claimant = $this->makeUser('gu');
        $category = $this->makeCategory();
        $item = $this->makeItem($owner, $category);

        $item->claims()->create([
            'claimant_id' => $claimant->id,
            'message' => 'I believe this is mine.',
            'status' => ClaimStatus::Pending,
        ]);

        Carbon::setTestNow('2026-01-15 10:00:00');
        $claimedAt = Carbon::now()->subMinutes(5);

        $this->actingAs($claimant)
            ->withSession(['locale' => 'gu'])
            ->get(route('claims.mine'))
            ->assertSee($claimedAt->locale('gu')->diffForHumans())
            ->assertDontSee('5 minutes ago');

        Carbon::setTestNow();
    }

    // (h) English stays English when no locale is set
    public function test_english_stays_english(): void
    {
        $this->post(route('contact.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'message' => 'Hello world from a test.',
        ])->assertSessionHas('status', 'Thank you. Your message was received.');
    }

    // (i) Every English key exists in Gujarati and Hindi lang files
    public function test_every_english_key_exists_in_gujarati_and_hindi(): void
    {
        foreach (['validation', 'auth', 'passwords', 'pagination'] as $file) {
            $en = array_filter(
                Arr::dot(require base_path("resources/lang/en/{$file}.php")),
                static fn (mixed $value): bool => ! is_array($value),
            );
            ksort($en);

            foreach (['gu', 'hi'] as $locale) {
                $trans = Arr::dot(require base_path("resources/lang/{$locale}/{$file}.php"));

                foreach (array_keys($en) as $key) {
                    $this->assertArrayHasKey($key, $trans, "{$locale}/{$file}.php missing key: {$key}");
                    $this->assertNotSame('', (string) $trans[$key], "{$locale}/{$file}.php empty value for: {$key}");
                }
            }
        }
    }
}
