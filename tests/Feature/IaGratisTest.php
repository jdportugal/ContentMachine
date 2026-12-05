<?php

namespace Tests\Feature;

use App\Jobs\Ferramentas\FerramentaFramesJob;
use App\Models\FerramentaIa;
use App\Models\User;
use App\Services\Ferramentas\Ferramentas;
use App\Services\Ferramentas\MarcaDagua;
use App\Services\Ferramentas\PaginasIa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** One page per AI video type, the first one free for someone not yet registered: no changes, watermarked until 1 credit. */
class IaGratisTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Queue::fake();
    }

    private function foto(): UploadedFile
    {
        return UploadedFile::fake()->image('casa.jpg', 1600, 1000);
    }

    /** The page's form: name and email, then the photo (and the type's options). */
    private function pedir(string $demo, string $email, array $mais = [])
    {
        return Livewire::test(\App\Livewire\IaGratis::class, ['demo' => $demo])
            ->set(['nome' => 'Ana Silva', 'email' => $email])->call('continuar')
            ->set(['foto' => $this->foto(), ...$mais])->call('criar');
    }

    public function test_every_ai_video_type_has_its_page_with_the_free_form(): void
    {
        $this->assertSame(array_keys(Ferramentas::demos()), array_keys(PaginasIa::textos()));
        foreach (array_keys(Ferramentas::demos()) as $demo) {
            $this->get('/ia/'.$demo)->assertOk()->assertSee(PaginasIa::textos()[$demo]['titulo'])->assertSee('O PRIMEIRO É GRÁTIS')->assertSee('Onde lhe enviamos');
        }
        $this->get('/ia/nao-existe')->assertNotFound();
        $this->get('/ferramentas-ia')->assertSee(route('ferramentas.pagina', 'drone'));
    }

    public function test_a_new_email_gets_an_account_and_the_ai_starts_at_once_without_credits(): void
    {
        $this->pedir('remodelacao-ruina', 'Nova@Exemplo.pt', ['texto' => 'moradia T2 em pedra'])->assertRedirect();
        $this->assertSame(1, \Illuminate\Support\Facades\DB::table('landing_eventos')->where('tipo', 'ia-email')->where('email', 'nova@exemplo.pt')->count());

        $f = FerramentaIa::sole();
        $this->assertTrue((bool) $f->gratis);
        $this->assertSame('remodelacao', $f->ferramenta);
        $this->assertSame('ruina', $f->obra());
        $this->assertSame('moradia T2 em pedra', $f->opcoes['texto']);
        $this->assertSame(FerramentaIa::A_ENQUADRAR, $f->estado);
        $this->assertSame(0.0, (float) $f->creditos);
        $this->assertSame('nova@exemplo.pt', $f->user->email);
        $this->assertSame('Ana Silva', $f->user->name);
        $this->assertTrue(Auth::check());
        Queue::assertPushed(FerramentaFramesJob::class);
    }

    public function test_an_existing_account_gets_a_sign_in_link_not_a_free_video(): void
    {
        User::factory()->cliente()->create(['email' => 'cliente@exemplo.pt']);
        Livewire::test(\App\Livewire\IaGratis::class, ['demo' => 'drone'])
            ->set(['nome' => 'Rui', 'email' => 'CLIENTE@exemplo.pt'])->call('continuar')->assertSet('passo', 'conta')->assertSee('Enviámos-lhe um link');
        $this->assertSame(0, FerramentaIa::count());
        $this->assertFalse(Auth::check());
    }

    public function test_at_most_two_free_videos_per_connection_a_day(): void
    {
        foreach (['a@x.pt', 'b@x.pt'] as $email) {
            $this->pedir('lateral', $email, ['direcao' => 'esquerda']);
            Auth::logout();
            session()->forget('ia_inicio');
        }
        $this->pedir('lateral', 'c@x.pt')->assertHasErrors('foto');
        $this->assertSame('esquerda', FerramentaIa::first()->direcao());
        $this->assertSame(2, FerramentaIa::count());
    }

    public function test_the_free_one_takes_no_changes_and_no_new_version(): void
    {
        $this->pedir('drone', 'n@x.pt');
        $f = FerramentaIa::sole();
        $f->update(['estado' => FerramentaIa::A_APROVAR, 'inicio' => $f->original, 'fim' => $f->original]);
        $this->assertFalse(app(Ferramentas::class)->alterar($f->refresh(), 'fim', 'mais alto'));
        $f->update(['estado' => FerramentaIa::PRONTO]);
        $this->assertFalse(app(Ferramentas::class)->refazer($f->refresh(), 'mais devagar'));
    }

    public function test_the_watermark_shows_until_one_credit_clears_it(): void
    {
        $this->pedir('limpeza', 'n@x.pt');
        $f = FerramentaIa::sole();
        $disk = Storage::disk(config('contentmachine.imoplanta.disk'));
        $f->update(['estado' => FerramentaIa::PRONTO, 'inicio' => $f->original, 'fim' => $f->original]);
        $f->refresh();

        // the AI result is served marked; the clean file is untouched
        $this->get(route('ferramentas.ficheiro', [$f->id, 'fim']))->assertOk();
        $this->assertTrue($disk->exists(preg_replace('/\.jpg$/', '', $f->fim).'-marca.jpg'));
        $this->assertTrue(MarcaDagua::aplica($f));

        // no credits: it stays
        $this->assertFalse(app(Ferramentas::class)->tirarMarca($f));
        DB::table('compras')->insert(['user_id' => $f->user_id, 'sessao' => 'cs_1', 'total' => 2000, 'videos' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $this->assertTrue(app(Ferramentas::class)->tirarMarca($f->refresh()));
        $this->assertFalse(MarcaDagua::aplica($f->refresh()));
        $this->assertSame(0, (int) $f->user->creditos());
    }

    public function test_the_email_comes_first_and_a_wrong_one_stays_on_step_one(): void
    {
        Livewire::test(\App\Livewire\IaGratis::class, ['demo' => 'construcao'])
            ->assertSet('passo', 'email')
            ->set(['nome' => 'Ana', 'email' => 'nao-e-email'])->call('continuar')->assertHasErrors('email')->assertSet('passo', 'email')
            ->set('email', 'ana@x.pt')->call('continuar')->assertSet('passo', 'foto')->assertSee('Agora, a fotografia')->assertSee('Que casa quer construir?');
        // back on the page later: straight to the photo
        Livewire::test(\App\Livewire\IaGratis::class, ['demo' => 'construcao'])->assertSet('passo', 'foto')->assertSet('email', 'ana@x.pt');
        $this->assertSame(0, FerramentaIa::count());
    }

    public function test_the_ad_the_page_came_from_is_kept_the_browser_lead_is_handed_over_and_the_report_lists_it(): void
    {
        $ad = ['utm_source' => 'meta', 'utm_medium' => 'paid', 'utm_campaign' => 'IA', 'utm_content' => 'ia-drone-a'];
        session(['origem' => $ad]);
        $this->pedir('drone', 'ad@x.pt');
        $f = FerramentaIa::sole();
        $this->assertSame('ia-drone-a', $f->opcoes['origem']['utm_content']);
        $this->assertSame('drone', $f->opcoes['demo']);
        $this->assertSame(['id' => $f->id, 'demo' => 'drone'], session('medir_lead_ia'));
        $this->assertSame('ia-drone-a', json_decode((string) DB::table('landing_eventos')->where('tipo', 'ia-email')->value('origem'), true)['utm_content']);

        config(['contentmachine.relatorio.token' => $token = 'tok-0123456789abcdef0123456789abcdef']);
        $r = $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/interno/resumo')->assertOk()->json('ia_gratis');
        $this->assertSame(1, $r['emails']);
        $this->assertSame(1, $r['videos']);
        $this->assertSame('drone', $r['lista'][0]['pagina']);
        $this->assertSame('ia-drone-a', $r['lista'][0]['anuncio']);
        $this->assertSame(['emails' => 1, 'videos' => 1, 'pagos' => 0], $r['por_pagina']['drone']);
    }

    public function test_the_measurement_runs_on_the_customers_app_pages_and_fires_what_was_handed_over(): void
    {
        config(['contentmachine.meta_pixel' => '123']);
        $this->pedir('drone', 'm@x.pt');
        $f = FerramentaIa::sole();
        $this->get(route('ferramentas.video', $f->id))->assertOk()->assertSee('leadIa(id, demo) {', false)->assertSee('imocenaMedicao.leadIa('.$f->id, false);
    }

    public function test_the_home_page_shows_every_ai_tool_with_a_link_to_its_free_page(): void
    {
        $r = $this->get('/')->assertOk()->assertSee('FERRAMENTAS IA · O 1.º É GRÁTIS')->assertSee('href="#ia"', false);
        foreach (array_keys(Ferramentas::demos()) as $demo) {
            $r->assertSee(route('ferramentas.pagina', $demo), false)->assertSee(PaginasIa::textos()[$demo]['titulo']);
        }
    }
}
