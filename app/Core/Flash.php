<?php

declare(strict_types=1);

namespace App\Core;

/** Mensajes que se muestran una sola vez, en la siguiente pagina. */
final class Flash
{
    /** Tiempo que se ven antes de desaparecer solos. */
    public const SECONDS = 5;

    public static function success(string $message): void
    {
        $_SESSION['flash'][] = ['type' => 'success', 'message' => $message];
    }

    public static function error(string $message): void
    {
        $_SESSION['flash'][] = ['type' => 'danger', 'message' => $message];
    }

    /** @return list<array{type: string, message: string}> */
    public static function pull(): array
    {
        $messages = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);

        return $messages;
    }
}
