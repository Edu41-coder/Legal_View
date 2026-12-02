<?php

declare(strict_types=1);

namespace App\Core;

use Dotenv\Dotenv;
use RuntimeException;

/**
 * Carga .env y los archivos de config/, y da acceso con notacion de puntos:
 * Config::get('database.host').
 */
final class Config
{
    /** @var array<string, mixed> */
    private static array $items = [];

    public static function load(string $rootPath): void
    {
        $dotenv = Dotenv::createImmutable($rootPath);
        $dotenv->load();

        $dotenv->required(['APP_ENV', 'APP_URL', 'DB_HOST', 'DB_DATABASE', 'DB_USERNAME'])->notEmpty();
        $dotenv->required('DB_PASSWORD'); // puede estar vacia en local
        $dotenv->required('APP_DEBUG')->isBoolean();
        $dotenv->required('DB_PORT')->isInteger();

        foreach (['app', 'database'] as $name) {
            $file = $rootPath . '/config/' . $name . '.php';
            if (!is_file($file)) {
                throw new RuntimeException("Falta el archivo de configuracion: $file");
            }
            self::$items[$name] = require $file;
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::$items;
        foreach (explode('.', $key) as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }

        return $value;
    }
}
