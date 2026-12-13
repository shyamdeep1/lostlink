<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

final class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $email = 'user@example.test'): User
    {
        return User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
            'email' => $email,
            'password' => Hash::make('old-password-1'),
        ]);
    }

    public function test_the_forgot_password_page_opens_for_guests_only(): void
    {
        $this->get(route('password.request'))->assertOk();

        $user = $this->makeUser();
        $this->actingAs($user)
            ->get(route('password.request'))
            ->assertRedirect();
    }

    public function test_a_reset_link_is_sent_to_a_known_email(): void
    {
        Notification::fake();

        $user = $this->makeUser();

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect();

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_an_unknown_email_gets_the_same_answer_and_nothing_is_sent(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'nobody@example.test'])
            ->assertSessionHas('status', 'If an account exists for that email, we have sent a reset link.');

        Notification::assertNothingSent();
    }

    public function test_a_malformed_email_is_rejected(): void
    {
        $this->post(route('password.email'), ['email' => 'not-an-email'])
            ->assertSessionHasErrors('email');
    }

    public function test_the_reset_page_is_prefilled(): void
    {
        $this->get(route('password.reset', ['token' => 'abc123', 'email' => 'x@example.test']))
            ->assertOk()
            ->assertSee('value="abc123"', false)
            ->assertSee('value="x@example.test"', false);
    }

    public function test_a_valid_reset_changes_the_password_and_the_user_can_sign_in(): void
    {
        $user = $this->makeUser();
        $token = Password::broker()->createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password-99',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Your password was changed. You can sign in now.');

        $this->assertTrue(Hash::check('new-password-99', $user->fresh()->password));

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'new-password-99',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_an_invalid_token_is_rejected(): void
    {
        $user = $this->makeUser();

        $this->post(route('password.update'), [
            'token' => 'wrong',
            'email' => $user->email,
            'password' => 'new-password-99',
        ])->assertSessionHasErrors([
            'email' => 'This reset link is invalid or has expired.',
        ]);

        $this->assertTrue(Hash::check('old-password-1', $user->fresh()->password));
    }

    public function test_a_weak_password_is_rejected(): void
    {
        $user = $this->makeUser();
        $token = Password::broker()->createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'abc',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('old-password-1', $user->fresh()->password));
    }

    public function test_a_token_cannot_be_used_twice(): void
    {
        $user = $this->makeUser();
        $token = Password::broker()->createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password-99',
        ])->assertRedirect(route('login'));

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'another-password-100',
        ])->assertSessionHasErrors('email');
    }

    public function test_the_login_page_shows_the_success_message(): void
    {
        $user = $this->makeUser();
        $token = Password::broker()->createToken($user);

        $this->followingRedirects()
            ->post(route('password.update'), [
                'token' => $token,
                'email' => $user->email,
                'password' => 'new-password-99',
            ])
            ->assertSee('Your password was changed. You can sign in now.');
    }

    public function test_the_reset_page_renders_in_gujarati_and_hindi(): void
    {
        foreach (['gu', 'hi'] as $locale) {
            $this->withSession(['locale' => $locale])
                ->get(route('password.reset', ['token' => 'abc123']))
                ->assertOk()
                ->assertSee(trans('messages.reset_password.kicker', [], $locale));
        }
    }
}
