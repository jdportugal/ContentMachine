<?php

namespace Tests\Feature;

use App\Livewire\Landing;
use App\Services\Clips\Store\ClipRecord;
use App\Services\Clips\Store\ClipStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Session;
use Livewire\Livewire;
use Tests\TestCase;

/** The video-ready email and card: the packs first (with this video clean), the single clean video (20 €) last. */
class VideoProntoTest extends TestCase
{
    use RefreshDatabase;

    private const ANUNCIO = 'https://www.remax.pt/pt/imoveis/apartamento-t2/123456';

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('contentmachine.stripe.links', ['avulso' => 'https://buy.stripe.com/avulso', 'pack10' => 'https://buy.stripe.com/pack10', 'pack20' => '', 'primeiro' => 'https://buy.stripe.com/primeiro', 'limpo' => 'https://buy.stripe.com/limpo', 'pack5' => 'https://buy.stripe.com/pack5']);
    }

    /** Asks for the video (with $email in the optional box) and renders it. */
    private function pedirEFazer(string $email = '', string $anuncio = self::ANUNCIO): object
    {
        Queue::fake();
        Session::forget('lead_id');
        Livewire::test(Landing::class)->set(['anuncio' => $anuncio, 'emailVideo' => $email])->call('pedir')->assertHasNoErrors();
        $lead = DB::table('leads')->where('anuncio', $anuncio)->sole();
        $dir = sys_get_temp_dir().'/cm-pronto-'.uniqid();
        @mkdir($dir, 0777, true);
        file_put_contents("$dir/clip.mp4", 'MARCA');
        app(ClipStore::class)->find($lead->clip_id)->update(['status' => ClipRecord::STATUS_DONE, 'output_path' => "$dir/clip.mp4"]);

        return $lead;
    }

    private function mensagens(): array
    {
        return collect(app('mailer')->getSymfonyTransport()->messages()->all())->map->getOriginalMessage()->all();
    }

    public function test_the_ready_email_goes_once_with_the_video_and_the_offer_but_not_the_invite(): void
    {
        $this->travelTo('2026-12-01 10:00:00');   // the invite is offered after a purchase now (Convites::CORTE)
        $lead = $this->pedirEFazer('Ana@Exemplo.pt');
        $this->assertSame('ana@exemplo.pt', $lead->email_video);
        $this->assertSame('ana@exemplo.pt', $lead->convite_email);

        Artisan::call('leads:atualizar');
        Artisan::call('leads:atualizar');   // once only

        $enviados = $this->mensagens();
        $this->assertCount(1, $enviados);
        $this->assertSame('O vídeo do seu imóvel está pronto', $enviados[0]->getSubject());
        $this->assertSame('ana@exemplo.pt', $enviados[0]->getTo()[0]->getAddress());
        $html = $enviados[0]->getHtmlBody();
        $this->assertStringContainsString('/v/'.$lead->id, $html);
        $this->assertStringContainsString('https://buy.stripe.com/limpo?client_reference_id=lead-'.$lead->id, $html);
        $this->assertStringContainsString('https://buy.stripe.com/pack10?client_reference_id=lead-'.$lead->id, $html);
        $this->assertStringContainsString('https://buy.stripe.com/pack5?client_reference_id=lead-'.$lead->id, $html);
        $this->assertStringContainsString('10 € por vídeo, −50%', $html);
        $this->assertStringNotContainsString('10 €</strong>', $html);
        $this->assertStringNotContainsString('convite=', $html);
        $this->assertStringNotContainsString('Ou grátis', $html);
        $this->assertNotNull(DB::table('leads')->find($lead->id)->aviso_pronto_em);
    }

    public function test_no_email_without_an_address_and_the_card_offers_10_euros_beside_the_pack(): void
    {
        $lead = $this->pedirEFazer();
        Artisan::call('leads:atualizar');
        $this->assertCount(0, $this->mensagens());

        session(['lead_id' => $lead->id]);
        Livewire::test(Landing::class)
            ->assertSee('Gostou? Faça isto em todos os seus imóveis.')
            ->assertSeeInOrder(['PACK 10 · MAIS ESCOLHIDO', '100 €', '10 € por vídeo', '−50%', 'PACK 5', '60 €', '12 € por vídeo', '−40%', 'Só este vídeo, sem marca d’água · 20 €'])
            ->assertSee('https://buy.stripe.com/pack10?client_reference_id=lead-'.$lead->id, false)
            ->assertSee('https://buy.stripe.com/pack5?client_reference_id=lead-'.$lead->id, false)
            ->assertSee('https://buy.stripe.com/limpo?client_reference_id=lead-'.$lead->id, false)
            ->assertDontSee('Tirar a marca d’água · 10 €');
    }

    public function test_earlier_videos_get_the_email_on_request_only(): void
    {
        $lead = $this->pedirEFazer();
        DB::table('leads')->where('id', $lead->id)->update(['pronto_em' => now(), 'email' => 'rui@exemplo.pt']);   // ready before the email existed

        Artisan::call('leads:avisar-prontos');
        $this->assertStringContainsString('rui@exemplo.pt', Artisan::output());
        $this->assertCount(0, $this->mensagens());

        Artisan::call('leads:avisar-prontos', ['--enviar' => true]);
        $this->assertCount(1, $this->mensagens());
        Artisan::call('leads:avisar-prontos', ['--enviar' => true]);
        $this->assertCount(1, $this->mensagens());
    }
}
