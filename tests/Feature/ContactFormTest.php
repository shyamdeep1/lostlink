<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_page_opens_for_guests_and_users(): void
    {
        $this->get(route('contact'))->assertOk();

        $user = User::factory()->create(['is_active' => true]);
        $this->actingAs($user)->get(route('contact'))->assertOk();
    }

    public function test_a_guest_can_send_a_message(): void
    {
        $response = $this->post(route('contact.store'), [
            'name' => 'Jane Doe',
            'email' => 'jane@example.test',
            'message' => 'Hello team, I lost my wallet near the station.',
        ]);

        $response->assertRedirect(route('contact'));
        $response->assertSessionHas('status', 'Thank you. Your message was received.');

        $this->assertSame(1, ContactMessage::count());
        $message = ContactMessage::first();
        $this->assertNull($message->user_id);
        $this->assertSame('Jane Doe', $message->name);
        $this->assertSame('jane@example.test', $message->email);
    }

    public function test_a_signed_in_message_keeps_the_user_and_the_form_is_prefilled(): void
    {
        $user = User::factory()->create([
            'name' => 'Alex Member',
            'email' => 'alex@example.test',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->post(route('contact.store'), [
                'name' => 'Alex Member',
                'email' => 'alex@example.test',
                'message' => 'Can you help me check on a report I submitted?',
            ])
            ->assertRedirect(route('contact'));

        $this->assertSame(1, ContactMessage::count());
        $this->assertSame($user->id, ContactMessage::first()->user_id);

        $this->actingAs($user)
            ->get(route('contact'))
            ->assertOk()
            ->assertSee('value="'.$user->email.'"', false);
    }

    public function test_validation_rejects_bad_input(): void
    {
        $this->from(route('contact'))
            ->post(route('contact.store'), [
                'name' => '',
                'email' => '',
                'message' => '',
            ])
            ->assertSessionHasErrors(['name', 'email', 'message']);

        $this->from(route('contact'))
            ->post(route('contact.store'), [
                'name' => 'Jane Doe',
                'email' => 'not-an-email',
                'message' => 'Valid message text here.',
            ])
            ->assertSessionHasErrors('email');

        $this->from(route('contact'))
            ->post(route('contact.store'), [
                'name' => 'Jane Doe',
                'email' => 'jane@example.test',
                'message' => 'Too short',
            ])
            ->assertSessionHasErrors('message');

        $this->assertSame(0, ContactMessage::count());
    }

    public function test_a_too_long_message_is_rejected(): void
    {
        $this->from(route('contact'))
            ->post(route('contact.store'), [
                'name' => 'Jane Doe',
                'email' => 'jane@example.test',
                'message' => str_repeat('a', 2001),
            ])
            ->assertSessionHasErrors('message');

        $this->assertSame(0, ContactMessage::count());
    }

    public function test_the_form_is_rate_limited(): void
    {
        $payload = [
            'name' => 'Jane Doe',
            'email' => 'jane@example.test',
            'message' => 'This is a valid contact message.',
        ];

        for ($i = 1; $i <= 5; $i++) {
            $this->post(route('contact.store'), $payload)
                ->assertRedirect(route('contact'));
        }

        $this->post(route('contact.store'), $payload)
            ->assertStatus(429);

        $this->assertSame(5, ContactMessage::count());
    }

    public function test_old_input_is_escaped(): void
    {
        $response = $this->from(route('contact'))
            ->followingRedirects()
            ->post(route('contact.store'), [
                'name' => '<b>x</b>',
                'email' => 'not-an-email',
                'message' => 'Valid long enough message.',
            ]);

        $response->assertOk();
        $response->assertDontSee('<b>x</b>', false);
        $response->assertSee('&lt;b&gt;x&lt;/b&gt;', false);
    }

    public function test_the_form_posts_to_the_right_route_with_a_csrf_token(): void
    {
        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('action="'.route('contact.store').'"', false)
            ->assertSee('name="_token"', false);
    }
}
