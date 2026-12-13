<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** /viseu: the local service page (photography, filmed video and drone on site), with its prices and how to book. */
class ViseuTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_page_shows_the_packages_with_iva_included_and_the_first_session_offer(): void
    {
        $this->get('/viseu')->assertOk()
            ->assertSee('Fotografamos e filmamos')->assertSee('imóveis em Viseu')
            ->assertSee('Primeira sessão com 50% de desconto')
            ->assertSee('75 €')->assertSee('135 €')->assertSee('185 €')->assertSee('235 €')
            ->assertSee('Todos os preços incluem IVA')->assertDontSee('+ IVA')
            ->assertSee('Reel para redes sociais')
            ->assertSee('Viseu e')->assertSee('Mangualde')->assertSee('Tondela');
    }

    public function test_every_booking_button_opens_whatsapp_and_the_page_is_linked_and_indexed(): void
    {
        $html = $this->get('/viseu')->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('/viseu').'">', false)
            ->assertSee('href="tel:+351961580861"', false)
            ->getContent();
        $this->assertSame(7, substr_count($html, 'href="https://wa.me/351961580861?text='), 'the banner, the header, the hero, the three packages and the closing button');
        $this->assertStringNotContainsString('data-wa', $html);

        $this->get('/')->assertOk()->assertSee('href="'.route('viseu').'"', false);
        $this->get('/sitemap.xml')->assertOk()->assertSee('<loc>'.url('/viseu').'</loc>', false);
    }
}
