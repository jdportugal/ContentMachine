<?php

namespace Tests\Feature;

use App\Jobs\Clips\ImportListingJob;
use App\Jobs\Clips\RenderJob;
use App\Livewire\Imoveis;
use App\Livewire\Landing;
use App\Services\Clips\Store\ClipRecord;
use App\Services\Clips\Contracts\RemotionRenderer;
use App\Services\Clips\Store\ClipStore;
use App\Services\RealEstate\ListingScraper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

/** The public free-video landing page, its email delivery, and the agent portal. */
class LeadsTest extends TestCase
{
    use RefreshDatabase;

    private const ANUNCIO = 'https://www.remax.pt/pt/imoveis/apartamento-t2/123456';

    private function pedir(array $campos = [])
    {
        return Livewire::test(Landing::class)
            ->set($campos + ['anuncio' => self::ANUNCIO, 'consentimento' => true])
            ->call('pedir');
    }

    public function test_the_landing_page_is_public(): void
    {
        // First the question and nothing else; the form, prices and the rest are on the agency's page.
        $this->get('/video-gratis')->assertOk()->assertSee('O vídeo do seu imóvel')->assertSee('Em que agência trabalha?')->assertDontSee('Peça o seu vídeo grátis')->assertDontSee('Perguntas frequentes')->assertDontSee('Oferta de lançamento');
        // Then where to send the video, before anything about the listing.
        $this->get('/video-gratis?agencia=remax')->assertOk()->assertSee('Onde lhe enviamos o vídeo?')->assertSee('Ver os meus imóveis')
            ->assertDontSee('Qual é o imóvel?')->assertDontSee('Perguntas frequentes');
    }

    public function test_the_demo_listing_has_a_page_and_reads_without_fetching(): void
    {
        $this->get('/demo/moradia-lajeosa')->assertOk()->assertSee('Moradia T3')->assertSee('295 000 €')->assertSee('media/demo/moradia-lajeosa/01-fachada.png');
        $this->get('/demo/nope')->assertNotFound();

        $url = url('/demo/moradia-lajeosa');
        $this->assertTrue(ListingScraper::supports($url));
        $this->assertSame('demo', ListingScraper::portal($url));
        $this->assertFalse(ListingScraper::supports('https://example.com/demo/moradia-lajeosa'));

        $listing = app(ListingScraper::class)->scrape($url);
        $this->assertSame('Imocena', $listing['agency']);
        $this->assertCount(14, $listing['photos']);
        $this->assertStringEndsWith('/media/demo/moradia-lajeosa/01-fachada.png', $listing['photos'][0]);
        $this->assertSame('295 000 €', $listing['details']['Preço']);
    }

    public function test_the_link_alone_starts_the_listing_import(): void
    {
        Queue::fake();

        $this->pedir()->assertHasNoErrors()->assertSee('Estamos a fazer o seu vídeo')->assertSee('A ler o anúncio');

        $lead = DB::table('leads')->sole();
        $this->assertSame(self::ANUNCIO, $lead->anuncio);
        $this->assertNull($lead->nome);
        $this->assertNotNull($lead->consentimento_em);
        $this->assertSame($lead->id, session('lead_id'));
        $clip = app(ClipStore::class)->find($lead->clip_id);
        $this->assertSame(ClipRecord::STATUS_IMPORTING, $clip->status);
        $this->assertTrue($clip->meta['free_lead']);
        $this->assertArrayNotHasKey('lead', $clip->meta);   // meta.lead is the news banner
        $this->assertArrayNotHasKey('auto', $clip->meta);   // never auto-published
        Queue::assertPushed(ImportListingJob::class, fn ($j) => $j->clipId === $clip->id && $j->url === self::ANUNCIO);
    }

    public function test_the_form_rejects_bad_input_in_portuguese(): void
    {
        Queue::fake();

        $this->pedir(['anuncio' => 'https://www.example.com/casa'])
            ->assertHasErrors(['anuncio'])
            ->assertSee('RE/MAX, da iad Portugal, da eXp Portugal, da KW Portugal, da Century 21, da Predimed, da Bússola Haus e da My Best Houses');

        $this->assertSame(0, DB::table('leads')->count());
        Queue::assertNothingPushed();
    }

    public function test_the_same_listing_can_be_asked_for_again(): void
    {
        Queue::fake();
        $this->pedir()->assertHasNoErrors('anuncio');

        $this->pedir()->assertHasNoErrors('anuncio');
        $this->assertSame(2, DB::table('leads')->where('anuncio', self::ANUNCIO)->count());
    }

    public function test_pressing_create_with_no_link_points_to_the_link_box(): void
    {
        Queue::fake();
        Livewire::test(Landing::class)->set(['agencia' => 'remax', 'consentimento' => true])->call('pedir')
            ->assertHasErrors('anuncio')->assertSee('Primeiro cole aqui o link do anúncio')->assertDispatched('focar-link');
        $this->assertSame(0, DB::table('leads')->count());
    }

    public function test_a_link_pasted_in_the_email_box_is_used_as_the_link(): void
    {
        Queue::fake();
        Livewire::test(Landing::class)->set(['emailVideo' => self::ANUNCIO, 'consentimento' => true])->call('pedir')->assertHasNoErrors();
        $lead = DB::table('leads')->sole();
        $this->assertSame(self::ANUNCIO, $lead->anuncio);
        $this->assertNull($lead->email_video);
    }

    public function test_a_link_pasted_in_the_name_search_is_used_as_the_link(): void
    {
        Queue::fake();
        Livewire::test(Landing::class)->set(['agencia' => 'remax', 'modo' => 'nome', 'nomeConsultor' => self::ANUNCIO, 'consentimento' => true])
            ->call('procurarConsultor')->assertSet('modo', 'link')->assertHasNoErrors();
        $this->assertSame(self::ANUNCIO, DB::table('leads')->sole()->anuncio);
    }

    public function test_a_facebook_redirect_link_opens_to_the_listing(): void
    {
        $this->assertSame(self::ANUNCIO, ListingScraper::abrirPartilha('https://l.facebook.com/l.php?u='.urlencode(self::ANUNCIO).'&h=x'));
        $this->assertSame(self::ANUNCIO, ListingScraper::abrirPartilha(self::ANUNCIO));
        $this->assertFalse(Landing::pareceLink('Ana Silva'));
        $this->assertFalse(Landing::pareceLink('ana@remax.pt'));
        $this->assertTrue(Landing::pareceLink('https://share.google/QBpFkmZYdFpw1WdAe'));
    }

    public function test_the_email_is_asked_while_the_video_is_made_and_saved_on_the_lead(): void
    {
        Queue::fake();
        $c = Livewire::test(Landing::class)->set(['anuncio' => self::ANUNCIO, 'consentimento' => true])->call('pedir');
        $c->assertSee('Quer recebê-lo também por email?');
        $c->set('emailVideo', 'Ana@Exemplo.pt')->call('guardarEmailVideo')->assertHasNoErrors();
        $this->assertSame('ana@exemplo.pt', DB::table('leads')->sole()->email_video);
    }

    public function test_the_honeypot_pretends_success_and_does_nothing(): void
    {
        Queue::fake();

        $this->pedir(['site' => 'spam.example'])->assertSee('Estamos a fazer o seu vídeo');

        $this->assertSame(0, DB::table('leads')->count());
        Queue::assertNothingPushed();
    }

    public function test_the_form_is_rate_limited_per_ip(): void
    {
        Queue::fake();
        config(['contentmachine.leads.per_hour' => 1]);
        $this->pedir();

        $this->pedir(['anuncio' => self::ANUNCIO.'7'])->assertHasErrors('anuncio');
        $this->assertSame(1, DB::table('leads')->count());
    }

    /** A lead row with its clip in the given state (and, when done, a rendered file). */
    private function leadCom(string $status, array $listing = []): object
    {
        Queue::fake();
        $this->pedir();
        $lead = DB::table('leads')->sole();
        $clip = app(ClipStore::class)->find($lead->clip_id);
        $attrs = ['status' => $status, 'meta' => array_merge($clip->meta, ['listing' => array_merge($clip->meta['listing'], $listing)])];
        if ($status === ClipRecord::STATUS_DONE) {
            $ficheiro = sys_get_temp_dir().'/lead-'.uniqid().'.mp4';
            file_put_contents($ficheiro, 'mp4');
            $attrs['output_path'] = $ficheiro;
        }
        $clip->update($attrs);

        return $lead;
    }

    public function test_the_page_shows_the_video_once_rendered(): void
    {
        $lead = $this->leadCom(ClipRecord::STATUS_DONE);
        DB::table('leads')->update(['email_video' => 'ana@example.com']);

        Livewire::test(Landing::class)
            ->assertSee('Publique-o já.')->assertSee('Descarregar com marca d’água')
            // Their email is already known from the first video: straight to the next listing.
            ->call('outro')->assertSee('Qual é o imóvel?')->assertDontSee('Onde lhe enviamos o vídeo?');
        $this->assertNull(session('lead_id'));

        $this->get('/v/'.$lead->id)->assertForbidden();
        $this->get(URL::signedRoute('lead.video', ['lead' => $lead->id, 'download' => 1]))->assertOk()->assertDownload('imocena-video.mp4');
    }

    public function test_a_failed_reel_is_retried_first_and_only_then_says_so(): void
    {
        $this->leadCom(ClipRecord::STATUS_FAILED);
        Livewire::test(Landing::class)->assertSee('A tentar outra vez')->assertDontSee('Não conseguimos fazer este vídeo');

        DB::table('leads')->update(['falhou_em' => now()]);
        Livewire::test(Landing::class)->assertSee('Não conseguimos fazer este vídeo');
    }

    public function test_the_video_link_is_not_found_until_the_reel_is_ready(): void
    {
        $lead = $this->leadCom(ClipRecord::STATUS_PLANNING);

        $this->get(URL::signedRoute('lead.video', ['lead' => $lead->id]))->assertNotFound();
    }

    public function test_leads_get_the_agent_from_the_listing_and_are_marked_ready(): void
    {
        $lead = $this->leadCom(ClipRecord::STATUS_RENDERING, ['agent' => 'Rui Francisco', 'phone' => '965 659 539']);

        $this->artisan('leads:atualizar')->assertSuccessful();
        $row = DB::table('leads')->find($lead->id);
        $this->assertSame('Rui Francisco', $row->nome);
        $this->assertSame('965 659 539', $row->telefone);
        $this->assertNull($row->pronto_em);

        $ficheiro = sys_get_temp_dir().'/lead-'.uniqid().'.mp4';
        file_put_contents($ficheiro, 'mp4');
        app(ClipStore::class)->find($lead->clip_id)->update(['status' => ClipRecord::STATUS_DONE, 'output_path' => $ficheiro]);
        $this->artisan('leads:atualizar')->assertSuccessful();
        $this->assertNotNull(DB::table('leads')->value('pronto_em'));
    }

    public function test_a_failed_lead_is_made_again_once_and_then_flagged(): void
    {
        $this->leadCom(ClipRecord::STATUS_FAILED);

        $this->artisan('leads:atualizar')->assertSuccessful();
        $this->assertNull(DB::table('leads')->value('falhou_em'));   // second attempt under way

        app(ClipStore::class)->find(DB::table('leads')->value('clip_id'))->update(['status' => ClipRecord::STATUS_FAILED]);
        $this->artisan('leads:atualizar')->assertSuccessful();
        $this->assertNotNull(DB::table('leads')->value('falhou_em'));
    }

    public function test_the_free_video_uses_the_portals_premium_theme_when_it_exists(): void
    {
        $themes = app(\App\Services\Themes\ThemeRepository::class);
        $this->assertSame($themes->default()->slug, $themes->forPortal('remax')->slug, 'no remax-premium theme yet: the default');
        $themes->create('iad-premium');
        $this->assertSame('iad-premium', $themes->forPortal('iad')->slug);
        $this->assertSame(\App\Services\RealEstate\ListingScraper::portal(self::ANUNCIO), 'remax');
        // Imocena's demo listings have their own theme (vault/themes/demo-premium): never another network's brand.
        $themes->create('demo-premium');
        $this->assertSame('demo-premium', $themes->forPortal('demo')->slug);
    }

    public function test_a_failed_attempt_does_not_use_up_the_free_video(): void
    {
        $this->leadCom(ClipRecord::STATUS_FAILED);
        DB::table('leads')->update(['falhou_em' => now()]);   // failed twice (see RecuperarVideo)

        Livewire::test(Landing::class)->call('outro');
        $this->pedir()->assertHasNoErrors('anuncio');

        $row = DB::table('leads')->where('anuncio', self::ANUNCIO)->sole();
        $this->assertNull($row->falhou_em);
        $this->assertNotNull($row->clip_id);
    }

    public function test_only_free_videos_render_with_the_watermark(): void
    {
        $renderer = new class implements RemotionRenderer
        {
            public array $props = [];

            public array $saidas = [];

            public function render(array $props, string $outPath, string $entry = 'src/index.ts', string $composition = 'ClipComposition'): string
            {
                $this->props = $props;
                $this->saidas[basename($outPath)] = $props;
                @mkdir(dirname($outPath), 0777, true);
                file_put_contents($outPath, 'X');

                return $outPath;
            }
        };
        $this->app->instance(RemotionRenderer::class, $renderer);
        $plan = ['duration' => 3.0, 'width' => 1080, 'height' => 1920, 'fps' => 30, 'mode' => 'dense', 'scenes' => []];
        $store = app(ClipStore::class);

        $gratis = $store->create(['type' => 'animation', 'input_kind' => 'audio', 'plan' => $plan, 'meta' => ['free_lead' => true, 'musica' => 'nenhuma']]);
        $this->app->call([new RenderJob($gratis->id), 'handle']);
        $this->assertSame('IMOCENA · VÍDEO GRÁTIS', $renderer->saidas['clip.mp4']['watermark']);
        $this->assertArrayNotHasKey('banner', $renderer->saidas['clip.mp4']);
        // …and its clean copy is rendered straight after (the sync queue runs it here), ready for a purchase.
        $this->assertArrayNotHasKey('watermark', $renderer->saidas['clip-limpo.mp4']);
        $gratis = $store->find($gratis->id);
        $this->assertStringEndsWith('clip-limpo.mp4', $gratis->meta['limpo_path']);
        $this->assertFalse($gratis->meta['limpo_pendente']);
        $this->assertStringEndsWith('/clip.mp4', $gratis->output_path);   // the free one still serves the watermarked file
        $renderer->saidas = [];

        $pago = $store->create(['type' => 'animation', 'input_kind' => 'audio', 'plan' => $plan, 'meta' => ['musica' => 'nenhuma']]);
        $this->app->call([new RenderJob($pago->id), 'handle']);
        $this->assertArrayNotHasKey('watermark', $renderer->props);
        $this->assertArrayNotHasKey('clip-limpo.mp4', $renderer->saidas);   // paid videos need no second copy
    }

    public function test_the_portal_creates_a_listing_reel_and_lists_it(): void
    {
        Queue::fake();
        $this->comSessaoIniciada();

        Livewire::test(Imoveis::class)
            ->set('anuncio', self::ANUNCIO)->set('notas', 'Destacar a vista mar.')
            ->call('criar')
            ->assertHasNoErrors()
            ->assertSet('anuncio', '')
            ->assertSee('A ler o anúncio');

        $clip = app(ClipStore::class)->all()->sole();
        $this->assertSame('Destacar a vista mar.', $clip->meta['script_notes']);
        Queue::assertPushed(ImportListingJob::class);
    }

    public function test_the_portal_only_reads_supported_listings(): void
    {
        Queue::fake();
        $this->comSessaoIniciada();

        Livewire::test(Imoveis::class)->set('anuncio', 'https://www.example.com/casa')->call('criar')->assertHasErrors('anuncio');
        Queue::assertNothingPushed();
    }

    public function test_promotional_emails_are_an_optional_separate_opt_in(): void
    {
        Queue::fake();

        $this->pedir()->assertHasNoErrors()->assertSet('marketing', false);
        $lead = DB::table('leads')->sole();
        $this->assertNull($lead->email);
        $this->assertNull($lead->marketing_em);

        session()->forget('lead_id');   // a fresh visitor, not the one whose video is in progress
        // The one box is on the waiting screen, with the email: ticked, that email gets the alerts.
        $c = Livewire::withQueryParams(['agencia' => 'remax'])->test(Landing::class)->set('anuncio', self::ANUNCIO.'7')->call('pedir')->assertHasNoErrors()
            ->assertSee(Landing::MARKETING)->set(['emailVideo' => 'ana@exemplo.pt', 'marketing' => true])->call('guardarEmailVideo')->assertHasNoErrors();
        $novo = DB::table('leads')->where('anuncio', 'like', '%7')->sole();
        $this->assertSame('ana@exemplo.pt', $novo->email);
        $this->assertNotNull($novo->marketing_em);
    }

    public function test_opting_in_records_the_email_time_and_exact_wording(): void
    {
        Queue::fake();

        $this->pedir(['marketing' => true, 'email' => ' ana@exemplo.pt '])->assertHasNoErrors();

        $lead = DB::table('leads')->sole();
        $this->assertSame('ana@exemplo.pt', $lead->email);
        $this->assertNotNull($lead->marketing_em);
        $this->assertSame(Landing::MARKETING, $lead->marketing_texto);
        $this->assertNull($lead->marketing_cancelado_em);
    }

    public function test_the_signed_link_cancels_promotional_emails_on_post_only(): void
    {
        Queue::fake();
        $this->pedir(['marketing' => true, 'email' => 'ana@exemplo.pt']);
        $id = DB::table('leads')->value('id');
        $url = URL::signedRoute('lead.emails.cancelar', ['lead' => $id]);

        $this->get('/emails/cancelar/'.$id)->assertForbidden();
        $this->get($url)->assertOk()->assertSee('Cancelar os emails promocionais?');
        $this->assertNull(DB::table('leads')->value('marketing_cancelado_em'));

        $this->post($url)->assertOk()->assertSee('Já não vai receber emails promocionais.');
        $this->assertNotNull(DB::table('leads')->value('marketing_cancelado_em'));
    }
}
