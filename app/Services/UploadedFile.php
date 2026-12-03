<?php

declare(strict_types=1);

namespace App\Services;

/** Comprueba un archivo subido desde el ordenador del usuario. */
final class UploadedFile
{
    /** Tipos admitidos y la firma con la que debe empezar el archivo; '' si es texto. */
    public const TYPES = [
        'pdf' => ['application/pdf', ['%PDF-']],
        'doc' => ['application/msword', ["\xD0\xCF\x11\xE0"]],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', ["PK\x03\x04"]],
        'xls' => ['application/vnd.ms-excel', ["\xD0\xCF\x11\xE0"]],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', ["PK\x03\x04"]],
        'ppt' => ['application/vnd.ms-powerpoint', ["\xD0\xCF\x11\xE0"]],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', ["PK\x03\x04"]],
        'odt' => ['application/vnd.oasis.opendocument.text', ["PK\x03\x04"]],
        'ods' => ['application/vnd.oasis.opendocument.spreadsheet', ["PK\x03\x04"]],
        'odp' => ['application/vnd.oasis.opendocument.presentation', ["PK\x03\x04"]],
        'rtf' => ['application/rtf', ['{\rtf']],
        'txt' => ['text/plain', []],
        'csv' => ['text/csv', []],
        'jpg' => ['image/jpeg', ["\xFF\xD8\xFF"]],
        'png' => ['image/png', ["\x89PNG\r\n\x1A\n"]],
        'gif' => ['image/gif', ['GIF87a', 'GIF89a']],
        'webp' => ['image/webp', ['RIFF']],
    ];
    /** Se pueden abrir en el navegador sin riesgo. */
    public const VIEWABLE = ['pdf', 'jpg', 'png', 'gif', 'webp'];
    public const IMAGES = ['jpg', 'png', 'gif', 'webp'];

    public const MAX_BYTES = 20 * 1024 * 1024;
    /** Espacio total de los archivos subidos por un usuario. */
    public const QUOTA_BYTES = 500 * 1024 * 1024;

    private function __construct(
        public readonly string $name,
        public readonly string $format,
        public readonly int $size,
        public readonly string $temporary
    ) {
    }

    /** @param array{name: string, tmp_name: string, error: int, size: int} $file */
    public static function check(array $file): self
    {
        $original = mb_scrub(basename(str_replace('\\', '/', $file['name'])), 'UTF-8');
        $original = trim((string) preg_replace('/\p{C}+/u', '', $original));
        $fail = static fn (string $why): DocumentException => new DocumentException("«{$original}»: $why");

        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE || $file['size'] > self::MAX_BYTES) {
            throw $fail('pesa demasiado (máximo ' . self::MAX_BYTES / 1024 / 1024 . ' MB).');
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw $fail('no se pudo subir. Inténtalo de nuevo.');
        }
        $format = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        $format = $format === 'jpeg' ? 'jpg' : $format;
        if (!isset(self::TYPES[$format])) {
            throw $fail('este tipo de archivo no se admite.');
        }
        if ($file['size'] === 0) {
            throw $fail('está vacío.');
        }
        if (!self::matches($file['tmp_name'], self::TYPES[$format][1])) {
            throw $fail('el contenido no corresponde a su extensión.');
        }
        $name = mb_substr(trim(pathinfo($original, PATHINFO_FILENAME)), 0, 200);

        return new self($name !== '' ? $name : 'Documento', $format, $file['size'], $file['tmp_name']);
    }

    /** @param list<string> $signatures */
    private static function matches(string $path, array $signatures): bool
    {
        $start = (string) file_get_contents($path, false, null, 0, 8192);
        if ($signatures === []) {
            // Texto: sin bytes nulos, salvo UTF-16.
            return !str_contains($start, "\0") || str_starts_with($start, "\xFF\xFE") || str_starts_with($start, "\xFE\xFF");
        }
        foreach ($signatures as $signature) {
            if (str_starts_with($start, $signature)) {
                return true;
            }
        }

        return false;
    }
}
