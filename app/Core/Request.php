<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $body
     * @param array<string, mixed> $files
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        private readonly array $query = [],
        private readonly array $body = [],
        private readonly array $files = []
    ) {
    }

    public static function capture(): self
    {
        $path = parse_url('http://x' . ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $path = is_string($path) ? rawurldecode($path) : '/';

        // Quita el subdirectorio donde vive public/ (p. ej. /Legal_View/public).
        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        if ($base !== '' && ($path === $base || str_starts_with($path, $base . '/'))) {
            $path = substr($path, strlen($base));
        }
        if ($path === '/index.php' || str_starts_with($path, '/index.php/')) {
            $path = substr($path, strlen('/index.php'));
        }

        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            '/' . trim($path, '/'),
            $_GET,
            $_POST,
            $_FILES
        );
    }

    /** Parametro de la URL; ignora los que no sean texto (p. ej. arrays). */
    public function query(string $key, string $default = ''): string
    {
        $value = $this->query[$key] ?? null;

        return is_string($value) ? $value : $default;
    }

    /**
     * Archivos de un campo con varios archivos (nombre[]).
     *
     * @return list<array{name: string, tmp_name: string, error: int, size: int}>
     */
    public function uploads(string $key): array
    {
        $field = $this->files[$key] ?? null;
        $files = [];
        foreach (is_array($field) && is_array($field['name']) ? $field['name'] : [] as $i => $name) {
            if (is_string($name) && $field['error'][$i] !== UPLOAD_ERR_NO_FILE) {
                $files[] = [
                    'name' => $name, 'tmp_name' => $field['tmp_name'][$i],
                    'error' => $field['error'][$i], 'size' => $field['size'][$i],
                ];
            }
        }

        return $files;
    }

    /** Campo de formulario; ignora los que no sean texto. */
    public function input(string $key, string $default = ''): string
    {
        $value = $this->body[$key] ?? null;

        return is_string($value) ? $value : $default;
    }
}
