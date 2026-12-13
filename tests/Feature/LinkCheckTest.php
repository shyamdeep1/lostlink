<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class LinkCheckTest extends TestCase
{
    use RefreshDatabase;

    private function createItem(): Item
    {
        $owner = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $category = Category::firstOrCreate(
            ['name' => 'General'],
            ['icon' => 'tag']
        );

        return $owner->items()->create([
            'category_id' => $category->id,
            'type' => ItemType::Lost,
            'title' => 'Silver Keyring',
            'description' => 'Lost near the central park bench.',
            'location' => 'Central Park',
            'lat' => null,
            'lng' => null,
            'date_occurred' => today()->toDateString(),
            'status' => ItemStatus::Active,
        ]);
    }

    /**
     * @param  array<int, string>  $startPages
     */
    private function assertLinksOk(array $startPages, ?User $actingUser = null): void
    {
        $links = [];
        $appUrl = rtrim((string) config('app.url'), '/');
        $failures = [];

        foreach ($startPages as $sourceUrl) {
            $request = $actingUser ? $this->actingAs($actingUser) : $this;
            $response = $request->get($sourceUrl);
            $status = $response->getStatusCode();

            if (! in_array($status, [200, 301, 302], true)) {
                $failures[] = "{$sourceUrl} => (start page) => {$status}";

                continue;
            }

            $html = $response->getContent();
            if ($html === false) {
                continue;
            }

            preg_match_all('/<a\b[^>]*\bhref\s*=\s*["\']([^"\']*)["\']/i', $html, $matches);

            foreach ($matches[1] as $rawHref) {
                $href = trim(html_entity_decode($rawHref, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

                if (
                    $href === ''
                    || str_starts_with($href, '#')
                    || str_starts_with(strtolower($href), 'mailto:')
                    || str_starts_with(strtolower($href), 'tel:')
                ) {
                    continue;
                }

                $withoutFragment = explode('#', $href, 2)[0];
                if ($withoutFragment === '') {
                    continue;
                }

                if (str_starts_with($withoutFragment, '/') && ! str_starts_with($withoutFragment, '//')) {
                    $path = $withoutFragment;
                } elseif (
                    $appUrl !== ''
                    && (
                        $withoutFragment === $appUrl
                        || str_starts_with($withoutFragment, $appUrl.'/')
                        || str_starts_with($withoutFragment, $appUrl.'?')
                    )
                ) {
                    $path = substr($withoutFragment, strlen($appUrl));
                    if ($path === '' || str_starts_with($path, '?')) {
                        $path = '/'.$path;
                    }
                } else {
                    continue;
                }

                if (str_contains($path, '/notifications/') || str_contains($path, '/logout')) {
                    continue;
                }

                if (! array_key_exists($path, $links)) {
                    $links[$path] = $sourceUrl;
                }
            }
        }

        foreach ($links as $path => $sourceUrl) {
            $request = $actingUser ? $this->actingAs($actingUser) : $this;
            $status = $request->get($path)->getStatusCode();

            if (! in_array($status, [200, 301, 302], true)) {
                $failures[] = "{$sourceUrl} => {$path} => {$status}";
            }
        }

        $this->assertSame([], $failures, implode("\n", $failures));
    }

    public function test_guest(): void
    {
        $item = $this->createItem();

        $homeResponse = $this->get(route('home'));
        $homeResponse->assertOk();
        $homeResponse->assertSee('name="q"', false);
        $homeResponse->assertSee('#steps-title', false);

        $html = (string) $homeResponse->getContent();
        $this->assertSame(1, preg_match('/<input\b[^>]*id="item-search"[^>]*>/i', $html, $inputMatch));
        $this->assertStringNotContainsString('readonly', $inputMatch[0]);

        $this->assertLinksOk([
            route('home'),
            route('about'),
            route('contact'),
            route('login'),
            route('register'),
            route('password.request'),
            route('items.index'),
            route('items.show', $item),
        ]);
    }

    public function test_user(): void
    {
        $item = $this->createItem();
        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $this->assertLinksOk([
            route('dashboard'),
            route('my-posts'),
            route('profile.show'),
            route('profile.edit'),
            route('claims.mine'),
            route('chat.group'),
            route('items.create.lost'),
            route('items.create.found'),
            route('items.show', $item),
        ], $user);
    }

    public function test_admin(): void
    {
        $this->createItem();
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $this->assertLinksOk([
            route('admin.dashboard'),
            route('admin.users.index'),
            route('admin.posts.index'),
        ], $admin);
    }
}
