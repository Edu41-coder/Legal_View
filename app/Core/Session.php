<?php

declare(strict_types=1);

namespace App\Core;

final class Session
{
    public static function start(): void
    {
        $url = parse_url((string) Config::get('app.url'));
        session_name('legal_view');
        session_start([
            'use_strict_mode' => true,
            'use_only_cookies' => true,
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
            'cookie_secure' => ($url['scheme'] ?? '') === 'https',
            'cookie_path' => rtrim($url['path'] ?? '', '/') . '/',
        ]);
    }

    /** Vacia la sesion y cambia su identificador. */
    public static function reset(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }
}
