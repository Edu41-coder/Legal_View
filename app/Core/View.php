<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;
use Throwable;

final class View
{
    /**
     * Renderiza una vista dentro de un layout. La vista recibe $data como variables.
     *
     * @param array<string, mixed> $data
     */
    public static function render(string $view, array $data = [], ?string $layout = 'layouts/main'): string
    {
        $content = self::partial($view, $data);

        return $layout === null ? $content : self::partial($layout, $data + ['content' => $content]);
    }

    /** @param array<string, mixed> $data */
    public static function partial(string $view, array $data = []): string
    {
        $file = dirname(__DIR__) . '/Views/' . $view . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("Vista no encontrada: $view");
        }

        $level = ob_get_level();
        ob_start();
        try {
            (static function (string $__file, array $__data): void {
                extract($__data, EXTR_SKIP);
                require $__file;
            })($file, $data);

            return (string) ob_get_clean();
        } catch (Throwable $e) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
            throw $e;
        }
    }

    /** Escapa texto para HTML. */
    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** Archivo de public/assets con su version, para que el navegador no use uno antiguo. */
    public static function asset(string $path): string
    {
        $file = dirname(__DIR__, 2) . '/public/assets/' . $path;

        return self::url('assets/' . $path) . (is_file($file) ? '?v=' . filemtime($file) : '');
    }

    /** Fecha de la base de datos en formato dd/mm/aaaa hh:mm. */
    public static function date(?string $value): string
    {
        return $value === null ? '—' : date('d/m/Y H:i', strtotime($value));
    }

    public static function url(string $path = '/'): string
    {
        return Config::get('app.url', '') . '/' . ltrim($path, '/');
    }
}
