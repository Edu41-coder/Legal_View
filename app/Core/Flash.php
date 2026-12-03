<?php

declare(strict_types=1);

namespace App\Core;

/** Mensajes que se muestran una sola vez, en la siguiente pagina. */
final class Flash
{
    /** Con $seconds, el mensaje desaparece solo pasado ese tiempo. */
    public static function success(string $message, ?int $seconds = null): void
    {
        $_SESSION['flash'][] = ['type' => 'success', 'message' => $message, 'seconds' => $seconds];
    }

    public static function error(string $message): void
    {
        $_SESSION['flash'][] = ['type' => 'danger', 'message' => $message];
    }

    /** @return list<array{type: string, message: string, seconds?: int|null}> */
    public static function pull(): array
    {
        $messages = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);

        return $messages;
    }
}
