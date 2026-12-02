<?php

declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;
use RuntimeException;

/** Archivos HTML de los documentos, fuera de la carpeta publica. */
final class DocumentStorage
{
    private const ROOT = __DIR__ . '/../../storage/documents';

    /** Guarda el contenido y devuelve la ruta relativa. */
    public static function create(int $userId, string $html): string
    {
        $directory = self::ROOT . '/' . $userId;
        if (!is_dir($directory) && !@mkdir($directory, 0770) && !is_dir($directory)) {
            throw new RuntimeException("No se pudo crear $directory");
        }
        $path = $userId . '/' . bin2hex(random_bytes(16)) . '.html';
        self::write($path, $html);

        return $path;
    }

    public static function write(string $path, string $html): void
    {
        $file = self::file($path);
        $temporary = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($temporary, $html) !== strlen($html) || !@rename($temporary, $file)) {
            @unlink($temporary);
            throw new RuntimeException("No se pudo guardar $path");
        }
    }

    public static function read(string $path): string
    {
        $html = @file_get_contents(self::file($path));
        if ($html === false) {
            throw new RuntimeException("No se pudo leer $path");
        }

        return $html;
    }

    public static function delete(string $path): void
    {
        $file = self::file($path);
        if (is_file($file) && !@unlink($file)) {
            error_log("No se pudo borrar $path");
        }
    }

    private static function file(string $path): string
    {
        if (!preg_match('#\A\d+/[0-9a-f]{32}\.html\z#', $path)) {
            throw new InvalidArgumentException('Ruta de documento no valida');
        }

        return self::ROOT . '/' . $path;
    }
}
