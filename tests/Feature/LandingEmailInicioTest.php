<?php

namespace Tests\Feature;

use App\Livewire\Landing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

/** "Onde lhe enviamos o vídeo?": name and email before the listing, and one reminder to whoever leaves there. */
class LandingEmailInicioTest extends TestCase
{
    use RefreshDatabase;

    private const ANUNCIO = 'https://www.kwportugal.pt/pt/Imovel/Venda/Moradia/Setubal/Setubal/Azeitao/75048/KWPT-039614';

    private function mensagens(): array
    {
        return app('mailer')->getSymfonyTransport()->messages()->all();
    }

    public function test_the_email_comes_before_the_listing_and_goes_with_the_video(): void
    {
        Queue::fake();
        Livewire::withQueryParams(['agencia' => 'kw'])->test(Landing::class)
            ->assertSee('Onde lhe enviamos o vídeo?')
            ->call('comecar')->assertHasErrors(['nomeInicio' => 'required', 'emailInicio' => 'required'])
            ->set(['nomeInicio' => 'Ana  Costa', 'emailInicio' => 'nao-e-email'])->call('comecar')->assertHasErrors(['emailInicio' => 'email'])
            ->set(['emailInicio' => ' Ana@Example.com ', 'marketing' => true])->call('comecar')->assertHasNoErrors()
            ->assertSee('Qual é o imóvel?')->assertSet('emailVideo', 'ana@example.com')
            ->call('mudarModo', 'link')->set('anuncio', self::ANUNCIO)->call('pedir')->assertHasNoErrors()
            ->assertDontSee('Quer recebê-lo também por email?');

        $this->assertSame(['nome' => 'Ana Costa', 'email' => 'ana@example.com', 'agencia' => 'kw'], session('inicio'));
        $ev = DB::table('landing_eventos')->where('tipo', 'email-inicio')->sole();
        $this->assertSame(['kw', 'ana@example.com', 'Ana Costa'], [$ev->agencia, $ev->email, $ev->nota]);
        $this->assertSame(Landing::MARKETING, DB::table('landing_eventos')->where('tipo', 'inicio-marketing')->value('nota'));
        $lead = DB::table('leads')->sole();
        $this->assertSame('ana@example.com', $lead->email_video);
        $this->assertSame('ana@example.com', $lead->email);
        $this->assertNotNull($lead->marketing_em);
    }

    public function test_without_the_box_ticked_no_marketing_consent_is_kept(): void
    {
        Queue::fake();
        Livewire::withQueryParams(['agencia' => 'kw'])->test(Landing::class)
            ->set(['nomeInicio' => 'Rui Lopes', 'emailInicio' => 'rui@example.com'])->call('comecar')
            ->call('mudarModo', 'link')->set('anuncio', self::ANUNCIO)->call('pedir')->assertHasNoErrors();
        $lead = DB::table('leads')->sole();
        $this->assertSame('rui@example.com', $lead->email_video);
        $this->assertNull($lead->marketing_em);
        $this->assertFalse(DB::table('landing_eventos')->where('tipo', 'inicio-marketing')->exists());
    }

    public function test_whoever_leaves_after_the_email_gets_one_reminder_an_hour_later(): void
    {
        $evento = fn (string $email, int $minutos) => DB::table('landing_eventos')->insertGetId([
            'tipo' => 'email-inicio', 'agencia' => 'remax', 'email' => $email, 'nota' => 'ana costa', 'created_at' => now()->subMinutes($minutos),
        ]);
        $evento('ana@example.com', 90);
        $evento('cedo@example.com', 20);           // too soon
        $evento('velho@example.com', 60 * 72);     // too old
        $evento('fez@example.com', 90);            // made a video
        DB::table('leads')->insert(['anuncio' => self::ANUNCIO, 'projeto' => 'p', 'email_video' => 'Fez@example.com', 'ip' => '1.1.1.1', 'consentimento_em' => now(), 'created_at' => now(), 'updated_at' => now()]);

        $this->artisan('leads:lembrar-inicio')->assertSuccessful();
        $this->assertCount(0, $this->mensagens());   // lists only

        $this->artisan('leads:lembrar-inicio --enviar')->expectsOutputToContain('1 emails enviados')->assertSuccessful();
        $enviados = $this->mensagens();
        $this->assertCount(1, $enviados);
        $email = $enviados[0]->getOriginalMessage();
        $this->assertSame('ana@example.com', $email->getTo()[0]->getAddress());
        $this->assertStringContainsString('Olá Ana', $email->getHtmlBody());
        $this->assertStringContainsString('da RE/MAX', $email->getHtmlBody());
        $this->assertStringContainsString('retomar=', $email->getHtmlBody());
        $this->assertStringNotContainsString('ana%40example.com', $email->getHtmlBody());

        // Once per address.
        $this->artisan('leads:lembrar-inicio --enviar')->expectsOutputToContain('0 emails enviados');
        $this->assertCount(1, $this->mensagens());
    }

    public function test_the_reminder_link_opens_the_page_with_the_email_already_given(): void
    {
        $id = DB::table('landing_eventos')->insertGetId(['tipo' => 'email-inicio', 'agencia' => 'kw', 'email' => 'ana@example.com', 'nota' => 'Ana Costa', 'created_at' => now()]);
        $this->get(URL::temporarySignedRoute('video', now()->addDay(), ['retomar' => $id, 'agencia' => 'kw']))
            ->assertOk()->assertSee('Qual é o imóvel?')->assertDontSee('Onde lhe enviamos o vídeo?');
        $this->assertSame('ana@example.com', session('inicio.email'));

        // A tampered link is just the page.
        session()->flush();
        $this->get('/video-gratis?agencia=kw&retomar='.$id)->assertOk()->assertSee('Onde lhe enviamos o vídeo?');
        $this->assertNull(session('inicio'));
    }
}
