<?php

namespace App\Services\RealEstate;

use DOMDocument;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Reads a greenwindows.pt listing (greenwindows.pt/anuncios/<venda|arrendamento>/<id>-<slug>).
 * A small agency in Santa Comba Dão; plain HTML: the title (h1.page-title) with the place under
 * it, the price and "Referência: N" beside it, the gallery (.fotorama img), the figures as
 * "Label: <strong>value</strong>" boxes, the description, and the agent's card (photo, name,
 * mobile). Only some accounts see it (ListingScraper::visivel).
 */
class GreenWindowsListingScraper
{
    private const UA = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/128.0 Safari/537.36';

    public const NOME = 'Green Windows';

    public const TELEFONE = '+351232892542';

    public const AMI = '12986';

    private const BASE = 'https://www.greenwindows.pt';

    /** The white version of the logo: the theme's ground is a deep green, where the green logo would vanish. */
    public const LOGO = self::BASE.'/images/logow.webp';

    public static function supports(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return $host === 'greenwindows.pt' || str_ends_with($host, '.greenwindows.pt');
    }

    /** A listing is /anuncios/<venda|arrendamento>/<id>-<slug>; searches and pages are not. */
    public static function eImovel(string $url): bool
    {
        return (bool) preg_match('#^/anuncios/[^/]+/\d+-[^/]*/?$#i', (string) parse_url($url, PHP_URL_PATH));
    }

    /** @return array Same shape as RemaxListingScraper::scrape(). */
    public function scrape(string $url): array
    {
        return $this->parse(Http::timeout(30)->withHeaders(['User-Agent' => self::UA])->get($url)->throw()->body(), $url);
    }

    public function parse(string $html, string $url): array
    {
        $dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?>'.$html);
        libxml_clear_errors();
        $x = new DOMXPath($dom);
        $cls = fn (string $c) => "contains(concat(' ', normalize-space(@class), ' '), ' {$c} ')";

        $h1 = $x->query("//h1[{$cls('page-title')}]")->item(0);
        $titulo = self::texto($h1);
        $fotos = [];
        foreach ($x->query("//*[{$cls('fotorama')}]//img/@src | //*[{$cls('fotorama')}]//a/@href[contains(., '/images/')]") as $s) {
            $fotos[self::absoluto(strtok(trim($s->nodeValue), '?'))] = true;
        }
        $fotos = array_keys($fotos);
        if ($titulo === '' || $fotos === []) {
            throw new RuntimeException('Could not read the listing (no data or no photos on that page) — is it a single Green Windows listing URL?');
        }

        // The place: the span beside the title ("São João de Areias, Santa Comba Dão, Viseu").
        $local = $h1 ? self::texto($x->query("../span[{$cls('yellow')}]", $h1)->item(0)) : '';

        // Price and reference, in the column beside the title.
        $precoTexto = self::texto($x->query("//*[{$cls('text-end')}]/h3")->item(0));
        $preco = preg_match('/([\d.]+)(?:,\d{1,2})?\s*€/u', $precoTexto, $m) && ($n = (int) str_replace('.', '', $m[1])) > 0 ? $n : null;
        $referencia = preg_match('/Refer[êe]ncia:\s*([\w\-\/]+)/u', self::texto($x->query("//*[{$cls('text-end')}]")->item(0)), $m) ? $m[1] : null;

        // The figures: "Área Bruta: <strong>64 m2</strong>".
        $d = [];
        foreach ($x->query("//*[{$cls('cont-box')}]//div[strong][{$cls('col-6')}]") as $c) {
            $valor = self::texto($x->query('./strong', $c)->item(0));
            $rotulo = trim(str_replace($valor, '', self::texto($c)), " :\u{a0}");
            if ($rotulo !== '' && $valor !== '' && ! isset($d[$rotulo])) {
                $d[$rotulo] = $valor;
            }
        }

        // The description: the box that is not the gallery, the figures nor the agent's card.
        $descricao = '';
        foreach ($x->query("//*[{$cls('cont-box')}]") as $box) {
            if ($x->query(".//*[{$cls('fotorama')}] | .//*[{$cls('col-6')}] | .//h5", $box)->length === 0 && self::texto($box) !== '') {
                $descricao = self::descricao($box);
                break;
            }
        }

        // The agent's card: photo, name (h5), mobile.
        $agente = ['name' => self::NOME, 'phone' => self::TELEFONE, 'photo' => null];
        $h5 = $x->query("//*[{$cls('cont-box')}]//h5")->item(0);
        if ($h5) {
            $card = $h5->parentNode;
            $nome = self::texto($x->query('.//strong', $h5)->item(0)) ?: self::texto($h5);
            $tel = '';
            foreach ($x->query('.//a/@href', $card) as $a) {
                if (str_starts_with(strtolower($a->nodeValue), 'tel:')) {
                    $tel = substr($a->nodeValue, 4);
                    break;
                }
            }
            if ($tel === '' && preg_match('/(?:\+351\s*)?9\d(?:\s?\d){7}/', self::texto($card), $m)) {
                $tel = $m[0];
            }
            $foto = $x->query('.//img/@src', $card)->item(0)?->nodeValue;
            if ($nome !== '' && mb_strlen($nome) <= 60) {
                $agente = [
                    'name' => $nome,
                    'phone' => $tel !== '' ? self::telefone($tel) : self::TELEFONE,
                    'photo' => $foto ? self::absoluto(strtok(trim($foto), '?')) : null,
                ];
            }
        }

        $tipologia = $d['Tipologia'] ?? (preg_match('/\bT(\d+)\b/', $titulo, $m) ? 'T'.$m[1] : null);

        return [
            'url' => $url,
            'title' => $titulo,
            'description' => $descricao,
            'price' => $preco,
            'details' => array_filter([
                'Preço' => $preco !== null ? number_format($preco, 0, ',', ' ').' €'.(str_contains($precoTexto, 'mês') ? '/mês' : '') : 'Sob consulta',
                'Negócio' => str_contains(strtolower((string) parse_url($url, PHP_URL_PATH)), '/arrendamento/') ? 'Arrendamento' : 'Venda',
                'Tipo' => $titulo,
                'Localização' => $local,
                'Referência' => $referencia,
                'Área Útil m²' => self::area($d['Área Útil'] ?? null),
                'Área Bruta m²' => self::area($d['Área Bruta'] ?? null),
                'Área Total do Lote m²' => self::area($d['Área Terreno'] ?? $d['Área do Terreno'] ?? null),
                'Quartos' => $tipologia !== null && preg_match('/T(\d+)/', $tipologia, $m) ? (int) $m[1] : null,
                'Casas de Banho' => self::inteiro($d['WC'] ?? $d['Casas de Banho'] ?? null),
                'Pisos' => self::inteiro($d['Nº de Pisos'] ?? null),
                'Garagem' => $d['Garagem'] ?? null,
                'Ano de Construção' => self::inteiro($d['Ano Construção'] ?? $d['Ano de Construção'] ?? null),
                'Estado' => $d['Condição'] ?? null,
                'Certificado Energético' => $d['Certificado Energético'] ?? null,
            ], fn ($v) => $v !== null && $v !== '' && $v !== 0),
            'photos' => $fotos,
            'videos' => [],
            'agent' => $agente,
            'agency' => self::NOME,
            'logo' => self::LOGO,
            'ami' => preg_match('/AMI\s*(?:n\.?\s*º?\s*)?:?\s*(\d{3,})/u', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'), $m) ? $m[1] : self::AMI,
        ];
    }

    private static function absoluto(string $src): string
    {
        return preg_match('#^https?://#i', $src) ? $src : self::BASE.'/'.ltrim($src, '/');
    }

    private static function telefone(string $t): string
    {
        $n = preg_replace('/\D/', '', $t);

        return strlen($n) === 9 ? '+351'.$n : '+'.ltrim($n, '+');
    }

    private static function area(?string $v): int|float|null
    {
        return $v !== null && preg_match('/([\d.]+(?:,\d+)?)/', $v, $m) && ($a = (float) str_replace(['.', ','], ['', '.'], $m[1])) > 0
            ? (fmod($a, 1.0) === 0.0 ? (int) $a : $a) : null;
    }

    private static function inteiro(?string $v): ?int
    {
        return $v !== null && preg_match('/^(\d+)/', trim($v), $m) ? (int) $m[1] : null;
    }

    private static function texto(?DOMNode $n): string
    {
        return $n ? trim((string) preg_replace('/\s+/u', ' ', str_replace("\u{a0}", ' ', $n->textContent))) : '';
    }

    /** Paragraphs, <br> and list items as lines. */
    private static function descricao(DOMNode $n): string
    {
        $html = (string) $n->ownerDocument->saveHTML($n);
        $html = preg_replace('#</li>|</h\d>|</div>#i', "\n", $html);
        $t = Century21ListingScraper::texto((string) $html);
        $linhas = array_map(fn ($l) => trim((string) preg_replace('/[ \t]+/u', ' ', $l)), explode("\n", str_replace("\u{a0}", ' ', $t)));

        return trim((string) preg_replace("/\n{3,}/", "\n\n", implode("\n", $linhas)));
    }
}
