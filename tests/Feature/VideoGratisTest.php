<?php

namespace Tests\Feature;

use App\Livewire\Landing;
use App\Services\Clips\Store\ClipRecord;
use App\Services\Clips\Store\ClipStore;
use App\Services\Leads\VideoGratis;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Session;
use Livewire\Livewire;
use Tests\TestCase;

/** "Quer um vídeo 100% gratuito para o seu imóvel?": the DM link, then one tap in the ready email cleans it. */
class VideoGratisTest extends TestCase
{
    use RefreshDatabase;

    private const ANUNCIO = 'https://www.remax.pt/pt/imoveis/apartamento-t2/123456';

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('contentmachine.stripe.links', ['avulso' => '', 'pack10' => 'https://buy.stripe.com/pack10', 'pack20' => '', 'primeiro' => '', 'limpo' => 'https://buy.stripe.com/limpo', 'pack5' => '']);
        $this->travelTo('2026-12-03 10:00:00');
    }

    /** Asks for the video (as someone arriving by $link, or not) and renders it with the watermark. */
    private function pedirEFazer(?string $link = '/gratis-ig', string $email = 'ana@exemplo.pt', string $anuncio = self::ANUNCIO): object
    {
        Queue::fake();
        Session::forget('lead_id');
        if ($link) {
            $this->get($link)->assertRedirect();
        }
        Livewire::test(Landing::class)->set(['anuncio' => $anuncio, 'emailVideo' => $email])->call('pedir')->assertHasNoErrors();
        $lead = DB::table('leads')->where('anuncio', $anuncio)->sole();
        $dir = sys_get_temp_dir().'/cm-gratis-'.uniqid();
        @mkdir($dir, 0777, true);
        file_put_contents("$dir/clip.mp4", 'MARCA');
        app(ClipStore::class)->find($lead->clip_id)->update(['status' => ClipRecord::STATUS_DONE, 'output_path' => "$dir/clip.mp4"]);

        return DB::table('leads')->find($lead->id);
    }

    private function mensagens(): array
    {
        return collect(app('mailer')->getSymfonyTransport()->messages()->all())->map->getOriginalMessage()->all();
    }

    public function test_the_dm_link_tags_the_visit_and_the_video(): void
    {
        $this->get('/gratis-ig')->assertRedirectContains('/video-gratis?utm_source=instagram&utm_medium=organico&utm_campaign=gratis-dez-2026');
        $this->get('/gratis-fb')->assertRedirectContains('utm_source=facebook');

        $lead = $this->pedirEFazer();
        $this->assertSame('gratis-dez-2026', $lead->gratis);
        $this->assertTrue(VideoGratis::pendente($lead));
    }

    public function test_the_ready_email_asks_to_confirm_instead_of_paying_and_the_tap_cleans_the_video_and_signs_in(): void
    {
        $lead = $this->pedirEFazer();
        Artisan::call('leads:atualizar');
        $emails = $this->mensagens();
        $this->assertCount(1, $emails);
        $this->assertStringContainsString('confirme o email', $emails[0]->getSubject());
        $html = $emails[0]->getHtmlBody();
        $this->assertStringContainsString('Confirmar email e receber sem marca d’água', $html);
        $this->assertStringNotContainsString('buy.stripe.com', $html);
        preg_match('#href="([^"]*/gratis/'.$lead->id.'/confirmar[^"]*)"#', $html, $m);
        $this->assertNotEmpty($m);

        // The ready screen says the same, with no payment.
        session(['lead_id' => $lead->id]);
        Livewire::test(Landing::class)->assertSee('Confirme o seu email e fica sem marca d’água.')->assertSee('ana@exemplo.pt')
            ->assertDontSee('Quero só este · 10 €')->call('reenviarGratis')->assertSee('Email enviado outra vez');
        $this->assertCount(2, $this->mensagens());

        $this->get(html_entity_decode($m[1]))->assertRedirect(route('video'));
        $depois = DB::table('leads')->find($lead->id);
        $this->assertNotNull($depois->gratis_confirmado_em);
        $this->assertNotNull($depois->oferta_em);
        $this->assertNotNull($depois->user_id);
        $this->assertTrue(Auth::check());
        $this->assertSame('ana@exemplo.pt', Auth::user()->email);
        $this->assertNotNull(Auth::user()->email_verified_at);
        $clip = app(ClipStore::class)->find($lead->clip_id);
        $this->assertFalse((bool) $clip->meta['free_lead']);   // made again without the watermark
        $this->assertSame(ClipRecord::STATUS_RENDERING, $clip->status);
    }

    public function test_the_link_needs_its_signature(): void
    {
        $lead = $this->pedirEFazer();
        $this->get('/gratis/'.$lead->id.'/confirmar')->assertForbidden();
        $this->assertNull(DB::table('leads')->find($lead->id)->gratis_confirmado_em);
    }

    public function test_one_per_email_the_second_gets_the_usual_offer(): void
    {
        $primeiro = $this->pedirEFazer();
        $this->get(VideoGratis::link($primeiro))->assertRedirect();
        $this->assertNotNull(DB::table('leads')->find($primeiro->id)->gratis_confirmado_em);

        $segundo = $this->pedirEFazer('/gratis-ig', 'ANA@exemplo.pt', 'https://www.remax.pt/pt/imoveis/moradia-t4/999999');
        $this->assertFalse(VideoGratis::pendente($segundo));
        $this->assertSame('usado', app(VideoGratis::class)->confirmar($segundo));
        $this->assertNull(DB::table('leads')->find($segundo->id)->oferta_em);
    }

    public function test_without_the_campaign_link_or_after_it_ends_the_video_is_the_usual_offer(): void
    {
        $lead = $this->pedirEFazer(null);
        $this->assertNull($lead->gratis);
        $this->assertFalse(VideoGratis::pendente($lead));

        $this->travelTo('2026-12-07 10:00:00');
        $tarde = $this->pedirEFazer('/gratis-ig', 'rui@exemplo.pt', 'https://www.remax.pt/pt/imoveis/moradia-t3/555555');
        $this->assertNull($tarde->gratis);
    }
}
