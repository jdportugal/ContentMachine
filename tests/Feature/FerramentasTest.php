<?php

namespace Tests\Feature;

use App\Jobs\Ferramentas\FerramentaFramesJob;
use App\Jobs\Ferramentas\FerramentaVideoJob;
use App\Models\FerramentaIa;
use App\Models\User;
use App\Services\Ferramentas\Ferramentas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Ferramentas IA: packs of AI videos, one spent per video, the frames the customer approves (3 changes), the
 * Kling clip (2 new versions), refunds, and what each step costs.
 */
class FerramentasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['contentmachine.stripe.webhook_secret' => 'whsec_test']);
        foreach (['ia1', 'ia10', 'ia20'] as $pack) {
            config(['contentmachine.stripe.links.'.$pack => 'https://buy.stripe.com/test_'.$pack]);
        }
    }

    private function cliente(int $videos = 0): User
    {
        $u = User::factory()->cliente()->create();
        if ($videos) {
            DB::table('compras')->insert(['user_id' => $u->id, 'sessao' => 'cs_'.uniqid(), 'total' => 22500, 'videos' => $videos * 3, 'created_at' => now(), 'updated_at' => now()]);
        }

        return $u;
    }

    private function foto(): UploadedFile
    {
        return UploadedFile::fake()->image('casa.jpg', 1600, 1000);
    }

    private function video(User $u, string $estado = FerramentaIa::RASCUNHO): FerramentaIa
    {
        $f = app(Ferramentas::class)->criar($u, 'drone', $this->foto());
        $f->update(['estado' => $estado]);

        return $f->refresh();
    }

    /** kie faked: uploads, tasks (Kling ones apart), results; $falha makes every generation fail. */
    private function kie(bool $falha = false): void
    {
        config(['services.kie.key' => 'kie-test', 'services.kie.base_url' => 'https://api.kie.ai']);
        $png = UploadedFile::fake()->image('x.png', 1376, 768)->getContent();
        static $mp4;   // a real clip: works clips are joined by ffmpeg
        if (! $mp4) {
            $c = sys_get_temp_dir().'/kie-clip-'.uniqid().'.mp4';
            exec("ffmpeg -v error -y -f lavfi -i testsrc=s=160x90:d=1:r=24 -f lavfi -i sine=d=1 -shortest $c");
            $mp4 = file_get_contents($c);
            unlink($c);
        }
        Http::fake([
            'kieai.redpandaai.co/*' => Http::response(['data' => ['downloadUrl' => 'https://files.test/up.png']]),
            'api.kie.ai/api/v1/jobs/createTask' => fn (HttpRequest $r) => Http::response(['data' => ['taskId' => str_contains($r['model'], 'kling') ? 'tv' : 'ti']]),
            'api.kie.ai/api/v1/jobs/recordInfo?taskId=tv' => Http::response(['data' => $falha ? ['state' => 'fail'] : ['state' => 'success', 'model' => 'kling-3.0/video', 'resultJson' => json_encode(['resultUrls' => ['https://files.test/clip.mp4']])]]),
            'api.kie.ai/api/v1/jobs/recordInfo*' => Http::response(['data' => $falha ? ['state' => 'fail'] : ['state' => 'success', 'model' => 'nano-banana-pro', 'resultJson' => json_encode(['resultUrls' => ['https://files.test/quadro.png']])]]),
            'files.test/clip.mp4' => Http::response($mp4),
            'files.test/*' => Http::response($png),
        ]);
    }

    private function custos(FerramentaIa $f): array
    {
        return DB::table('custos')->where('tipo', 'ferramenta')->where('peca', (string) $f->id)->orderBy('id')
            ->get(['passo', 'custo'])->map(fn ($c) => [$c->passo, round((float) $c->custo, 3)])->all();
    }

    public function test_a_paid_pack_becomes_ai_videos(): void
    {
        $u = $this->cliente();
        app(\App\Services\Pagamentos\Compras::class)->registar([
            'id' => 'cs_ia10', 'payment_status' => 'paid', 'amount_total' => 22500, 'currency' => 'eur',
            'metadata' => ['videos_ia' => '10'], 'customer_details' => ['email' => $u->email],
        ]);

        $this->assertSame(30, $u->creditos());   // an old AI video link: 3 video credits each (one balance now)
    }

    public function test_starting_spends_one_video_and_only_once(): void
    {
        Queue::fake();
        $u = $this->cliente(10);
        $f = $this->video($u);

        $this->assertTrue(app(Ferramentas::class)->iniciar($f));
        $this->assertFalse(app(Ferramentas::class)->iniciar($f->refresh()));   // a double click

        $this->assertSame(28, $u->creditos());   // the drone uses 2 of the 30
        $this->assertSame(FerramentaIa::A_ENQUADRAR, $f->refresh()->estado);
        Queue::assertPushed(FerramentaFramesJob::class, 1);
    }

    public function test_without_videos_nothing_starts(): void
    {
        Queue::fake();
        $f = $this->video($this->cliente());

        $this->assertFalse(app(Ferramentas::class)->iniciar($f));
        $this->assertSame(FerramentaIa::RASCUNHO, $f->refresh()->estado);
        Queue::assertNotPushed(FerramentaFramesJob::class);
    }

    public function test_admins_and_free_accounts_spend_nothing(): void
    {
        Queue::fake();
        $admin = User::factory()->create(['is_admin' => true]);
        $gratis = User::factory()->cliente()->create(['email' => 'gratis@example.com']);
        config(['contentmachine.imoplanta.gratis' => ['gratis@example.com']]);

        $this->assertTrue(app(Ferramentas::class)->iniciar($this->video($admin)));
        $this->assertTrue(app(Ferramentas::class)->iniciar($this->video($gratis)));
        $this->assertSame(0, DB::table('compras')->sum('videos_ia_usados'));
    }

    public function test_upload_is_stored_as_an_upright_jpeg_no_bigger_than_2560(): void
    {
        $f = app(Ferramentas::class)->criar($this->cliente(), 'drone', UploadedFile::fake()->image('grande.png', 4000, 3000));
        [$w, $h, $tipo] = getimagesizefromstring(Storage::disk('local')->get($f->original));

        $this->assertSame([2560, 1920, IMAGETYPE_JPEG], [$w, $h, $tipo]);
    }

    public function test_the_drone_makes_only_its_aerial_start_cut_to_the_photo(): void
    {
        $this->kie();
        $u = $this->cliente(1);
        $f = $this->video($u);
        Queue::fake();
        app(Ferramentas::class)->iniciar($f);

        app()->call([new FerramentaFramesJob($f->id, false), 'handle']);

        $f->refresh();
        $this->assertSame(FerramentaIa::A_APROVAR, $f->estado);
        $this->assertNotSame($f->original, $f->inicio);   // the AI's aerial view; the drone rises and pulls back from it
        $this->assertSame($f->original, $f->fim);          // no end frame (2026-12-06: an AI end frame barely moved the camera)
        $this->assertSame(['inicio' => [$f->inicio]], $f->versoes);
        $this->assertSame([1600, 1000], array_slice(getimagesizefromstring(Storage::disk('local')->get($f->inicio)), 0, 2));
        $pedidos = collect(Http::recorded())->map(fn ($r) => $r[0])->filter(fn ($r) => str_contains($r->url(), 'createTask'))->values();
        $this->assertCount(1, $pedidos);
        $this->assertSame(['nano-banana-pro', '2K'], [$pedidos[0]['model'], $pedidos[0]['input']['resolution']]);
        $this->assertCount(1, $pedidos[0]['input']['image_input']);   // from the photo
        $this->assertSame([['frames', 0.09]], $this->custos($f));
    }

    public function test_failed_first_frames_refund_once_and_go_back_to_draft(): void
    {
        $this->kie(falha: true);
        $u = $this->cliente(1);
        $f = $this->video($u);
        Queue::fake();
        app(Ferramentas::class)->iniciar($f);
        $this->assertSame(1, $u->creditos());

        app()->call([new FerramentaFramesJob($f->id, false), 'handle']);
        app(Ferramentas::class)->devolver($f->refresh(), 'outra vez');   // a second failure report gives nothing more back

        $f->refresh();
        $this->assertSame(FerramentaIa::RASCUNHO, $f->estado);
        $this->assertNull($f->compra_id);
        $this->assertSame(3, $u->creditos());   // its 2 credits back, once
        $this->assertNotNull($f->original);
    }

    public function test_two_frame_changes_then_no_more_and_a_failed_change_is_not_counted(): void
    {
        Queue::fake();
        $f = $this->video($this->cliente(), FerramentaIa::A_APROVAR);
        $s = app(Ferramentas::class);

        $this->assertFalse($s->alterar($f, 'inicio', '   '));   // nothing asked
        $this->assertFalse($s->alterar($f, 'original', 'x'));   // the customer's photo is never changed
        $this->assertFalse($s->alterar($f, 'fim', 'x'));        // the drone has no AI end frame
        $this->assertSame(2, config('contentmachine.ferramentas.editar_imagem'));
        foreach (range(1, 2) as $i) {
            $this->assertTrue($s->alterar($f->refresh(), 'inicio', 'mais alto'));
            $s->devolverAlteracao($f->refresh(), 'x');   // failed: given back
            $this->assertSame($i - 1, $f->refresh()->edicoes);
            $this->assertTrue($s->alterar($f->refresh(), 'inicio', 'mais alto'));
            FerramentaIa::whereKey($f->id)->update(['estado' => FerramentaIa::A_APROVAR]);
        }
        $this->assertSame(2, $f->refresh()->edicoes);
        $this->assertFalse($s->alterar($f, 'inicio', 'outra'));
    }

    public function test_frames_lock_once_approved_and_the_drone_clip_is_kling_3_silent(): void
    {
        $this->kie();
        $f = $this->video($this->cliente(), FerramentaIa::A_APROVAR);
        $f->update(['inicio' => $f->original, 'fim' => $f->original]);
        Queue::fake();

        $this->assertTrue(app(Ferramentas::class)->aprovar($f));
        $this->assertFalse(app(Ferramentas::class)->alterar($f->refresh(), 'fim', 'mais alto'));
        app()->call([new FerramentaVideoJob($f->id, false), 'handle']);

        $f->refresh();
        $this->assertSame(FerramentaIa::PRONTO, $f->estado);
        $this->assertStringContainsString('ftyp', Storage::disk('local')->get($f->video));
        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), 'createTask') && $r['model'] === 'kling-3.0/video'
            && count($r['input']['image_urls']) === 1 && str_contains($r['input']['prompt'], 'rises') && $r['input']['duration'] === '10' && $r['input']['sound'] === false && $r['input']['mode'] === 'pro');
        $this->assertSame([['video', 1.01]], $this->custos($f));

        // They usually left the page while Kling worked: an email with a sign-in button straight to the video.
        $emails = iterator_to_array(app('mailer')->getSymfonyTransport()->messages());
        $this->assertCount(1, $emails);
        $m = $emails[0]->getOriginalMessage();
        $this->assertSame($f->user->email, $m->getTo()[0]->getAddress());
        $this->assertSame('O seu vídeo está pronto', $m->getSubject());
        $this->assertStringContainsString('Ver o meu vídeo', $m->getHtmlBody());
        $this->assertStringContainsString(urlencode('/ferramentas/'.$f->id), $m->getHtmlBody());
    }

    public function test_one_new_version_of_the_clip_and_a_failed_one_keeps_the_video(): void
    {
        $f = $this->video($this->cliente(), FerramentaIa::PRONTO);
        $f->update(['inicio' => $f->original, 'fim' => $f->original, 'video' => 'antigo.mp4']);
        $this->kie(falha: true);
        Queue::fake();

        $this->assertTrue(app(Ferramentas::class)->refazer($f, 'mais devagar'));
        $this->assertSame('mais devagar', $f->refresh()->pedido);
        app()->call([new FerramentaVideoJob($f->id, true), 'handle']);
        $f->refresh();
        $this->assertSame([FerramentaIa::PRONTO, 'antigo.mp4', 0], [$f->estado, $f->video, $f->refeitos]);
        Http::assertSentCount(1 + 2 * 2);   // 1 upload (the drone has no end frame), then 2 Kling attempts (submit + poll), not 4
        $this->assertCount(0, app('mailer')->getSymfonyTransport()->messages());   // nothing is ready: no "pronto" email

        $this->assertSame(1, config('contentmachine.ferramentas.refazer_video'));
        $this->assertTrue(app(Ferramentas::class)->refazer($f, ''));
        FerramentaIa::whereKey($f->id)->update(['estado' => FerramentaIa::PRONTO]);
        $this->assertFalse(app(Ferramentas::class)->refazer($f->refresh(), ''));
    }

    public function test_the_pack_link_carries_the_video_and_the_email(): void
    {
        $u = $this->cliente();
        $f = $this->video($u);

        $this->assertSame('https://buy.stripe.com/test_ia10?'.http_build_query(['client_reference_id' => 'ferramenta-'.$f->id, 'prefilled_email' => $u->email, 'locale' => 'pt']),
            Ferramentas::link($u, 'ia10', $f));
        $this->assertSame(7, \App\Services\Pagamentos\Compras::ferramentaId('ferramenta-7'));
    }

    public function test_only_the_listed_accounts_see_the_tools(): void
    {
        $outro = $this->cliente();
        $joao = User::factory()->cliente()->create(['email' => 'joaodiogocferreira@gmail.com']);
        config(['contentmachine.imoplanta.acesso' => ['joaodiogocferreira@gmail.com']]);

        $this->actingAs($outro)->get(route('ferramentas'))->assertForbidden();
        $this->actingAs($outro)->get(route('conta'))->assertDontSee(route('ferramentas'), false);
        $this->actingAs($joao)->get(route('conta'))->assertSee(route('ferramentas'), false);
        $this->actingAs($joao)->get(route('ferramentas'))->assertOk()->assertSee('Vista drone')->assertSee(route('ferramentas.nova', 'drone'), false);
        $this->get(route('ferramentas.sobre'))->assertOk();   // the landing is public
    }

    public function test_customers_see_only_their_own_videos(): void
    {
        $dono = User::factory()->cliente()->create(['email' => 'joaodiogocferreira@gmail.com']);
        $outro = User::factory()->cliente()->create(['email' => 'outro@example.com']);
        config(['contentmachine.imoplanta.acesso' => ['joaodiogocferreira@gmail.com', 'outro@example.com']]);
        $f = $this->video($dono);

        $this->actingAs($outro)->get(route('ferramentas.video', $f->id))->assertForbidden();
        $this->actingAs($outro)->get(route('ferramentas.ficheiro', [$f->id, 'original']))->assertNotFound();
        $this->actingAs($dono)->get(route('ferramentas.ficheiro', [$f->id, 'original']))->assertOk();
        $this->actingAs($dono)->get(route('ferramentas.video', $f->id))->assertOk();
    }

    public function test_upload_validates_then_is_checked_and_creating_images_spends_one_video(): void
    {
        Queue::fake();
        $u = $this->cliente(1);
        \Illuminate\Support\Facades\Gate::define('ferramentas', fn () => true);

        \Livewire\Livewire::actingAs($u)->test(\App\Livewire\Ferramentas\Video::class, ['ferramenta' => 'drone'])
            ->set('foto', UploadedFile::fake()->create('nota.pdf', 100, 'application/pdf'))->assertHasErrors('foto');
        $this->assertSame(0, FerramentaIa::count());

        \Livewire\Livewire::actingAs($u)->test(\App\Livewire\Ferramentas\Video::class, ['ferramenta' => 'drone'])
            ->set('foto', $this->foto())->assertRedirect(route('ferramentas.video', FerramentaIa::first()->id));
        $f = FerramentaIa::first();
        $this->assertSame([FerramentaIa::RASCUNHO, 'a_analisar'], [$f->estado, $f->analise['estado']]);
        Queue::assertPushed(\App\Jobs\Ferramentas\AnalisarFotoJob::class);
        $this->assertSame(3, $u->creditos());   // nothing spent by uploading

        \Livewire\Livewire::actingAs($u)->test(\App\Livewire\Ferramentas\Video::class, ['video' => $f])->call('criar');
        $this->assertSame(FerramentaIa::A_ENQUADRAR, $f->refresh()->estado);
        $this->assertSame(1, $u->creditos());   // the drone: 2 credits
    }

    public function test_a_photo_that_is_not_ideal_is_flagged_with_why_and_the_customer_can_still_go_on(): void
    {
        Queue::fake();
        config(['services.anthropic.key' => 'sk-test']);
        Http::fake(['api.anthropic.com/*' => Http::response(['content' => [['type' => 'text', 'text' => json_encode([
            'adequada' => false, 'problemas' => ['A casa está cortada dos dois lados.'], 'dica' => 'Use uma fotografia tirada da rua com a casa inteira.',
        ])]], 'usage' => ['input_tokens' => 1500, 'output_tokens' => 80]])]);
        $u = $this->cliente(1);
        \Illuminate\Support\Facades\Gate::define('ferramentas', fn () => true);
        $f = $this->video($u);   // 1600 px: big enough

        app()->call([new \App\Jobs\Ferramentas\AnalisarFotoJob($f->id, $f->original), 'handle']);

        $f->refresh();
        $this->assertTrue($f->fotoNaoIdeal());
        $this->assertSame(['A casa está cortada dos dois lados.'], $f->analise['problemas']);
        $this->assertNotEmpty(DB::table('custos')->where('tipo', 'ferramenta')->where('peca', (string) $f->id)->where('passo', 'analise')->get());
        $this->actingAs($u)->get(route('ferramentas.video', $f->id))->assertOk()
            ->assertSee('Esta fotografia não é a ideal')->assertSee('A casa está cortada dos dois lados.')
            ->assertSee('Continuar com esta fotografia');
    }

    public function test_a_tiny_photo_is_never_ideal_a_smallish_one_is_only_warned_and_a_failed_check_blocks_nothing(): void
    {
        Queue::fake();
        $u = $this->cliente(1);
        $f = app(Ferramentas::class)->criar($u, 'drone', UploadedFile::fake()->image('pequena.jpg', 600, 400));
        config(['services.anthropic.key' => 'sk-test']);
        Http::fake(['api.anthropic.com/*' => Http::sequence()   // the first check answers; then the API is down
            ->push(['content' => [['type' => 'text', 'text' => '{"adequada": true, "problemas": [], "dica": ""}']], 'usage' => ['input_tokens' => 1, 'output_tokens' => 1]])
            ->push(['content' => [['type' => 'text', 'text' => '{"adequada": true, "problemas": [], "dica": ""}']], 'usage' => ['input_tokens' => 1, 'output_tokens' => 1]])
            ->whenEmpty(Http::response('down', 500))]);

        app()->call([new \App\Jobs\Ferramentas\AnalisarFotoJob($f->id, $f->original), 'handle']);
        $this->assertTrue($f->refresh()->fotoNaoIdeal());
        $this->assertStringContainsString('600×400', $f->analise['problemas'][0]);

        // a 1080 px phone photo (the second free drone video, 6 Dec): told, but not "not ideal"
        $m = app(Ferramentas::class)->criar($u, 'drone', UploadedFile::fake()->image('telemovel.jpg', 1080, 784));
        app()->call([new \App\Jobs\Ferramentas\AnalisarFotoJob($m->id, $m->original), 'handle']);
        $this->assertFalse($m->refresh()->fotoNaoIdeal());
        $this->assertStringContainsString('1080×784', $m->analise['problemas'][0]);

        $g = $this->video($u);
        app()->call([new \App\Jobs\Ferramentas\AnalisarFotoJob($g->id, $g->original), 'handle']);
        $this->assertSame('falhou', $g->refresh()->analise['estado']);
        $this->assertFalse($g->aAnalisar());
        $this->assertFalse($g->fotoNaoIdeal());
    }

    public function test_with_no_videos_left_the_draft_keeps_the_photo_and_the_page_offers_the_packs(): void
    {
        Queue::fake();
        $u = $this->cliente();
        \Illuminate\Support\Facades\Gate::define('ferramentas', fn () => true);
        $f = $this->video($u);

        $this->actingAs($u)->get(route('ferramentas.video', $f->id))->assertOk()
            ->assertSee('Vista drone usa 2 créditos de vídeo')->assertDontSee('Criar imagens →')
            ->assertSee(e(Ferramentas::link($u, 'avulso', $f)), false)->assertSee("100\u{00A0}€")->assertSee('10 CRÉDITOS DE VÍDEO');
    }

    public function test_back_from_paying_goes_to_the_video(): void
    {
        $u = $this->cliente();
        $f = $this->video($u);
        DB::table('compras')->insert(['user_id' => $u->id, 'sessao' => 'cs_back', 'total' => 2000, 'videos' => 1,
            'dados' => json_encode(['client_reference_id' => 'ferramenta-'.$f->id]), 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($u)->get(route('obrigado', ['session_id' => 'cs_back']))->assertRedirect(route('ferramentas.video', $f->id));
    }

    public function test_the_side_move_builds_a_real_sideways_end_frame_from_a_depth_map_then_a_5_second_silent_clip(): void
    {
        $this->kie();
        $u = $this->cliente(1);
        $f = app(Ferramentas::class)->criar($u, 'lateral', $this->foto());
        $this->assertSame('direita', $f->direcao());
        $this->assertTrue(app(Ferramentas::class)->direcao($f, 'esquerda'));
        $this->assertFalse(app(Ferramentas::class)->direcao($f, 'cima'));
        Queue::fake();
        app(Ferramentas::class)->iniciar($f->refresh());
        $this->assertFalse(app(Ferramentas::class)->direcao($f->refresh(), 'direita'));   // fixed once the frames are being made

        app()->call([new FerramentaFramesJob($f->id, false), 'handle']);

        $f->refresh();
        $this->assertSame(FerramentaIa::A_APROVAR, $f->estado);
        $this->assertTrue(Storage::disk('local')->exists($f->pasta().'/profundidade.png'));
        // both frames: the same window of the photo (1600 px wide, 92 %), the start a cut of it, the end built from it
        $this->assertNotSame($f->original, $f->inicio);
        $this->assertSame([1472, 1000], array_slice(getimagesizefromstring(Storage::disk('local')->get($f->inicio)), 0, 2));
        $this->assertSame([1472, 1000], array_slice(getimagesizefromstring(Storage::disk('local')->get($f->fim)), 0, 2));
        $pedidos = collect(Http::recorded())->map(fn ($r) => $r[0])->filter(fn ($r) => str_contains($r->url(), 'createTask'))->values();
        $this->assertStringContainsString('depth map', $pedidos[0]['input']['prompt']);
        $this->assertStringContainsString('warping artifacts', $pedidos[1]['input']['prompt']);
        $this->assertSame([['frames', 0.09], ['frames', 0.09]], $this->custos($f));

        app(Ferramentas::class)->aprovar($f);
        app()->call([new FerramentaVideoJob($f->id, false), 'handle']);
        $this->assertSame(FerramentaIa::PRONTO, $f->refresh()->estado);
        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), 'createTask') && $r['model'] === 'kling-3.0/video'
            && count($r['input']['image_urls']) === 2 && $r['input']['duration'] === '5' && $r['input']['sound'] === false
            && str_contains($r['input']['prompt'], 'travels sideways to the left'));
        $this->assertSame([['frames', 0.09], ['frames', 0.09], ['video', 0.505]], $this->custos($f));
    }

    public function test_the_sideways_shift_moves_near_pixels_further_than_far_ones_the_way_the_camera_goes(): void
    {
        $dir = sys_get_temp_dir().'/deslocar-'.uniqid();
        mkdir($dir);
        // a photo of random vertical stripes (no repeating pattern to mistake one shift for another);
        // depth: the left half far (black), the right half near (white)
        mt_srand(7);
        $foto = imagecreatetruecolor(1600, 1000);
        for ($x = 0; $x < 1600; $x++) {
            $v = mt_rand(0, 255);
            imageline($foto, $x, 0, $x, 999, ($v << 16) | ($v << 8) | $v);
        }
        imagepng($foto, "$dir/foto.png");
        $prof = imagecreatetruecolor(1600, 1000);
        imagefilledrectangle($prof, 800, 0, 1599, 999, 0xFFFFFF);
        imagepng($prof, "$dir/prof.png");
        $desvio = function (string $fim, string $inicio, int $x0) {   // how far the stripes at $x0 moved (px)
            $a = imagecreatefrompng($inicio);
            $b = imagecreatefrompng($fim);
            $melhor = [PHP_INT_MAX, 0];
            foreach (range(-130, 130) as $d) {
                $e = 0;
                foreach (range($x0, $x0 + 200, 2) as $x) {
                    $e += abs((imagecolorat($a, $x, 500) & 0xFF) - (imagecolorat($b, $x + $d, 500) & 0xFF));
                }
                $melhor = min($melhor, [$e, $d]);
            }

            return $melhor[1];
        };

        [$inicio, $fim] = \App\Services\Ferramentas\Realizador::deslocar("$dir/foto.png", "$dir/prof.png", false, $dir);
        $longe = $desvio($fim, $inicio, 300);    // far, left half
        $perto = $desvio($fim, $inicio, 1100);   // near, right half
        $this->assertLessThan(0, $perto);        // moving right: the picture slides left
        $this->assertLessThan(abs($perto), abs($longe) * 2.5);   // near pixels move several times further than far ones

        [$inicio, $fim] = \App\Services\Ferramentas\Realizador::deslocar("$dir/foto.png", "$dir/prof.png", true, $dir);
        $this->assertGreaterThan(0, $desvio($fim, $inicio, 1000));   // moving left: the picture slides right
        array_map('unlink', glob("$dir/*"));
        rmdir($dir);
    }

    public function test_the_walk_grows_near_things_much_more_than_far_ones_unlike_a_zoom(): void
    {
        $dir = sys_get_temp_dir().'/avancar-'.uniqid();
        mkdir($dir);
        mt_srand(7);   // random vertical stripes; depth: left half far (black), right half near (white)
        $foto = imagecreatetruecolor(1600, 1000);
        for ($x = 0; $x < 1600; $x += 6) {   // 6 px wide: the walk stretches them, 1 px ones blur the match
            $v = mt_rand(0, 255);
            imagefilledrectangle($foto, $x, 0, $x + 5, 999, ($v << 16) | ($v << 8) | $v);
        }
        imagepng($foto, "$dir/foto.png");
        $prof = imagecreatetruecolor(1600, 1000);
        imagefilledrectangle($prof, 800, 0, 1599, 999, 0xFFFFFF);
        imagepng($prof, "$dir/prof.png");
        $desvio = function (string $fim, string $inicio, int $x0) {   // how far the stripes at $x0 moved, on the middle row
            $a = imagecreatefrompng($inicio);
            $b = imagecreatefrompng($fim);
            $melhor = [PHP_INT_MAX, 0];
            foreach (range(-90, 90) as $d) {
                $e = 0;
                foreach (range($x0, $x0 + 120, 2) as $x) {
                    $e += abs((imagecolorat($a, $x, 420) & 0xFF) - (imagecolorat($b, $x + $d, 420) & 0xFF));
                }
                $melhor = min($melhor, [$e, $d]);
            }

            return $melhor[1];
        };

        [$inicio, $fim] = \App\Services\Ferramentas\Realizador::avancar("$dir/foto.png", "$dir/prof.png", true, $dir);
        $this->assertSame([1344, 840], array_slice(getimagesize($fim), 0, 2));   // both frames: the same centred window
        $this->assertSame([1344, 840], array_slice(getimagesize($inicio), 0, 2));
        // the window's centre is x 672; stripes ~400 px left of it (far) and ~300 px right of it (near)
        $longe = $desvio($fim, $inicio, 210);
        $perto = $desvio($fim, $inicio, 920);
        $this->assertLessThan(0, $longe);   // forward: everything spreads out from the centre
        $this->assertGreaterThan(0, $perto);
        $this->assertGreaterThan(2 * abs($longe) / 400, $perto / 300);   // per pixel from the centre, near moves 2x+ more: no zoom

        [$inicio, $fim] = \App\Services\Ferramentas\Realizador::avancar("$dir/foto.png", "$dir/prof.png", false, $dir);
        $this->assertLessThan(0, $desvio($fim, $inicio, 920));   // back: it gathers in to the centre
        array_map('unlink', glob("$dir/*"));
        rmdir($dir);
    }

    public function test_the_walk_is_a_5_second_silent_clip_forward_or_back(): void
    {
        $this->kie();
        $u = $this->cliente(1);
        $f = app(Ferramentas::class)->criar($u, 'avanco', $this->foto());
        $this->assertSame('frente', $f->direcao());
        $this->assertFalse(app(Ferramentas::class)->direcao($f, 'esquerda'));   // not this tool's
        $this->assertTrue(app(Ferramentas::class)->direcao($f, 'tras'));
        Queue::fake();
        app(Ferramentas::class)->iniciar($f->refresh());
        app()->call([new FerramentaFramesJob($f->id, false), 'handle']);
        $this->assertSame(FerramentaIa::A_APROVAR, $f->refresh()->estado);
        app(Ferramentas::class)->aprovar($f);
        app()->call([new FerramentaVideoJob($f->id, false), 'handle']);
        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), 'createTask') && $r['model'] === 'kling-3.0/video'
            && $r['input']['duration'] === '5' && $r['input']['sound'] === false
            && str_contains($r['input']['prompt'], 'travels backward through the space'));
    }

    public function test_the_cleanup_is_a_photo_tidied_with_the_customers_list_and_no_video(): void
    {
        $this->kie();
        $u = $this->cliente(1);
        $f = app(Ferramentas::class)->criar($u, 'lateral', $this->foto());
        $this->assertFalse(app(Ferramentas::class)->texto($f, 'o carro'));   // the side move has no text
        $f = app(Ferramentas::class)->criar($u, 'limpeza', $this->foto());
        $this->assertTrue(app(Ferramentas::class)->texto($f, '  o carro e as caixas  '));
        Queue::fake();
        app(Ferramentas::class)->iniciar($f->refresh());
        $this->assertFalse(app(Ferramentas::class)->texto($f->refresh(), 'mais'));   // fixed once the photo is being made

        app()->call([new FerramentaFramesJob($f->id, false), 'handle']);

        $f->refresh();
        $this->assertSame([FerramentaIa::A_APROVAR, $f->original], [$f->estado, $f->inicio]);   // "before" is the photo itself
        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), 'createTask') && $r['model'] === 'nano-banana-pro'
            && str_contains($r['input']['prompt'], 'The client also asks to remove: o carro e as caixas.'));

        $this->assertTrue(app(Ferramentas::class)->aprovar($f));
        $this->assertSame(FerramentaIa::PRONTO, $f->refresh()->estado);   // done: no video
        Queue::assertNotPushed(FerramentaVideoJob::class);
        $this->assertFalse(app(Ferramentas::class)->refazer($f, ''));
        $this->assertSame([['frames', 0.09]], $this->custos($f));
        \Illuminate\Support\Facades\Gate::define('ferramentas', fn () => true);
        $this->actingAs($u)->get(route('ferramentas.video', $f->id))->assertOk()
            ->assertSee('Descarregar fotografia limpa')->assertSee('Antes')->assertDontSee('Refazer vídeo');
    }

    public function test_the_remodel_draws_the_renovated_room_in_the_customers_style_and_plays_the_works_with_sound(): void
    {
        $this->kie();
        $u = $this->cliente(1);
        $f = app(Ferramentas::class)->criar($u, 'remodelacao', $this->foto());
        $this->assertTrue(app(Ferramentas::class)->texto($f, 'escandinavo'));
        Queue::fake();
        app(Ferramentas::class)->iniciar($f->refresh());
        app()->call([new FerramentaFramesJob($f->id, false), 'handle']);

        $f->refresh();
        $this->assertSame([FerramentaIa::A_APROVAR, $f->original], [$f->estado, $f->inicio]);   // the start is the photo
        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), 'createTask') && $r['model'] === 'nano-banana-pro'
            && str_contains($r['input']['prompt'], 'The client wants this style: escandinavo.'));

        $this->assertTrue(app(Ferramentas::class)->aprovar($f));
        app()->call([new FerramentaVideoJob($f->id, false), 'handle']);
        $this->assertSame(FerramentaIa::PRONTO, $f->refresh()->estado);
        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), 'createTask') && $r['model'] === 'kling-3.0/video'
            && $r['input']['sound'] === true && str_contains($r['input']['prompt'], 'timelapse'));
        $this->assertSame([['frames', 0.09], ...array_fill(0, 7, ['video', 0.09]), ...array_fill(0, 8, ['video', 0.453])], $this->custos($f));   // 7 stages drawn, then 8 steps of 3 s (played 2x: 12 s)
    }

    public function test_a_ruin_is_rebuilt_on_its_footprint_from_the_customers_description_in_a_longer_clip(): void
    {
        $this->kie();
        $u = $this->cliente(1);
        $f = app(Ferramentas::class)->criar($u, 'remodelacao', $this->foto());
        $this->assertSame('interior', $f->obra());                                  // interior unless chosen
        $this->assertFalse(app(Ferramentas::class)->obra($f, 'castelo'));
        $this->assertTrue(app(Ferramentas::class)->obra($f, 'ruina'));
        $this->assertTrue(app(Ferramentas::class)->texto($f, 'um armazém moderno de 60 m2'));
        Queue::fake();
        app(Ferramentas::class)->iniciar($f->refresh());
        $this->assertFalse(app(Ferramentas::class)->obra($f->refresh(), 'exterior'));  // fixed once the frames start
        app()->call([new FerramentaFramesJob($f->id, false), 'handle']);

        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), 'createTask') && $r['model'] === 'nano-banana-pro'
            && str_contains($r['input']['prompt'], "on the ruin's footprint")
            && str_contains($r['input']['prompt'], 'The client describes what is built: um armazém moderno de 60 m2.'));
        $this->assertTrue(app(Ferramentas::class)->aprovar($f->refresh()));
        app()->call([new FerramentaVideoJob($f->id, false), 'handle']);
        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), 'createTask') && $r['model'] === 'kling-3.0/video'
            && str_contains($r['input']['prompt'], 'inside the old walls'));
        $video = array_sum(array_column(array_filter($this->custos($f), fn ($c) => $c[0] === 'video'), 1));
        $this->assertEqualsWithDelta(9 * 0.09 + 30 * 0.151, $video, 0.001);   // a build from the ground: 9 stages drawn, 10 steps of 3 s played 2x (15 s)
    }

    public function test_the_new_build_draws_the_customers_house_on_their_plot_and_builds_it_in_order(): void
    {
        $this->kie();
        $u = $this->cliente(1);
        $f = app(Ferramentas::class)->criar($u, 'construcao', $this->foto());
        $this->assertTrue(app(Ferramentas::class)->texto($f, 'moradia T3 de dois pisos'));
        Queue::fake();
        app(Ferramentas::class)->iniciar($f->refresh());
        app()->call([new FerramentaFramesJob($f->id, false), 'handle']);

        $f->refresh();
        $this->assertSame([FerramentaIa::A_APROVAR, $f->original], [$f->estado, $f->inicio]);   // the start is the plot
        $this->assertNotSame($f->original, $f->fim);
        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), 'createTask') && $r['model'] === 'nano-banana-pro'
            && str_contains($r['input']['prompt'], 'The ground shows where the building goes')
            && str_contains($r['input']['prompt'], 'The client describes what is built: moradia T3 de dois pisos.'));
        $this->assertTrue(app(Ferramentas::class)->aprovar($f));
        app()->call([new FerramentaVideoJob($f->id, false), 'handle']);
        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), 'createTask') && $r['model'] === 'kling-3.0/video'
            && $r['input']['sound'] === true && $r['input']['duration'] === '3' && str_contains($r['input']['prompt'], 'digs the foundation trenches'));
        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), 'createTask') && $r['model'] === 'nano-banana-pro'
            && str_contains($r['input']['prompt'], 'at an EARLIER moment of the works'));   // the stages drawn back from the approved house
    }

    public function test_the_plan_is_read_into_3d_rendered_in_the_browser_made_real_and_built_in_the_clip(): void
    {
        $this->kie();
        $u = User::factory()->cliente()->create(['email' => 'joaodiogocferreira@gmail.com']);
        config(['contentmachine.imoplanta.acesso' => ['joaodiogocferreira@gmail.com']]);
        DB::table('compras')->insert(['user_id' => $u->id, 'sessao' => 'cs_p', 'total' => 2000, 'videos' => 2, 'created_at' => now(), 'updated_at' => now()]);
        $casa = ['niveis' => [['nome' => 'R/C', 'divisoes' => [['uso' => 'sala'], ['uso' => 'quarto']]]]];
        $this->mock(\App\Services\Imoplanta\LeitorPlantas::class)->shouldReceive('ler')->once()->andReturn($casa);
        $f = app(Ferramentas::class)->criar($u, 'planta', $this->foto());
        Queue::fake();
        app(Ferramentas::class)->iniciar($f->refresh());

        // first: the plan read into the 3D model; nothing drawn yet, the page now renders it from above
        app()->call([new FerramentaFramesJob($f->id, false), 'handle']);
        $f->refresh();
        $this->assertSame([FerramentaIa::A_ENQUADRAR, $casa], [$f->estado, $f->opcoes['casa']]);
        Http::assertNotSent(fn (HttpRequest $r) => str_contains($r->url(), 'createTask'));
        $this->actingAs($u)->get(route('ferramentas.video', $f->id))->assertOk()->assertSee('imoplantaEnvios', false)
            ->assertSee('/render', false);

        $png = UploadedFile::fake()->image('vista-1.png', 1600, 900);
        $this->actingAs($u)->post(route('ferramentas.render', $f->id), ['render' => $png, 'salas' => '[]'])->assertOk();
        $this->actingAs($u)->post(route('ferramentas.render', $f->id), ['render' => $png])->assertStatus(409);   // once
        Queue::assertPushed(FerramentaFramesJob::class, 2);

        app()->call([new FerramentaFramesJob($f->id, false), 'handle']);
        $f->refresh();
        $this->assertSame(FerramentaIa::A_APROVAR, $f->estado);
        $this->assertNotSame($f->original, $f->inicio);   // the bare footprint, drawn from the render
        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), 'createTask') && $r['model'] === 'nano-banana-pro'
            && str_contains($r['input']['prompt'], 'photorealistic 3D FLOOR PLAN'));

        $this->assertTrue(app(Ferramentas::class)->aprovar($f));
        app()->call([new FerramentaVideoJob($f->id, false), 'handle']);
        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), 'createTask') && $r['model'] === 'kling-3.0/video'
            && $r['input']['sound'] === true && str_contains($r['input']['prompt'], 'overhead shot of a 3D floor plan'));
    }

    public function test_credits_divide_into_tenths_the_cleanup_uses_one_and_gives_it_back_on_failure(): void
    {
        Queue::fake();
        $u = User::factory()->cliente()->create();
        DB::table('compras')->insert(['user_id' => $u->id, 'sessao' => 'cs_d', 'total' => 2000, 'videos' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $f = app(Ferramentas::class)->criar($u, 'limpeza', $this->foto());

        $this->assertTrue(app(Ferramentas::class)->iniciar($f));
        $this->assertSame([0.9, 0.1], [$u->creditos(), $f->refresh()->creditos]);
        $this->assertSame('0,9', \App\Services\Pagamentos\Creditos::txt($u->creditos()));
        $this->assertSame('0,1 crédito de vídeo', \App\Services\Pagamentos\Creditos::rotulo(0.1));

        app(Ferramentas::class)->devolver($f, 'falhou');
        $this->assertSame(1, $u->creditos());   // whole again
        $g = app(Ferramentas::class)->criar($u, 'construcao', $this->foto());
        $this->assertFalse(app(Ferramentas::class)->iniciar($g));   // a build's 3 credits: not enough
    }

    public function test_each_type_of_works_has_its_own_price(): void
    {
        Queue::fake();
        $u = User::factory()->cliente()->create();
        DB::table('compras')->insert(['user_id' => $u->id, 'sessao' => 'cs_obras', 'total' => 10000, 'videos' => 10, 'created_at' => now(), 'updated_at' => now()]);
        $gastou = function (string $obra) use ($u) {
            $antes = $u->creditos();
            $f = app(Ferramentas::class)->criar($u, 'remodelacao', $this->foto());
            app(Ferramentas::class)->obra($f, $obra);
            $this->assertTrue(app(Ferramentas::class)->iniciar($f->refresh()));

            return round($antes - $u->creditos(), 1);
        };
        $this->assertSame([2.5, 2.0, 3.0], [$gastou('interior'), $gastou('exterior'), $gastou('ruina')]);
        $this->assertSame([0.5, 0.5, 2, 1], [Ferramentas::creditos('lateral'), Ferramentas::creditos('avanco'), Ferramentas::creditos('drone'), Ferramentas::creditos('planta')]);
        $this->assertSame(2, Ferramentas::creditosDemo('remodelacao-exterior'));
    }

    public function test_a_stopped_job_is_logged_with_its_video_and_refunded_and_no_kie_credits_is_critical(): void
    {
        Queue::fake();
        \Illuminate\Support\Facades\Log::spy();
        $u = $this->cliente(1);
        $f = $this->video($u);
        app(Ferramentas::class)->iniciar($f);
        $antes = $u->creditos();

        (new FerramentaFramesJob($f->id, false))->failed(new \RuntimeException('Job has timed out'));   // killed by the worker
        $this->assertSame(FerramentaIa::RASCUNHO, $f->refresh()->estado);
        $this->assertSame($antes + 2, $u->creditos());   // the drone's 2 credits back
        \Illuminate\Support\Facades\Log::shouldHaveReceived('error')->withArgs(fn ($m, $c) => str_contains($m, 'Ferramentas IA') && $c['video'] === $f->id && $c['ferramenta'] === 'drone');

        config(['mail.default' => 'array']);
        User::factory()->create(['is_admin' => true, 'email' => 'admin@imocena.test']);
        Ferramentas::registarFalha('vídeo', $f, new \RuntimeException('kie.ai: Credits insufficient : top up [code 402]'));
        Ferramentas::registarFalha('vídeo', $f, new \RuntimeException('kie.ai: Credits insufficient : top up [code 402]'));
        \Illuminate\Support\Facades\Log::shouldHaveReceived('critical')->withArgs(fn ($m) => str_contains($m, 'KIE.AI SEM CRÉDITOS'));
        $enviados = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(1, $enviados);   // once an hour, not once per failed video
        $this->assertSame('admin@imocena.test', $enviados[0]->getEnvelope()->getRecipients()[0]->getAddress());
        $this->assertStringContainsString('kie.ai sem créditos', $enviados[0]->getOriginalMessage()->getSubject());
    }
}
