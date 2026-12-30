<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PagesTest extends TestCase
{
    public static function publicPages(): array
    {
        return self::rows(['/', '/login', '/register', '/password/reset', '/help', '/marketplace', '/marketplace?q=mewtwo&grader=psa&max=1000&sort=price_asc',
            '/marketplace?q=nothing-matches', '/prices', '/prices?q=char&set=celebration-classic', '/prices?q=nothing-matches', '/prices/1', '/collectors/2']);
    }

    public static function privatePages(): array
    {
        return self::rows(['/vault', '/vault?range=1m&grader=raw&sort=name', '/vault?q=nothing-matches', '/vault/1', '/vault/1/edit', '/vault/add', '/vault/add?card=5',
            '/marketplace?tab=offers', '/marketplace?tab=wishlist', '/marketplace?tab=mine', '/account', '/notifications']);
    }

    private static function rows(array $urls): array
    {
        return array_combine($urls, array_map(fn ($u) => [$u], $urls));
    }

    #[DataProvider('publicPages')]
    public function test_public_page_opens_for_guests(string $url): void
    {
        $this->get($url)->assertOk();
    }

    #[DataProvider('privatePages')]
    public function test_private_page_opens_only_after_sign_in(string $url): void
    {
        $this->get($url)->assertRedirect('/login');
        $this->actingAs($this->user('alex'))->get($url)->assertOk();
    }

    public function test_unknown_pages_show_the_404_page(): void
    {
        $this->get('/nope')->assertNotFound()->assertSee('find that page');
    }

    public function test_every_page_works_for_a_collector_with_an_empty_vault(): void
    {
        $this->actingAs(\App\Models\User::factory()->create());
        foreach (['/', '/vault', '/vault/add', '/marketplace', '/marketplace?tab=offers', '/marketplace?tab=wishlist', '/marketplace?tab=mine', '/notifications', '/account', '/prices/1'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
