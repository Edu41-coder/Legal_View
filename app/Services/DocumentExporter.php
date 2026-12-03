<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\View;
use App\Models\Document;
use App\Models\Folder;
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

    /** Un PDF de un texto mas grande tardaria demasiado. */
    private const MAX_PRINT_TEXT = 300_000;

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
     * ZIP con las carpetas del usuario. Los documentos escritos van en HTML (se
     * abren en el navegador y en Word) y los subidos, en su formato original.
     *
     * @param list<array<string, mixed>> $documents
     * @param array<int, array<string, mixed>> $folders Todas las carpetas del usuario.
     * @param int|null $root Carpeta desde la que empiezan las rutas del ZIP.
     * @return string Archivo temporal; se borra solo al terminar la peticion.
     */
    public static function zip(array $documents, array $folders, ?int $root = null): string
    {
        $file = tempnam(sys_get_temp_dir(), 'lv');
        if ($file === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal');
        }
        register_shutdown_function(static fn () => @unlink($file));
        $zip = new ZipArchive();
        if ($zip->open($file, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo crear el ZIP');
        }
        $start = count(Folder::path($folders, $root));
        $prefix = static fn (?int $id): string => implode('', array_map(
            static fn (array $f): string => $f['name'] . '/',
            array_slice(Folder::path($folders, $id), $start)
        ));
        // Tambien las carpetas vacias.
        foreach (Folder::tree($folders, $root) as $folder) {
            $zip->addEmptyDir($prefix((int) $folder['id']), ZipArchive::FL_ENC_UTF_8);
        }
        foreach ($documents as $document) {
            // El id evita que dos documentos con el mismo nombre se pisen.
            $entry = $prefix($document['folder_id']) . self::fileName($document['name'])
                . '-' . $document['id'] . '.' . $document['file_format'];
            $added = Document::isEditable($document)
                ? $zip->addFromString($entry, self::export($document, 'html'), ZipArchive::FL_ENC_UTF_8)
                : $zip->addFile(DocumentStorage::file($document['file_path']), $entry, 0, 0, ZipArchive::FL_ENC_UTF_8);
            if (!$added) {
                throw new RuntimeException("No se pudo anadir $entry al ZIP");
            }
        }
        if (!$zip->close()) {
            throw new RuntimeException('No se pudo terminar el ZIP');
        }

        return $file;
    }

    /**
     * Formatos en los que se puede descargar.
     *
     * @param array<string, mixed> $document
     * @return list<string>
     */
    public static function formats(array $document): array
    {
        return Document::isEditable($document) ? array_keys(self::FORMATS) : [$document['file_format']];
    }

    /**
     * Se puede abrir (e imprimir) en el navegador.
     *
     * @param array<string, mixed> $document
     */
    public static function isPrintable(array $document): bool
    {
        return Document::isEditable($document)
            || in_array($document['file_format'], UploadedFile::VIEWABLE, true)
            || (in_array($document['file_format'], ['txt', 'csv'], true) && $document['file_size'] <= self::MAX_PRINT_TEXT);
    }

    /**
     * PDF de un texto subido.
     *
     * @param array<string, mixed> $document
     */
    public static function textToPdf(array $document): string
    {
        $text = DocumentStorage::read($document['file_path']);
        if (str_starts_with($text, "\xFF\xFE") || str_starts_with($text, "\xFE\xFF")) {
            $text = mb_convert_encoding($text, 'UTF-8', 'UTF-16');
        } elseif (!mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
        }
        $text = mb_scrub((string) preg_replace('/\A\xEF\xBB\xBF/', '', $text), 'UTF-8');

        return PdfExporter::render((string) $document['name'], nl2br(View::e($text)), null);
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
