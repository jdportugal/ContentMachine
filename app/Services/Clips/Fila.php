<?php

namespace App\Services\Clips;

use App\Services\Clips\Store\ClipStore;

/**
 * Which queue a clip's job runs on (user, 2026-12-05: "videos cannot fail or wait").
 *
 *  - The final render pins every core for minutes, so renders get a queue of their
 *    own with ONE worker: two renders side by side would each take twice as long.
 *  - Everything else (reading the listing, describing photos, voice, script) mostly
 *    waits on outside services, so several workers run it at once and one agent's
 *    video no longer waits for another's.
 *  - Bulk videos (outreach batches: meta fila=bulk) go on their own queues, which the
 *    workers only take when no customer video is waiting.
 */
final class Fila
{
    public const BULK = 'bulk';

    public static function para(?string $clipId, bool $render): string
    {
        $bulk = $clipId !== null && $clipId !== ''
            && (rescue(fn () => app(ClipStore::class)->find($clipId)?->meta['fila'] ?? null, null, report: false)) === self::BULK;

        return ($render ? 'render' : 'default').($bulk ? '-bulk' : '');
    }
}
