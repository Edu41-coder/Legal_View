<?php

declare(strict_types=1);

namespace App\Core;

use SensitiveParameter;

final class Security
{
    /** Hash de una contrasena aleatoria descartada; ninguna entrada conocida coincide. */
    public const DUMMY_HASH = '$2y$10$gREAmlnel8KhD./K.9iFO.SM0w8XOJAKz9Ks7AuEeLMrtiFzQG/iy';

    public const PASSWORD_MIN_LENGTH = 8;

    /** bcrypt ignora todo lo que pase de 72 bytes. */
    private const PASSWORD_MAX_BYTES = 72;

    /**
     * Comprueba la politica de contrasenas.
     *
     * @return list<string> Errores; lista vacia si la contrasena es valida.
     */
    public static function passwordErrors(#[SensitiveParameter] string $password): array
    {
        if (!mb_check_encoding($password, 'UTF-8')) {
            return ['La contraseña contiene caracteres no válidos.'];
        }

        $errors = [];
        if (mb_strlen($password, 'UTF-8') < self::PASSWORD_MIN_LENGTH) {
            $errors[] = 'La contraseña debe tener al menos ' . self::PASSWORD_MIN_LENGTH . ' caracteres.';
        }
        if (strlen($password) > self::PASSWORD_MAX_BYTES) {
            $errors[] = 'La contraseña es demasiado larga.';
        }
        if (!preg_match('/\p{L}/u', $password)) {
            $errors[] = 'La contraseña debe contener al menos una letra.';
        }
        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = 'La contraseña debe contener al menos un número.';
        }
        if (!preg_match('/[\p{P}\p{S}]/u', $password)) {
            $errors[] = 'La contraseña debe contener al menos un carácter especial.';
        }

        return $errors;
    }

    /** Token de la sesion contra envios falsos de formularios (CSRF). */
    public static function csrfToken(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="_csrf" value="' . self::csrfToken() . '">';
    }

    public static function validCsrf(string $token): bool
    {
        return isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
    }

    public static function hashPassword(#[SensitiveParameter] string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT);
    }
}
