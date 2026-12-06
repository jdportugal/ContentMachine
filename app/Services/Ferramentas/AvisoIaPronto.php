<?php

namespace App\Services\Ferramentas;

use App\Models\FerramentaIa;
use App\Services\Contas\LinkDeAcesso;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * "O seu vídeo está pronto" for an AI video (Ferramentas IA): Kling takes minutes and the customer
 * often leaves the page (2026-12-06: the first free drone video failed, was made again later, and
 * nothing told him). Sent when a clip (or a new version of it) is ready, with a button that signs
 * them in straight to the video for 7 days. Never to admins (their tests); never throws.
 */
class AvisoIaPronto
{
    public const DIAS = 7;

    public function __construct(private LinkDeAcesso $links) {}

    public function enviar(FerramentaIa $f, bool $novaVersao = false): bool
    {
        $user = $f->user;
        if (! $user || $user->isAdmin() || trim((string) $user->email) === '') {
            return false;
        }
        try {
            $nome = trim((string) strtok((string) $user->name, ' '));
            $html = view('emails.ia-pronto', [
                'nome' => $nome !== '' && ! str_contains($nome, '@') && ! preg_match('/\d/', $nome) ? $nome : null,
                'tipo' => $f->tipo()['nome'] ?? 'IA',
                'link' => $this->links->url($user, route('ferramentas.video', $f->id, false), self::DIAS * 24 * 60),
                'novaVersao' => $novaVersao,
                'marca' => MarcaDagua::aplica($f),
                'dias' => self::DIAS,
            ])->render();
            $assunto = $novaVersao ? 'A nova versão do seu vídeo está pronta' : 'O seu vídeo está pronto';
            Mail::html($html, fn ($m) => $m->to($user->email)->subject($assunto));

            return true;
        } catch (\Throwable $e) {
            Log::warning('Ferramentas IA: aviso de vídeo pronto não enviado', ['video' => $f->id, 'erro' => $e->getMessage()]);

            return false;
        }
    }
}
