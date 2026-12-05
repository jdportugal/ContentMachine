<?php

namespace App\Services\Ferramentas;

use App\Models\FerramentaIa;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

/**
 * The free AI video's watermark (user, 2026-12-05: "watermark, 1 credit to remove"): public/marca-ia.png across the
 * middle of the result, 45 % of its width (70 % when it is vertical, a 9:16 photo's result, so it doesn't shrink there). The clean files stay as they are; the customer is served the marked copy
 * (the clip, made once when it is ready) or, for a still, a marked copy cached beside it, until a credit clears it.
 */
class MarcaDagua
{
    private const LARGURA = 0.45;

    private const LARGURA_VERTICAL = 0.7;

    /** Does this video's customer still see the watermark? */
    public static function aplica(FerramentaIa $f): bool
    {
        return $f->gratis && ! $f->limpo_em;
    }

    /** The clip with the watermark, stored beside it; its path, or null when ffmpeg failed (logged). */
    public function video(FerramentaIa $f, string $clip): ?string
    {
        $disk = Storage::disk(config('contentmachine.imoplanta.disk'));
        $destino = preg_replace('/\.mp4$/i', '', $clip).'-marca.mp4';
        $p = new Process([(string) config('services.shorts.ffmpeg', 'ffmpeg'), '-y', '-i', $disk->path($clip), '-i', public_path('marca-ia.png'),
            '-filter_complex', "[1][0]scale2ref=w='iw*if(gt(ih,iw),".self::LARGURA_VERTICAL.','.self::LARGURA.")':h=ow/mdar[m][v];[v][m]overlay=(W-w)/2:(H-h)/2,format=yuv420p[out]",
            '-map', '[out]', '-map', '0:a?', '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '20', '-c:a', 'copy', '-movflags', '+faststart',
            $disk->path($destino)]);
        $p->setTimeout(600)->run();
        if (! $p->isSuccessful() || ! $disk->exists($destino)) {
            Log::warning('Marca de água do vídeo IA falhou', ['video' => $f->id, 'erro' => mb_substr($p->getErrorOutput(), -500)]);

            return null;
        }

        return $destino;
    }

    /** A still (an AI frame, the cleaned photo) with the watermark: made once, cached beside it. Its path, or null. */
    public function imagem(string $caminho): ?string
    {
        $disk = Storage::disk(config('contentmachine.imoplanta.disk'));
        $destino = preg_replace('/\.(jpe?g|png|webp)$/i', '', $caminho).'-marca.jpg';
        if ($disk->exists($destino)) {
            return $destino;
        }
        $im = @imagecreatefromstring((string) $disk->get($caminho));
        $marca = @imagecreatefrompng(public_path('marca-ia.png'));
        if (! $im || ! $marca) {
            return null;
        }
        [$w, $h] = [imagesx($im), imagesy($im)];
        $mw = (int) round($w * ($h > $w ? self::LARGURA_VERTICAL : self::LARGURA));
        $mh = (int) round($mw * imagesy($marca) / imagesx($marca));
        imagealphablending($im, true);
        imagecopyresampled($im, $marca, (int) (($w - $mw) / 2), (int) (($h - $mh) / 2), 0, 0, $mw, $mh, imagesx($marca), imagesy($marca));
        ob_start();
        imagejpeg($im, null, 90);
        $disk->put($destino, (string) ob_get_clean());

        return $destino;
    }
}
