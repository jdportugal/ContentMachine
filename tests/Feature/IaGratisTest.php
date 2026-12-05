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

    public function test_every_ai_video_type_has_its_page_with_the_free_form(): void
    {
        $this->assertSame(array_keys(Ferramentas::demos()), array_keys(PaginasIa::textos()));
        foreach (array_keys(Ferramentas::demos()) as $demo) {
            $this->get('/ia/'.$demo)->assertOk()->assertSee(PaginasIa::textos()[$demo]['titulo'])->assertSee('O PRIMEIRO É GRÁTIS');
        }
        $this->get('/ia/nao-existe')->assertNotFound();
        $this->get('/ferramentas-ia')->assertSee(route('ferramentas.pagina', 'drone'));
    }

    public function test_a_new_email_gets_an_account_and_the_ai_starts_at_once_without_credits(): void
    {
        $this->post('/ia/remodelacao-ruina', ['email' => 'Nova@Exemplo.pt', 'foto' => $this->foto(), 'texto' => 'moradia T2 em pedra'])
            ->assertRedirect();

        $f = FerramentaIa::sole();
        $this->assertTrue((bool) $f->gratis);
        $this->assertSame('remodelacao', $f->ferramenta);
        $this->assertSame('ruina', $f->obra());
        $this->assertSame('moradia T2 em pedra', $f->opcoes['texto']);
        $this->assertSame(FerramentaIa::A_ENQUADRAR, $f->estado);
        $this->assertSame(0.0, (float) $f->creditos);
        $this->assertSame('nova@exemplo.pt', $f->user->email);
        $this->assertTrue(Auth::check());
        Queue::assertPushed(FerramentaFramesJob::class);
    }

    public function test_an_existing_account_gets_a_sign_in_link_not_a_free_video(): void
    {
        User::factory()->cliente()->create(['email' => 'cliente@exemplo.pt']);
        $this->post('/ia/drone', ['email' => 'CLIENTE@exemplo.pt', 'foto' => $this->foto()])->assertSessionHas('ia_enviado');
        $this->assertSame(0, FerramentaIa::count());
        $this->assertFalse(Auth::check());
    }

    public function test_at_most_two_free_videos_per_connection_a_day(): void
    {
        foreach (['a@x.pt', 'b@x.pt'] as $email) {
            $this->post('/ia/lateral', ['email' => $email, 'foto' => $this->foto()]);
            Auth::logout();
        }
        $this->post('/ia/lateral', ['email' => 'c@x.pt', 'foto' => $this->foto()])->assertSessionHasErrors('email');
        $this->assertSame(2, FerramentaIa::count());
    }

    public function test_the_free_one_takes_no_changes_and_no_new_version(): void
    {
        $this->post('/ia/drone', ['email' => 'n@x.pt', 'foto' => $this->foto()]);
        $f = FerramentaIa::sole();
        $f->update(['estado' => FerramentaIa::A_APROVAR, 'inicio' => $f->original, 'fim' => $f->original]);
        $this->assertFalse(app(Ferramentas::class)->alterar($f->refresh(), 'fim', 'mais alto'));
        $f->update(['estado' => FerramentaIa::PRONTO]);
        $this->assertFalse(app(Ferramentas::class)->refazer($f->refresh(), 'mais devagar'));
    }

    public function test_the_watermark_shows_until_one_credit_clears_it(): void
    {
        $this->post('/ia/limpeza', ['email' => 'n@x.pt', 'foto' => $this->foto()]);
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
}
