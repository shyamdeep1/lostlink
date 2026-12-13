<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class ProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    private function payload(User $user, array $overrides = []): array
    {
        return array_merge([
            'name' => $user->name,
            'email' => $user->email,
            'area' => 'Old area',
            'language' => 'en',
        ], $overrides);
    }

    public function test_guest_cannot_update(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);

        $this->put(route('profile.update'), $this->payload($user, ['name' => 'Someone']))
            ->assertRedirect(route('login'));
    }

    public function test_user_can_update_name_area_and_language(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
            'name' => 'Old Name',
            'area' => 'Old area',
            'language' => 'en',
        ]);

        $response = $this->actingAs($user)->put(
            route('profile.update'),
            $this->payload($user, [
                'name' => 'New Name',
                'area' => 'New area',
                'language' => 'gu',
            ])
        );

        $response->assertRedirect(route('profile.show'));
        $response->assertSessionHas('status', 'Your profile was updated.');

        $fresh = $user->fresh();
        $this->assertSame('New Name', $fresh->name);
        $this->assertSame('New area', $fresh->area);
        $this->assertSame('gu', $fresh->language);
        $this->assertSame($user->email, $fresh->email);
    }

    public function test_email_can_be_changed_to_a_new_unique_one(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);

        $this->actingAs($user)->put(
            route('profile.update'),
            $this->payload($user, ['email' => 'new.address@example.test'])
        )->assertRedirect(route('profile.show'));

        $this->assertSame('new.address@example.test', $user->fresh()->email);
    }

    public function test_email_must_be_unique(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
            'email' => 'original@example.test',
        ]);
        $other = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
            'email' => 'taken@example.test',
        ]);

        $response = $this->actingAs($user)->put(
            route('profile.update'),
            $this->payload($user, ['email' => 'taken@example.test'])
        );

        $response->assertSessionHasErrors('email');
        $this->assertSame('original@example.test', $user->fresh()->email);
    }

    public function test_name_is_required(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);

        $response = $this->actingAs($user)->put(
            route('profile.update'),
            $this->payload($user, ['name' => ''])
        );

        $response->assertSessionHasErrors('name');
    }

    public function test_language_must_be_en_gu_or_hi(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
            'language' => 'en',
        ]);

        $response = $this->actingAs($user)->put(
            route('profile.update'),
            $this->payload($user, ['language' => 'fr'])
        );

        $response->assertSessionHasErrors('language');
        $this->assertSame('en', $user->fresh()->language);
    }

    public function test_switches_are_saved_and_unchecked_boxes_become_false(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
            'notify_report_updates' => true,
            'notify_possible_matches' => true,
            'notify_community_notes' => true,
        ]);

        $this->actingAs($user)->put(
            route('profile.update'),
            $this->payload($user)
        );

        $fresh = $user->fresh();
        $this->assertFalse($fresh->notify_report_updates);
        $this->assertFalse($fresh->notify_possible_matches);
        $this->assertFalse($fresh->notify_community_notes);

        $this->actingAs($user)->put(
            route('profile.update'),
            $this->payload($user, ['notify_report_updates' => '1'])
        );

        $fresh = $user->fresh();
        $this->assertTrue($fresh->notify_report_updates);
        $this->assertFalse($fresh->notify_possible_matches);
        $this->assertFalse($fresh->notify_community_notes);
    }

    public function test_photo_upload_is_stored_and_saved(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);

        $file = UploadedFile::fake()->image('me.jpg', 200, 200)->size(500);

        $response = $this->actingAs($user)->put(
            route('profile.update'),
            $this->payload($user, ['avatar' => $file])
        );

        $response->assertRedirect(route('profile.show'));
        $avatar = $user->fresh()->avatar;
        $this->assertNotNull($avatar);
        $this->assertStringStartsWith('avatars/', $avatar);
        Storage::disk('public')->assertExists($avatar);
    }

    public function test_replacing_the_photo_deletes_the_old_one(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);

        $firstFile = UploadedFile::fake()->image('first.jpg', 200, 200)->size(500);
        $this->actingAs($user)->put(
            route('profile.update'),
            $this->payload($user, ['avatar' => $firstFile])
        );

        $oldPath = $user->fresh()->avatar;
        $this->assertNotNull($oldPath);
        Storage::disk('public')->assertExists($oldPath);

        $secondFile = UploadedFile::fake()->image('second.jpg', 200, 200)->size(500);
        $this->actingAs($user)->put(
            route('profile.update'),
            $this->payload($user, ['avatar' => $secondFile])
        );

        $newPath = $user->fresh()->avatar;
        $this->assertNotNull($newPath);
        $this->assertNotSame($oldPath, $newPath);

        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($newPath);
    }

    public function test_a_failed_update_keeps_the_old_photo(): void
    {
        Storage::fake('public');
        $oldPath = UploadedFile::fake()->image('old.jpg')->store('avatars', 'public');
        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
            'avatar' => $oldPath,
        ]);
        $other = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
            'email' => 'taken@example.test',
        ]);

        $newFile = UploadedFile::fake()->image('new.jpg');

        $response = $this->actingAs($user)->put(
            route('profile.update'),
            $this->payload($user, [
                'email' => $other->email,
                'avatar' => $newFile,
            ])
        );

        $response->assertSessionHasErrors('email');
        Storage::disk('public')->assertExists($oldPath);
        $this->assertSame($oldPath, $user->fresh()->avatar);
    }

    public function test_photo_must_be_a_jpg_or_png(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);

        $file = UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf');

        $response = $this->actingAs($user)->put(
            route('profile.update'),
            $this->payload($user, ['avatar' => $file])
        );

        $response->assertSessionHasErrors(['avatar' => 'The photo must be a JPG or PNG image.']);
    }

    public function test_photo_must_be_1_mb_or_smaller(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);

        $file = UploadedFile::fake()->image('big.jpg')->size(2000);

        $response = $this->actingAs($user)->put(
            route('profile.update'),
            $this->payload($user, ['avatar' => $file])
        );

        $response->assertSessionHasErrors(['avatar' => 'The photo must be 1 MB or smaller.']);
    }

    public function test_role_and_active_status_cannot_be_changed_from_the_form(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->put(
            route('profile.update'),
            $this->payload($user, [
                'role' => 'admin',
                'is_active' => 0,
            ])
        );

        $response->assertRedirect(route('profile.show'));
        $fresh = $user->fresh();
        $this->assertSame(UserRole::User, $fresh->role);
        $this->assertTrue($fresh->is_active);
    }

    public function test_an_update_only_changes_the_signed_in_user(): void
    {
        $userA = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
            'name' => 'Original A',
        ]);
        $userB = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
            'name' => 'Original B',
        ]);

        $this->actingAs($userA)->put(
            route('profile.update'),
            $this->payload($userA, [
                'name' => 'A New Name',
            ])
        );

        $this->assertSame('A New Name', $userA->fresh()->name);
        $this->assertSame('Original B', $userB->fresh()->name);
    }

    public function test_a_disabled_user_cannot_update(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => false,
            'name' => 'Disabled User',
        ]);

        $response = $this->actingAs($user)->put(
            route('profile.update'),
            $this->payload($user, [
                'name' => 'Attempted New Name',
            ])
        );

        $response->assertRedirect(route('account.disabled'));
        $this->assertSame('Disabled User', $user->fresh()->name);
    }
}
