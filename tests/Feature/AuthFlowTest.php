<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_open_login_and_register(): void
    {
        $this->get(route('login'))->assertOk();
        $this->get(route('register'))->assertOk();
    }

    public function test_guest_opening_dashboard_is_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_active_admin_logging_in_is_redirected_to_admin_dashboard_and_is_authenticated(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $response = $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_active_normal_user_logging_in_is_redirected_to_dashboard(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_returns_to_login_with_email_error_and_user_is_not_authenticated(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_inactive_user_with_correct_password_is_redirected_to_account_disabled_and_is_not_authenticated(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => false,
        ]);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('account.disabled'));
        $this->assertGuest();
    }

    public function test_inactive_user_with_wrong_password_gets_generic_email_error(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => false,
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_registering_with_valid_data_creates_user_stores_hashed_password_logs_in_and_redirects(): void
    {
        $plainPassword = 'Str0ng-Passw0rd!';

        $response = $this->post(route('register.store'), [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => $plainPassword,
        ]);

        $response->assertRedirect(route('dashboard'));

        $user = User::where('email', 'jane@example.com')->first();
        $this->assertNotNull($user);
        $this->assertNotEquals($plainPassword, $user->password);
        $this->assertTrue(Hash::check($plainPassword, $user->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_registering_with_existing_email_fails_with_email_error_and_creates_no_second_user(): void
    {
        User::factory()->create([
            'email' => 'existing@example.com',
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $this->assertDatabaseCount('users', 1);

        $response = $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Another Name',
            'email' => 'existing@example.com',
            'password' => 'Str0ng-Passw0rd!',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }

    public function test_registering_with_short_password_fails_with_password_error(): void
    {
        $response = $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => '123',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_normal_user_opening_admin_users_gets_403(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('admin.users.index'));

        $response->assertForbidden();
    }

    public function test_authenticated_user_can_post_logout_and_is_logged_out_and_redirected_to_home(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('home'));
        $this->assertGuest();
    }
}
