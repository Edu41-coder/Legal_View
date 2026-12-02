<?php

declare(strict_types=1);

namespace App\Services;

use DOMDocument;
use DOMXPath;
use Smalot\PdfParser\Config as PdfConfig;
use Smalot\PdfParser\Parser as PdfParser;
use Throwable;

/** Convierte una pagina web, un PDF o un texto en HTML limpio. */
final class WebImporter
{
    private const MIN_TEXT = 30;

    /** @return array{title: string, html: string, url: string} */
    public static function import(string $url): array
    {
        $page = WebFetcher::get($url);
        $type = strtolower(trim(explode(';', $page['type'])[0]));
        $title = '';

        if (str_starts_with($page['body'], '%PDF-')) {
            [$title, $html] = self::fromPdf($page['body']);
        } elseif ($type === 'text/plain') {
            $html = self::paragraphs(self::utf8($page['body'], $page['type']));
        } elseif ($type === '' || str_contains($type, 'html')) {
            [$title, $html] = self::fromHtml(self::utf8($page['body'], $page['type']));
        } else {
            throw new DocumentException('Solo se pueden convertir páginas web, textos y PDF.');
        }

        $html = HtmlCleaner::clean($html);
        if (mb_strlen(trim(strip_tags($html)), 'UTF-8') < self::MIN_TEXT) {
            throw new DocumentException('No se encontró texto. Puede ser un PDF escaneado o una página que necesita JavaScript.');
        }
        $title = trim(preg_replace('/\s+/u', ' ', mb_scrub($title, 'UTF-8')) ?? '');

        return [
            'title' => $title !== '' ? $title : (string) parse_url($page['url'], PHP_URL_HOST),
            'html' => $html,
            'url' => $page['url'],
        ];
    }

    /** @return array{string, string} */
    private static function fromHtml(string $source): array
    {
        $previous = libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $loaded = $source !== '' && $dom->loadHTML('<?xml encoding="UTF-8">' . $source, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$loaded) {
            throw new DocumentException('La página está vacía.');
        }

        $xpath = new DOMXPath($dom);
        $title = $xpath->query('//title')->item(0)?->textContent ?? '';
        $junk = '//script|//style|//noscript|//nav|//footer|//aside|//form|//iframe|//body/header|//*[@hidden]|//*[@role="navigation"]';
        foreach (iterator_to_array($xpath->query($junk)) as $node) {
            $node->parentNode?->removeChild($node);
        }

        // El bloque principal, si lo hay y contiene buena parte del texto.
        $body = $xpath->query('//body')->item(0) ?? $dom->documentElement;
        $main = $body;
        foreach (['//main', '//*[@role="main"]', '//article'] as $query) {
            $nodes = $xpath->query($query);
            if ($nodes->length === 1 && strlen($nodes->item(0)->textContent) > strlen($body->textContent) / 4) {
                $main = $nodes->item(0);
                break;
            }
        }

        return [$title, (string) $dom->saveHTML($main)];
    }

    /** @return array{string, string} */
    private static function fromPdf(string $source): array
    {
        try {
            $config = new PdfConfig();
            $config->setRetainImageContent(false);
            $config->setDecodeMemoryLimit(64_000_000);
            $pdf = (new PdfParser([], $config))->parseContent($source);
            $title = $pdf->getDetails()['Title'] ?? '';

            return [is_string($title) ? $title : '', self::paragraphs(mb_scrub($pdf->getText(), 'UTF-8'))];
        } catch (Throwable $e) {
            error_log('PDF: ' . $e->getMessage());
            throw new DocumentException('No se pudo leer ese PDF. Puede estar protegido o dañado.', 0, $e);
        }
    }

    private static function paragraphs(string $text): string
    {
        $html = '';
        foreach (preg_split('/\R\s*\R/u', $text) ?: [] as $block) {
            $block = trim($block);
            if ($block !== '') {
                $html .= '<p>' . nl2br(htmlspecialchars($block, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), false) . "</p>\n";
            }
        }

        return $html;
    }

    private static function utf8(string $text, string $contentType): string
    {
        $head = substr($text, 0, 2048);
        $charset = preg_match('/charset=["\']?([\w-]+)/i', $contentType, $m)
            || preg_match('/<meta[^>]+charset=["\']?([\w-]+)/i', $head, $m) ? $m[1] : 'UTF-8';
        if (strcasecmp($charset, 'UTF-8') !== 0 || !mb_check_encoding($text, 'UTF-8')) {
            $from = strcasecmp($charset, 'UTF-8') === 0 ? 'Windows-1252' : $charset;
            $text = @iconv($from, 'UTF-8//IGNORE', $text) ?: mb_scrub($text, 'UTF-8');
        }

        return mb_scrub($text, 'UTF-8');
    }
}
