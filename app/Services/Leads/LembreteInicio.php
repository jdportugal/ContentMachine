<?php

namespace App\Services\Leads;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

/**
 * Someone gave their name and email on the free-video page ("Onde lhe enviamos o vídeo?")
 * and left without asking for a video. An hour later they get one email with a link back,
 * signed so it opens the page with their name and email already given (no email in the
 * address). Asked for by them (they left the email to get the video), sent once per address,
 * never to anyone who has a video or a purchase, or who opted out.
 */
class LembreteInicio
{
    /** How long after the email was left. */
    public const DEPOIS_MINUTOS = 60;

    /** Older than this, nobody is reminded any more. */
    public const ATE_HORAS = 48;

    /** @return Collection<int, object> the 'email-inicio' events due a reminder now, one per address */
    public function devidos(): Collection
    {
        $eventos = DB::table('landing_eventos')->where('tipo', 'email-inicio')->whereNotNull('email')
            ->where('created_at', '<=', now()->subMinutes(self::DEPOIS_MINUTOS))
            ->where('created_at', '>=', now()->subHours(self::ATE_HORAS))
            ->orderByDesc('id')->get()
            ->unique(fn ($e) => mb_strtolower(trim((string) $e->email)));

        return $eventos->filter(fn ($e) => ! $this->jaTem(mb_strtolower(trim((string) $e->email))))->values();
    }

    /** A video asked for, a purchase, an earlier reminder or an opt-out: no email. */
    private function jaTem(string $email): bool
    {
        if ($email === '') {
            return true;
        }
        $lower = fn ($q, $col) => $q->orWhere(DB::raw("lower($col)"), $email);

        return DB::table('leads')->where(fn ($q) => $lower($lower($lower($q, 'email'), 'email_video'), 'convite_email'))->exists()
            || DB::table('leads')->whereNotNull('marketing_cancelado_em')->where(fn ($q) => $lower($lower($q, 'email'), 'email_video'))->exists()
            || DB::table('compras')->where(DB::raw('lower(email)'), $email)->exists()
            || DB::table('landing_eventos')->where('tipo', 'inicio-lembrete')->where(DB::raw('lower(email)'), $email)->exists();
    }

    public function enviar(object $evento): bool
    {
        $email = mb_strtolower(trim((string) $evento->email));
        if ($this->jaTem($email)) {
            return false;
        }
        $agencias = \App\Livewire\Landing::AGENCIAS;
        $ag = $agencias[(string) $evento->agencia] ?? null;
        $link = URL::temporarySignedRoute('video', now()->addDays(14), array_filter([
            'retomar' => $evento->id,
            'agencia' => $ag ? $evento->agencia : null,
            'utm_source' => 'imocena', 'utm_medium' => 'email', 'utm_campaign' => 'inicio-lembrete',
        ])).'#pedido';
        $nome = trim(strtok((string) ($evento->nota ?? ''), ' ') ?: '');
        $html = view('emails.inicio-lembrete', [
            'nome' => $nome !== '' ? mb_convert_case(mb_strtolower($nome), MB_CASE_TITLE) : '',
            'agencia' => $ag && $evento->agencia !== 'outra' ? $ag['da'] : null,
            'porNome' => isset(\App\Services\RealEstate\ConsultoresPorNome::PORTAIS[(string) $evento->agencia]),
            'link' => $link,
        ])->render();
        Mail::html($html, fn ($m) => $m->to($email)->subject('O vídeo grátis do seu imóvel está à espera'));
        DB::table('landing_eventos')->insert([
            'tipo' => 'inicio-lembrete', 'email' => $email, 'agencia' => $evento->agencia,
            'nota' => 'evento '.$evento->id, 'created_at' => now(),
        ]);

        return true;
    }
}
