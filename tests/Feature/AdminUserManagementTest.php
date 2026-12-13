<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'role' => UserRole::Admin,
            'is_active' => true,
            'name' => 'Admin Boss',
            'email' => 'boss@example.test',
        ]);
    }

    private function member(string $name, string $email, bool $active = true): User
    {
        return User::factory()->create([
            'role' => UserRole::User,
            'is_active' => $active,
            'name' => $name,
            'email' => $email,
        ]);
    }

    public function test_guest_is_redirected_from_the_users_page(): void
    {
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
    }

    public function test_normal_user_gets_403_on_the_users_page(): void
    {
        $user = $this->member('Regular User', 'regular@example.test');

        $this->actingAs($user)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_admin_sees_the_real_users(): void
    {
        $admin = $this->admin();
        $this->member('Anna Active', 'anna@example.test', true);
        $this->member('Dan Disabled', 'dan@example.test', false);

        $response = $this->actingAs($admin)->get(route('admin.users.index'));

        $response->assertOk();
        $response->assertSee('Anna Active');
        $response->assertSee('anna@example.test');
        $response->assertSee('Dan Disabled');
        $response->assertSee('dan@example.test');
        $response->assertDontSee('Riya Patel');
        $response->assertDontSee('James Wilson');
    }

    public function test_disabled_filter_shows_only_disabled_users(): void
    {
        $admin = $this->admin();
        $this->member('Anna Active', 'anna@example.test', true);
        $this->member('Dan Disabled', 'dan@example.test', false);

        $response = $this->actingAs($admin)->get(route('admin.users.index', ['status' => 'disabled']));

        $response->assertOk();
        $response->assertSee('Dan Disabled');
        $response->assertDontSee('Anna Active');
    }

    public function test_active_filter_shows_only_active_users(): void
    {
        $admin = $this->admin();
        $this->member('Anna Active', 'anna@example.test', true);
        $this->member('Dan Disabled', 'dan@example.test', false);

        $response = $this->actingAs($admin)->get(route('admin.users.index', ['status' => 'active']));

        $response->assertOk();
        $response->assertSee('Anna Active');
        $response->assertDontSee('Dan Disabled');
    }

    public function test_search_matches_name_or_email(): void
    {
        $admin = $this->admin();
        $this->member('Anna Active', 'anna@example.test', true);
        $this->member('Dan Disabled', 'dan@example.test', false);

        $response1 = $this->actingAs($admin)->get(route('admin.users.index', ['q' => 'anna']));
        $response1->assertOk();
        $response1->assertSee('Anna Active');
        $response1->assertDontSee('Dan Disabled');

        $response2 = $this->actingAs($admin)->get(route('admin.users.index', ['q' => 'dan@example']));
        $response2->assertOk();
        $response2->assertSee('Dan Disabled');
        $response2->assertDontSee('Anna Active');
    }

    public function test_unknown_status_falls_back_to_all(): void
    {
        $admin = $this->admin();
        $this->member('Anna Active', 'anna@example.test', true);
        $this->member('Dan Disabled', 'dan@example.test', false);

        $response = $this->actingAs($admin)->get(route('admin.users.index', ['status' => 'banana']));

        $response->assertOk();
        $response->assertSee('Anna Active');
        $response->assertSee('Dan Disabled');
    }

    public function test_the_list_shows_15_users_per_page(): void
    {
        $admin = $this->admin();
        for ($i = 1; $i <= 20; $i++) {
            $this->member("User {$i}", "user{$i}@example.test", true);
        }

        $page1 = $this->actingAs($admin)->get(route('admin.users.index'));
        $page1->assertOk();
        $usersPage1 = $page1->viewData('users');
        $this->assertSame(15, $usersPage1->count());
        $this->assertSame(21, $usersPage1->total());

        $page2 = $this->actingAs($admin)->get(route('admin.users.index', ['page' => 2]));
        $page2->assertOk();
        $usersPage2 = $page2->viewData('users');
        $this->assertSame(6, $usersPage2->count());
    }

    public function test_admin_can_disable_a_user(): void
    {
        $admin = $this->admin();
        $anna = $this->member('Anna Active', 'anna@example.test', true);

        $response = $this->actingAs($admin)->patch(route('admin.users.toggle-status', $anna));

        $response->assertRedirect();
        $response->assertSessionHas('status', function (string $status): bool {
            return str_contains($status, 'Anna Active');
        });
        $this->assertFalse($anna->fresh()->is_active);
    }

    public function test_admin_can_enable_a_disabled_user(): void
    {
        $admin = $this->admin();
        $dan = $this->member('Dan Disabled', 'dan@example.test', false);

        $response = $this->actingAs($admin)->patch(route('admin.users.toggle-status', $dan));

        $response->assertRedirect();
        $this->assertTrue($dan->fresh()->is_active);
    }

    public function test_admin_cannot_disable_themselves(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->patch(route('admin.users.toggle-status', $admin));

        $response->assertForbidden();
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_normal_user_cannot_toggle_status(): void
    {
        $user = $this->member('Regular User', 'regular@example.test', true);
        $anna = $this->member('Anna Active', 'anna@example.test', true);

        $response = $this->actingAs($user)->patch(route('admin.users.toggle-status', $anna));

        $response->assertForbidden();
        $this->assertTrue($anna->fresh()->is_active);
    }

    public function test_guest_cannot_toggle_status(): void
    {
        $anna = $this->member('Anna Active', 'anna@example.test', true);

        $response = $this->patch(route('admin.users.toggle-status', $anna));

        $response->assertRedirect(route('login'));
        $this->assertTrue($anna->fresh()->is_active);
    }

    public function test_a_disabled_user_is_blocked_on_the_next_request(): void
    {
        $admin = $this->admin();
        $anna = $this->member('Anna Active', 'anna@example.test', true);

        $this->actingAs($anna)->get(route('dashboard'))->assertOk();

        $this->actingAs($admin)->patch(route('admin.users.toggle-status', $anna));
        $this->assertFalse($anna->fresh()->is_active);

        $this->actingAs($anna->fresh())
            ->get(route('dashboard'))
            ->assertRedirect(route('account.disabled'));

        $this->assertGuest();
    }
}
