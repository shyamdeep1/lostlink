<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class LanguageSwitchTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_switch_language(): void
    {
        $response = $this->post(route('language.switch'), ['locale' => 'gu']);

        $response->assertRedirect();
        $response->assertSessionHas('locale', 'gu');
    }

    public function test_invalid_language_is_rejected(): void
    {
        $response = $this->post(route('language.switch'), ['locale' => 'fr']);

        $response->assertSessionHasErrors('locale');
        $response->assertSessionMissing('locale');
    }

    public function test_switching_updates_the_signed_in_users_saved_language(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
            'language' => 'en',
        ]);

        $response = $this->actingAs($user)->post(route('language.switch'), ['locale' => 'hi']);

        $response->assertRedirect();
        $this->assertSame('hi', $user->fresh()->language);
    }

    public function test_default_language_is_english(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('lang="en"', false);
    }

    public function test_the_chosen_language_is_applied_on_the_next_page(): void
    {
        $this->post(route('language.switch'), ['locale' => 'hi'])
            ->assertRedirect();

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('lang="hi"', false);
        $response->assertSee('हिन्दी');
    }

    public function test_the_session_language_wins_over_the_saved_language(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
            'language' => 'gu',
        ]);

        $response = $this->actingAs($user)
            ->withSession(['locale' => 'hi'])
            ->get(route('home'));

        $response->assertOk();
        $response->assertSee('lang="hi"', false);
    }

    public function test_the_saved_language_is_used_when_the_session_is_empty(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
            'language' => 'gu',
        ]);

        $response = $this->actingAs($user)
            ->get(route('home'));

        $response->assertOk();
        $response->assertSee('lang="gu"', false);
    }
}
