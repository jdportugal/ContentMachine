<?php

namespace App\Livewire;

use App\Services\Contas\LinkDeAcesso;
use App\Services\Ferramentas\Ferramentas;
use App\Services\Leads\Convites;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * The free AI video's form on each /ia/<type> page (user, 2026-12-05: "like the video form, the email first and then
 * the image on the next step, mobile optimised"). Step 1: name and email (recorded at once as ia-email, so someone who
 * leaves before the photo is still known; an email that already has an account gets a sign-in link instead). Step 2:
 * the photo and the type's own options; the AI starts at once (Ferramentas::criarGratis).
 */
class IaGratis extends Component
{
    use WithFileUploads;

    public string $demo = '';

    /** email | foto | conta (that email already has an account: the link was sent) */
    public string $passo = 'email';

    public string $nome = '';

    public string $email = '';

    public bool $marketing = false;

    /** The honeypot: a bot fills it. */
    public string $site = '';

    public $foto = null;

    public string $texto = '';

    public string $direcao = '';

    public function mount(string $demo): void
    {
        $this->demo = $demo;
        $this->direcao = (string) array_key_first($this->tipo()['direcao'] ?? []) ?: '';
        if ($guardado = session('ia_inicio')) {   // back on the page: carry on from the photo
            [$this->nome, $this->email] = [(string) $guardado['nome'], (string) $guardado['email']];
            $this->passo = 'foto';
        }
    }

    private function tipo(): array
    {
        return Ferramentas::lista()[Ferramentas::demos()[$this->demo]['ferramenta']];
    }

    public function continuar(LinkDeAcesso $contas): void
    {
        if ($this->site !== '') {
            return;
        }
        $this->nome = trim((string) preg_replace('/\s+/u', ' ', $this->nome));
        $this->email = mb_strtolower(trim($this->email));
        $this->validate([
            'nome' => ['required', 'string', 'min:2', 'max:80', 'not_regex:/(https?:|www\.|@|\/)/i'],
            'email' => ['required', 'email:rfc', 'max:190'],
        ], [
            'nome.*' => 'Escreva o seu nome.',
            'email.required' => 'Escreva o seu email.',
            'email.*' => 'Este email não parece estar certo.',
        ]);
        if (RateLimiter::tooManyAttempts($chave = 'ia-inicio:'.request()->ip(), 20)) {
            $this->addError('email', 'Recebemos muitos pedidos deste endereço. Tente novamente daqui a uma hora.');

            return;
        }
        RateLimiter::hit($chave, 3600);
        Convites::evento('ia-email', null, ['email' => $this->email, 'nota' => mb_substr($this->demo.' · '.$this->nome, 0, 255)]);
        if ($this->marketing) {
            Convites::evento('inicio-marketing', null, ['email' => $this->email, 'nota' => mb_substr(Landing::MARKETING, 0, 255)]);
        }
        if ($user = User::whereRaw('lower(email) = ?', [$this->email])->first()) {
            $contas->enviar($user, 'Entre na Imocena e faça o seu vídeo IA',
                'Este email já tem conta Imocena. Clique no botão para entrar e fazer o vídeo com os créditos da sua conta.', Ferramentas::linkDemo($this->demo));
            $this->passo = 'conta';

            return;
        }
        session(['ia_inicio' => ['nome' => $this->nome, 'email' => $this->email]]);
        $this->resetErrorBag();
        $this->passo = 'foto';
    }

    public function voltar(): void
    {
        session()->forget('ia_inicio');
        $this->passo = 'email';
    }

    public function criar(Ferramentas $ferramentas)
    {
        $this->validate([
            'foto' => 'required|image|mimes:jpg,jpeg,png,webp|max:15360',
            'texto' => 'nullable|string|max:300',
        ], [
            'foto.required' => 'Escolha uma fotografia.',
            'foto.*' => 'A fotografia tem de ser uma imagem JPG, PNG ou WebP com menos de 15 MB.',
        ]);
        $direcao = isset(($this->tipo()['direcao'] ?? [])[$this->direcao]) ? $this->direcao : null;
        $f = $ferramentas->criarGratis($this->email, $this->demo, $this->foto, $this->texto, $direcao, $this->nome);
        if ($f === 'conta') {
            $this->passo = 'conta';

            return null;
        }
        if ($f === 'limite') {
            $this->addError('foto', 'Já foram pedidos vídeos grátis a partir desta ligação hoje. Volte amanhã ou entre na sua conta.');

            return null;
        }
        session()->forget('ia_inicio');
        app(\App\Services\Marketing\MetaConversoes::class)->enviar('Lead', 'ia-'.$f->id, ['content_name' => $this->demo], $f->user->email, \App\Services\Marketing\Origem::atual());

        session()->flash('medir_lead_ia', ['id' => $f->id, 'demo' => $this->demo]);   // the browser's Lead, fired on the next page (x-medicao)
        return $this->redirectRoute('ferramentas.video', $f->id, navigate: false);
    }

    public function render()
    {
        return view('livewire.ia-gratis', ['tipo' => $this->tipo(), 'd' => Ferramentas::demos()[$this->demo]]);
    }
}
