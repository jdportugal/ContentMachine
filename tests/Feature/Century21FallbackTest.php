<?php

namespace Tests\Feature;

use App\Services\RealEstate\Century21ListingScraper;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

/** "Videos cannot fail": a Century 21 page we cannot read falls back to their listings API by reference. */
class Century21FallbackTest extends TestCase
{
    private function api(array $data): array
    {
        return ['data' => $data, 'total' => count($data)];
    }

    public function test_a_page_without_the_listing_is_read_from_the_api(): void
    {
        Http::fake([
            'www.century21.pt/ref/*' => Http::response('<html><head><meta property="og:title" content="x"></head></html>'),
            'century21.pt/api/properties*' => Http::response($this->api([[
                'reference' => 'C0500-00238', 'asset_type' => 'apartment', 'ad_type' => 'sell', 'price' => 330000,
                'title' => ['pt' => 'T3 Duplex Renovado em Mem Martins'], 'number_of_rooms' => 3,
                'images' => ['https://images.century21.pt/a/1.jpg', 'https://images.century21.pt/a/2.jpg'],
                'agent' => ['name' => 'Liliana Santos', 'phone' => '+351926356670', 'image' => 'https://x/l.jpg'],
                'agency' => ['name' => 'CENTURY 21 Best Choice', 'license_number' => '22373'],
            ]])),
        ]);

        $l = (new Century21ListingScraper)->scrape('https://www.century21.pt/ref/C0500-00238');

        $this->assertSame(['https://images.century21.pt/a/1.jpg', 'https://images.century21.pt/a/2.jpg'], $l['photos']);
        $this->assertSame('T3 Duplex Renovado em Mem Martins', $l['title']);
        $this->assertSame('Liliana Santos', $l['agent']['name']);
        $this->assertSame('CENTURY 21 Best Choice', $l['agency']);
        $this->assertSame(330000, $l['price']);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'reference=C0500-00238'));
    }

    public function test_when_the_api_has_no_such_listing_the_error_stays(): void
    {
        Http::fake([
            'www.century21.pt/*' => Http::response('<html></html>'),
            'century21.pt/api/properties*' => Http::response($this->api([['reference' => 'OUTRA-00001', 'images' => ['x']]])),
        ]);

        $this->expectException(RuntimeException::class);
        (new Century21ListingScraper)->scrape('https://www.century21.pt/ref/C0500-00238');
    }

    public function test_a_page_that_fails_to_load_also_falls_back(): void
    {
        Http::fake([
            'www.century21.pt/*' => Http::response('', 503),
            'century21.pt/api/properties*' => Http::response($this->api([['reference' => 'C0544-00307', 'title' => ['pt' => 'Moradia T4'], 'images' => ['https://images.century21.pt/a/9.jpg']]])),
        ]);

        $this->assertSame(['https://images.century21.pt/a/9.jpg'], (new Century21ListingScraper)->scrape('https://www.century21.pt/ref/C0544-00307')['photos']);
    }
}
