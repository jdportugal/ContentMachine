<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\RealEstate\GreenWindowsListingScraper;
use App\Services\RealEstate\ListingScraper;
use App\Services\Themes\ThemeRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Green Windows (greenwindows.pt): read like the other agencies, but only for the accounts in contentmachine.portais_privados. */
class GreenWindowsTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'https://www.greenwindows.pt/anuncios/venda/127-moradia-t6';

    private const HTML = <<<'HTML'
    <html><head><title>Moradia T6 - Viseu - Santa Comba Dão - Green Windows</title></head><body>
    <section class="pb-4"><div class="container"><div class="row mb-3">
    <div class="col-8 mb-4"><h1 class="page-title"><strong>Moradia T6</strong></h1>
    <span class="yellow"><i class="fas fa-map-marker-alt yellow"></i> São João de Areias, Santa Comba Dão, Viseu</span></div>
    <div class="col mb-4 text-end"><h3><strong>490.000 €</strong></h3><span class="yellow">Referência: 39</span></div>
    <div class="col-md-8 mb-4"><div class="row mb-5"><div class="col-md-12 mb-4"><div class="cont-box pb-3 pt-3 px-3"><div class="fotorama">
    <img src="/images/anuncios/aaa.webp?dtmod=2026-11-30 10:55:39" data-caption="">
    <img src="/images/anuncios/bbb.jpeg?dtmod=2026-11-30 10:55:39" data-caption="">
    <img src="/images/anuncios/bbb.jpeg?dtmod=2026-11-30 10:55:39" data-caption="">
    </div></div></div></div>
    <div class="row mb-3"><div class="col-md-12 mb-3"><span class="titulo">Características <span class="yellow">do imóvel</span></span></div>
    <div class="col-md-12 mb-5"><div class="cont-box"><div class="row">
    <div class="col-6 col-md-3 mb-4">Tipologia: <strong>T6</strong></div>
    <div class="col-6 col-md-3 mb-4">WC: <strong>5</strong></div>
    <div class="col-6 col-md-3 mb-4">Área Bruta: <strong>320 m2</strong></div>
    <div class="col-6 col-md-3 mb-4">Área Terreno: <strong>1.641 m2</strong></div>
    <div class="col-6 col-md-3 mb-4">Condição: <strong>Novo</strong></div>
    </div></div></div>
    <div class="col-md-12 mb-5"><div class="cont-box"><h3></h3><ul>
    <li class="x"><span>Tipo: Moradia T6 (6 quartos)</span></li><li class="x"><span>Salas: 2, uma delas com lareira</span></li>
    </ul><p>Em fase de acabamentos.</p></div></div></div></div>
    <div class="col-md-4"><div class="cont-box"><span class="titulo text-uppercase">Quer marcar <span class="yellow">uma visita?</span></span><hr>
    <div class="text-center pt-3"><img class="img-fluid border" src="/images/comerciais/e2d3.webp?x=1">
    <h5 class="py-4"><strong>Ricardo Cardador</strong></h5><a href="tel:965629113"><i class="fa-duotone fa-mobile"></i> 965629113</a><br>
    <small>Chamada para a rede móvel nacional</small><br><br><a href="mailto:cardador@greenwindows.pt"><i class="fa-duotone fa-envelope"></i> cardador@greenwindows.pt</a></div></div></div>
    </div></div></section>
    <div class="img-holder"><div class="flexslider anuncios"><ul class="slides"><li><img src="/images/anuncios/outro-imovel.jpeg"></li></ul></div></div>
    <footer>Green Windows · AMI 12986</footer></body></html>
    HTML;

    public function test_a_green_windows_listing_is_read(): void
    {
        $l = (new GreenWindowsListingScraper)->parse(self::HTML, self::URL);

        $this->assertSame('Moradia T6', $l['title']);
        $this->assertSame(490000, $l['price']);
        $this->assertSame(['https://www.greenwindows.pt/images/anuncios/aaa.webp', 'https://www.greenwindows.pt/images/anuncios/bbb.jpeg'], $l['photos']);
        $this->assertSame('São João de Areias, Santa Comba Dão, Viseu', $l['details']['Localização']);
        $this->assertSame('39', $l['details']['Referência']);
        $this->assertSame('Venda', $l['details']['Negócio']);
        $this->assertSame(6, $l['details']['Quartos']);
        $this->assertSame(5, $l['details']['Casas de Banho']);
        $this->assertSame(320, $l['details']['Área Bruta m²']);
        $this->assertSame(1641, $l['details']['Área Total do Lote m²']);
        $this->assertStringContainsString("Tipo: Moradia T6 (6 quartos)\nSalas: 2, uma delas com lareira", $l['description']);
        $this->assertStringContainsString('Em fase de acabamentos.', $l['description']);
        $this->assertSame('Ricardo Cardador', $l['agent']['name']);
        $this->assertSame('+351965629113', $l['agent']['phone']);
        $this->assertSame('https://www.greenwindows.pt/images/comerciais/e2d3.webp', $l['agent']['photo']);
        $this->assertSame('Green Windows', $l['agency']);
        $this->assertSame('12986', $l['ami']);
        $this->assertSame(GreenWindowsListingScraper::LOGO, $l['logo']);
    }

    public function test_only_its_accounts_and_admins_can_use_a_green_windows_link(): void
    {
        config(['contentmachine.portais_privados.greenwindows' => [hash('sha256', 'cliente-gw@exemplo.pt')]]);
        $this->assertNull(ListingScraper::portal(self::URL));   // nobody signed in (the free-video page)

        $this->actingAs(User::factory()->cliente()->create(['email' => 'outro@exemplo.pt']));
        $this->assertFalse(ListingScraper::supports(self::URL));

        $this->actingAs(User::factory()->cliente()->create(['email' => 'Cliente-GW@exemplo.pt']));
        $this->assertSame('greenwindows', ListingScraper::portal(self::URL));
        $this->assertFalse(ListingScraper::naoEImovel(self::URL));
        $this->assertTrue(ListingScraper::naoEImovel('https://www.greenwindows.pt/imoveis/quero-comprar'));
        $this->assertSame('greenwindows-premium', app(ThemeRepository::class)->forPortal(ListingScraper::portal(self::URL))->slug);

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->assertSame('greenwindows', ListingScraper::portal(self::URL));
    }

    public function test_green_windows_is_not_named_to_customers(): void
    {
        $this->assertNotContains('Green Windows', ListingScraper::NOMES);
        $this->assertStringNotContainsString('Green Windows', ListingScraper::MENSAGEM);
    }
}
