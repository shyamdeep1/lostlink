<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Tests\TestCase;

final class LanguageViewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_translation_files_have_identical_keys(): void
    {
        $en = require resource_path('lang/en/messages.php');
        $gu = require resource_path('lang/gu/messages.php');
        $hi = require resource_path('lang/hi/messages.php');

        $enDots = Arr::dot($en);
        $guDots = Arr::dot($gu);
        $hiDots = Arr::dot($hi);

        $enKeys = array_keys($enDots);
        $guKeys = array_keys($guDots);
        $hiKeys = array_keys($hiDots);

        sort($enKeys);
        sort($guKeys);
        sort($hiKeys);

        $this->assertSame($enKeys, $guKeys);
        $this->assertSame($enKeys, $hiKeys);

        foreach ($enDots as $val) {
            $this->assertNotSame('', (string) $val);
        }

        foreach ($guDots as $val) {
            $this->assertNotSame('', (string) $val);
        }

        foreach ($hiDots as $val) {
            $this->assertNotSame('', (string) $val);
        }
    }

    public function test_public_pages_render_in_gujarati_and_hindi(): void
    {
        $notFoundUrl = route('items.show', 9999);
        $urls = [
            '/',
            '/about',
            '/contact',
            '/login',
            '/register',
            '/forgot-password',
            '/account-disabled',
            $notFoundUrl,
            '/items',
        ];

        foreach (['gu', 'hi'] as $locale) {
            foreach ($urls as $url) {
                $response = $this->withSession(['locale' => $locale])->get($url);

                if ($url === $notFoundUrl) {
                    $response->assertNotFound();
                } else {
                    $response->assertOk();
                }

                $response->assertSee(trans('messages.nav.home', [], $locale));
                $response->assertSee(trans('messages.nav.sign_in', [], $locale));
            }
        }
    }

    public function test_each_translated_view_uses_its_own_strings(): void
    {
        $pages = [
            '/' => 'messages.home.hero_kicker',
            '/about' => 'messages.about.hero_kicker',
            '/contact' => 'messages.contact.say_hello',
            '/login' => 'messages.login.kicker',
            '/register' => 'messages.register.quote',
            '/forgot-password' => 'messages.forgot_password.kicker',
            '/items' => 'messages.items_index.kicker',
        ];

        foreach ($pages as $url => $key) {
            $this->withSession(['locale' => 'gu'])
                ->get($url)
                ->assertOk()
                ->assertSee(trans($key, [], 'gu'));
        }

        $this->withSession(['locale' => 'hi'])
            ->get('/')
            ->assertOk()
            ->assertSee(trans('messages.home.hero_kicker', [], 'hi'));

        $this->withSession(['locale' => 'hi'])
            ->get('/login')
            ->assertOk()
            ->assertSee(trans('messages.login.kicker', [], 'hi'));
    }
}
