<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\View;
use RuntimeException;
use ZipArchive;

/** Convierte documentos a archivos descargables. */
final class DocumentExporter
{
    public const FORMATS = [
        'pdf' => 'application/pdf',
        'html' => 'text/html; charset=utf-8',
        'txt' => 'text/plain; charset=utf-8',
    ];

    /** @param array<string, mixed> $document */
    public static function export(array $document, string $format): string
    {
        $html = HtmlCleaner::clean(DocumentStorage::read($document['file_path']));
        $name = (string) $document['name'];
        $source = $document['source_url'];

        return match ($format) {
            'pdf' => PdfExporter::render($name, $html, $source),
            'html' => self::html($name, $html, $source),
            'txt' => self::text($name, $html, $source),
        };
    }

    /**
     * ZIP con los documentos en HTML (se abren en el navegador y en Word).
     *
     * @param list<array<string, mixed>> $documents
     */
    public static function zip(array $documents): string
    {
        $file = tempnam(sys_get_temp_dir(), 'lv');
        if ($file === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal');
        }
        try {
            $zip = new ZipArchive();
            if ($zip->open($file, ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('No se pudo crear el ZIP');
            }
            foreach ($documents as $document) {
                // El id evita que dos documentos con el mismo nombre se pisen.
                $entry = self::fileName($document['name']) . '-' . $document['id'] . '.html';
                if (!$zip->addFromString($entry, self::export($document, 'html'))) {
                    throw new RuntimeException("No se pudo anadir $entry al ZIP");
                }
            }
            if (!$zip->close()) {
                throw new RuntimeException('No se pudo terminar el ZIP');
            }

            return (string) file_get_contents($file);
        } finally {
            @unlink($file);
        }
    }

    /** Nombre de archivo seguro, sin extension. */
    public static function fileName(string $name): string
    {
        $ascii = (string) @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name);
        $slug = substr(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $ascii), '-'), 0, 80);

        return $slug !== '' ? $slug : 'documento';
    }

    private static function html(string $name, string $html, ?string $source): string
    {
        $title = View::e($name);
        $origin = $source === null ? '' : '<p><small>Fuente: ' . View::e($source) . '</small></p>';

        return "<!DOCTYPE html>\n<html lang=\"es\">\n<head>\n<meta charset=\"utf-8\">\n<title>$title</title>\n</head>\n"
            . "<body>\n<h1>$title</h1>\n$origin\n$html\n</body>\n</html>\n";
    }

    private static function text(string $name, string $html, ?string $source): string
    {
        $text = (string) preg_replace('/\s+/u', ' ', $html);
        $text = (string) preg_replace(
            ['#<li\b[^>]*>#i', '#</t[dh]>\s*#i', '#<(br|hr)\b[^>]*>#i', '#</(p|div|h[1-6]|blockquote|pre|table|ul|ol)>#i', '#</(li|tr)>#i'],
            ['- ', "\t", "\n", "\n\n", "\n"],
            $text
        );
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = (string) preg_replace(['/ *\n */', '/\n{3,}/'], ["\n", "\n\n"], $text);

        return $name . "\n" . ($source === null ? '' : "Fuente: $source\n") . "\n" . trim($text) . "\n";
    }
}
