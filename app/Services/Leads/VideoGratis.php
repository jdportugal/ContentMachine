<?php

namespace App\Services\Leads;

use App\Services\Contas\LinkDeAcesso;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

/**
 * "Quer um vídeo 100% gratuito para o seu imóvel?" (organic Reels and Stories, Dec 2026; user, 2026-12-02).
 *
 * People who comment VÍDEO get the campaign link by DM (/gratis-ig, /gratis-fb). The video is made as any
 * free video, with the watermark, so they see it work first; the ready email (and the ready screen) asks them
 * to confirm their email, one tap, no password. The tap proves the email, makes their account (signed in),
 * and cleans the video. One per email and one per agent: a second one gets the usual offer.
 *
 * Why after the video and not an account first: on a phone from Instagram, sign-up before seeing anything
 * is where most people would leave; after seeing their video they want it clean, and we get a verified email.
 */
class VideoGratis
{
    public const SESSAO = 'gratis';

    public function __construct(private LeadVideo $videos, private LinkDeAcesso $contas) {}

    /** Is the campaign still taking new videos? */
    public static function ativa(): bool
    {
        return now('Europe/Lisbon')->lte(Carbon::parse((string) config('contentmachine.promocoes.gratis.ate'), 'Europe/Lisbon'));
    }

    /** The campaign code for a video asked for now from this browser, or null. */
    public static function daSessao(): ?string
    {
        return session(self::SESSAO) && self::ativa() ? (string) config('contentmachine.promocoes.gratis.campanha') : null;
    }

    /** Has this lead its free clean video still to confirm? */
    public static function pendente(object $lead): bool
    {
        return ! empty($lead->gratis) && empty($lead->gratis_confirmado_em) && empty($lead->pago_em) && empty($lead->oferta_em)
            && AvisoPronto::destino($lead) !== null && ! self::jaUsou($lead);
    }

    /** Another video from this email or this agent already had its free clean version. */
    public static function jaUsou(object $lead): bool
    {
        $email = mb_strtolower((string) AvisoPronto::destino($lead));

        return DB::table('leads')->where('id', '!=', $lead->id)->whereNotNull('gratis_confirmado_em')
            ->where(function ($q) use ($email, $lead) {
                $q->whereRaw('lower(email_video) = ?', [$email])->orWhereRaw('lower(email) = ?', [$email]);
                if (! empty($lead->consultor)) {
                    $q->orWhere('consultor', $lead->consultor);
                }
            })->exists();
    }

    /** The one-tap link in the email. */
    public static function link(object $lead): string
    {
        return URL::temporarySignedRoute('gratis.confirmar', now()->addDays((int) config('contentmachine.promocoes.gratis.confirmar_dias', 14)), ['lead' => $lead->id]);
    }

    /**
     * The tap: the email is theirs. Returns 'limpo' (cleaned now), 'ja' (this one was already),
     * 'usado' (this email or agent had theirs) or 'sem' (nothing to clean).
     */
    public function confirmar(object $lead): string
    {
        if (! empty($lead->gratis_confirmado_em)) {
            return 'ja';
        }
        $email = AvisoPronto::destino($lead);
        if (empty($lead->gratis) || $email === null) {
            return 'sem';
        }
        $user = $this->contas->contaPara($email, $lead->nome ?? null);
        if (empty($lead->user_id)) {
            DB::table('leads')->where('id', $lead->id)->update(['user_id' => $user->id, 'updated_at' => now()]);
        }
        if (! $user->isAdmin()) {
            $this->contas->entrar($user);   // also marks the email verified
        }
        if (self::jaUsou($lead)) {
            Convites::evento('gratis-repetido', $lead, ['email' => $email]);

            return 'usado';
        }
        if (! empty($lead->pago_em) || ! empty($lead->oferta_em)) {
            return 'ja';
        }
        if (! $this->videos->limpar($lead)) {
            Log::warning('Vídeo grátis: sem clip para limpar', ['lead' => $lead->id]);

            return 'sem';
        }
        DB::table('leads')->where('id', $lead->id)->update(['gratis_confirmado_em' => now(), 'oferta_em' => now(), 'updated_at' => now()]);
        Convites::evento('gratis-confirmado', $lead, ['email' => $email]);

        return 'limpo';
    }

    /** "Reenviar o email": the confirm link on its own (the ready email was missed or went to spam). */
    public function reenviar(object $lead): bool
    {
        $email = AvisoPronto::destino($lead);
        if (! self::pendente($lead) || $email === null) {
            return false;
        }
        $html = view('emails.gratis-confirmar', ['nome' => trim(strtok((string) ($lead->nome ?? ''), ' ') ?: ''), 'link' => self::link($lead)])->render();
        rescue(fn () => Mail::html($html, fn ($m) => $m->to($email)->subject('Confirme o seu email e receba o vídeo sem marca d’água')), report: true);
        Convites::evento('gratis-reenviado', $lead, ['email' => $email]);

        return true;
    }
}
