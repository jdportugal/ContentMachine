<?php

namespace App\Services\Leads;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * "Convide um colega": an agent gets a personal link (imocena.com/?convite=<code>). A colleague
 * who arrives by it gets their own free video, as anyone does; once that video is made, the
 * agent is rewarded.
 *
 * The reward (user, 2026-11-30): until then, the agent's free video came clean, offered next to
 * the buy buttons, and it took the place of the purchase (sales fell from ~17% to ~5% of free
 * videos). Now the invite is offered only after a purchase, and each colleague's free video
 * gives the agent 1 video credit for another property (CREDITO, at most MAX_CREDITOS). Agents
 * whose free video came before CORTE keep the old promise: the links they shared said so.
 *
 * Tracking: the link carries utm_source=convite (channel "convite", see Canal) with the
 * code as utm_content, so visits, leads and purchases are tied to the invite; the lead
 * made through it keeps `convidado_por`; landing_eventos logs each step (tipo convite-*).
 */
class Convites
{
    /** Emails an agent may have us send to colleagues, in all. */
    public const MAX_EMAILS = 10;

    /** Free videos asked for before this kept the old reward (their video, clean). */
    public const CORTE = '2026-11-30 15:00:00';

    /** Credits an agent may earn by inviting colleagues, in all. */
    public const MAX_CREDITOS = 10;

    public function __construct(private LeadVideo $videos) {}

    /** The agent's invite code, made the first time it is asked for. */
    public function codigo(object $lead): string
    {
        if (! empty($lead->convite)) {
            return $lead->convite;
        }
        do {
            $codigo = Str::lower(Str::random(8));
        } while (DB::table('leads')->where('convite', $codigo)->exists());
        DB::table('leads')->where('id', $lead->id)->whereNull('convite')->update(['convite' => $codigo, 'updated_at' => now()]);

        return (string) DB::table('leads')->where('id', $lead->id)->value('convite');
    }

    /** The link to share. $meio: how it travels (whatsapp, link, email), kept as utm_medium. */
    public function link(object $lead, string $meio = 'link'): string
    {
        $q = array_filter([
            'convite' => $this->codigo($lead),
            'agencia' => $lead->agencia ?? null,   // a colleague is likely at the same agency: skip the question
            'utm_source' => 'convite',
            'utm_medium' => $meio,
            'utm_campaign' => 'convite-colega',
            'utm_content' => $this->codigo($lead),
        ]);

        return rtrim((string) config('app.url'), '/').'/video-gratis?'.http_build_query($q);
    }

    /** The lead an invite code belongs to, or null. */
    public function convidante(?string $codigo): ?object
    {
        $codigo = Str::lower(trim((string) $codigo));

        return preg_match('/^[a-z0-9]{6,16}$/', $codigo) ? DB::table('leads')->where('convite', $codigo)->first() : null;
    }

    /** Has this agent still something to unlock (a free video not yet clean)? */
    public static function porDesbloquear(object $lead): bool
    {
        return empty($lead->pago_em) && empty($lead->oferta_em);
    }

    /**
     * What inviting gets this agent, or null when the invite is not offered: 'limpo' (the old promise,
     * their own video clean: free videos before CORTE) or 'credito' (1 video for another property: buyers).
     */
    public static function modo(object $lead): ?string
    {
        if (! empty($lead->created_at) && (string) $lead->created_at < self::CORTE && self::porDesbloquear($lead)) {
            return 'limpo';
        }

        $comprou = ! empty($lead->pago_em)
            || (! empty($lead->user_id) && DB::table('compras')->where('user_id', $lead->user_id)->where('total', '>', 0)->exists());

        return $comprou ? 'credito' : null;
    }

    /** The email to a colleague, on the agent's behalf. Replies go to the agent. */
    public function enviarEmail(object $lead, string $emailColega, string $nome): void
    {
        $link = $this->link($lead, 'email');
        $assunto = $nome.' ofereceu-lhe um vídeo do seu imóvel';
        Mail::html(view('emails.convite', ['nome' => $nome, 'link' => $link])->render(), function ($m) use ($emailColega, $assunto, $lead) {
            $m->to($emailColega)->subject($assunto);
            if (! empty($lead->convite_email)) {
                $m->replyTo($lead->convite_email, $lead->nome ?: null);
            }
        });
        DB::table('convites_enviados')->insert(['lead_id' => $lead->id, 'email' => mb_strtolower($emailColega), 'created_at' => now()]);
    }

    /**
     * A lead's video is ready: if it came by an invite, unlock the inviter's video. Not for
     * the agent's own second listing (same agent page or same name), nor twice.
     */
    public function recompensar(object $novo): bool
    {
        if (empty($novo->convidado_por)) {
            return false;
        }
        $quem = DB::table('leads')->find($novo->convidado_por);
        $modo = $quem ? self::modo($quem) : null;
        if (! $quem || $quem->id === $novo->id || $modo === null) {
            return false;
        }
        $mesmo = (! empty($quem->consultor) && $quem->consultor === ($novo->consultor ?? null))
            || (self::nome($quem->nome ?? null) !== '' && self::nome($quem->nome ?? null) === self::nome($novo->nome ?? null));
        if ($mesmo) {
            Log::info('Convite ignorado: mesmo consultor', ['convidante' => $quem->id, 'lead' => $novo->id]);
            self::evento('convite-ignorado', $quem, ['nota' => 'lead '.$novo->id]);

            return false;
        }
        if ($modo !== 'limpo') {
            return $this->creditar($quem, $novo);
        }
        if (! $this->videos->limpar($quem)) {
            Log::warning('Convite: sem clip para limpar', ['convidante' => $quem->id, 'lead' => $novo->id]);

            return false;
        }
        DB::table('leads')->where('id', $quem->id)->update(['oferta_em' => now(), 'updated_at' => now()]);
        self::evento('convite-recompensa', $quem, ['nota' => 'lead '.$novo->id]);
        Log::info('Convite: vídeo limpo desbloqueado', ['convidante' => $quem->id, 'lead' => $novo->id]);

        if (! empty($quem->convite_email)) {
            rescue(fn () => Mail::html(view('emails.convite-oferta', [
                'nome' => $quem->nome,
                'video' => URL::signedRoute('lead.video', ['lead' => $quem->id]),
                'descarregar' => URL::signedRoute('lead.video', ['lead' => $quem->id, 'download' => 1]),
            ])->render(), fn ($m) => $m->to($quem->convite_email)->subject('O seu vídeo sem marca d’água está pronto')), report: true);
        }

        return true;
    }

    /**
     * The new reward: 1 video credit in the agent's account (made for their email if they have none),
     * once per colleague's lead, up to MAX_CREDITOS; and an email with the sign-in link.
     */
    private function creditar(object $quem, object $novo): bool
    {
        $sessao = 'convite-'.$novo->id;
        if (DB::table('compras')->where('sessao', $sessao)->exists()) {
            return false;
        }
        $email = (string) ($quem->convite_email ?: $quem->email_video ?: $quem->email ?: '');
        $contas = app(\App\Services\Contas\LinkDeAcesso::class);
        $user = (! empty($quem->user_id) ? \App\Models\User::find($quem->user_id) : null)
            ?? ($email !== '' ? (\App\Models\User::porEmail($email) ?? $contas->contaPara($email, $quem->nome ?: null)) : null);
        if (! $user || $user->isAdmin()) {
            Log::warning('Convite: sem conta para creditar', ['convidante' => $quem->id, 'lead' => $novo->id]);

            return false;
        }
        if (DB::table('compras')->where('user_id', $user->id)->where('payment_link', 'convite')->count() >= self::MAX_CREDITOS) {
            self::evento('convite-limite', $quem, ['nota' => 'lead '.$novo->id]);

            return false;
        }
        DB::table('compras')->insert([
            'sessao' => $sessao,
            'payment_link' => 'convite',
            'user_id' => $user->id,
            'email' => $user->email,
            'nome' => $user->name,
            'total' => 0,
            'videos' => 1,
            'videos_usados' => 0,
            'dados' => json_encode(['origem' => 'convite', 'convidante' => $quem->id, 'lead' => $novo->id], JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        self::evento('convite-credito', $quem, ['nota' => 'lead '.$novo->id]);
        Log::info('Convite: +1 vídeo', ['convidante' => $quem->id, 'lead' => $novo->id, 'user' => $user->id]);
        rescue(fn () => $contas->enviar($user, 'O seu colega fez o vídeo: tem +1 vídeo grátis',
            'Um colega que convidou fez o vídeo grátis dele, por isso juntámos 1 vídeo à sua conta Imocena (tem agora '
            .\App\Services\Pagamentos\Creditos::rotulo($user->creditos()).'). Entre e cole o link de outro imóvel seu para o fazer, sem marca d’água.'), report: true);

        return true;
    }

    /** A name to compare: lower case, single spaces. */
    private static function nome(?string $nome): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', (string) $nome)));
    }

    /** One landing_eventos row for the invite funnel. */
    public static function evento(string $tipo, ?object $lead, array $dados = []): void
    {
        rescue(fn () => DB::table('landing_eventos')->insert($dados + [
            'tipo' => $tipo,
            'agencia' => $lead->agencia ?? null,
            'origem' => \App\Services\Marketing\Origem::json(),
            'created_at' => now(),
        ]), report: false);
    }
}
