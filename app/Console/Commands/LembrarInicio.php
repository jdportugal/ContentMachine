<?php

namespace App\Console\Commands;

use App\Services\Leads\LembreteInicio;
use Illuminate\Console\Command;

/** One reminder to whoever left their email on the free-video page but no video (see LembreteInicio). Lists by default; --enviar sends. */
class LembrarInicio extends Command
{
    protected $signature = 'leads:lembrar-inicio {--enviar : send (otherwise only list)}';

    protected $description = 'Remind visitors who left their email but did not ask for a free video';

    public function handle(LembreteInicio $lembrete): int
    {
        $devidos = $lembrete->devidos();
        foreach ($devidos as $e) {
            $this->line("#{$e->id} {$e->agencia} {$e->email} ({$e->created_at})");
        }
        if (! $this->option('enviar')) {
            $this->info($devidos->count().' por enviar. Use --enviar para enviar.');

            return self::SUCCESS;
        }
        $n = 0;
        foreach ($devidos as $e) {
            $n += rescue(fn () => $lembrete->enviar($e), false, report: true) ? 1 : 0;
        }
        $this->info("$n emails enviados.");

        return self::SUCCESS;
    }
}
