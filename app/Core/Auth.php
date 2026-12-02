<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\Role;
use App\Models\User;
use SensitiveParameter;

final class Auth
{
    /** @var array<string, mixed>|null */
    private static ?array $user = null;

    public static function attempt(string $email, #[SensitiveParameter] string $password): bool
    {
        $user = User::findByEmail($email);

        // Se comprueba siempre un hash para no revelar, por el tiempo de
        // respuesta, si el correo existe.
        $hash = $user['password'] ?? Security::DUMMY_HASH;
        $valid = password_verify($password, $hash);
        if ($user === null || !$valid || (int) $user['is_active'] !== 1) {
            return false;
        }

        Session::reset();
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['password_mark'] = self::passwordMark($user);
        User::touchLastLogin((int) $user['id']);
        self::$user = $user;

        return true;
    }

    /**
     * Usuario de la sesion. Se lee de la base en cada peticion: desactivarlo,
     * borrarlo o cambiar su contrasena cierra sus sesiones.
     *
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        if (self::$user !== null) {
            return self::$user;
        }
        if (!isset($_SESSION['user_id'])) {
            return null;
        }

        $user = User::findWithRole((int) $_SESSION['user_id']);
        if (
            $user === null
            || (int) $user['is_active'] !== 1
            || !hash_equals(self::passwordMark($user), $_SESSION['password_mark'] ?? '')
        ) {
            Session::reset();
            return null;
        }

        return self::$user = $user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? null) === Role::ADMIN;
    }

    public static function logout(): void
    {
        self::$user = null;
        Session::reset();
    }

    /** @param array<string, mixed> $user */
    private static function passwordMark(array $user): string
    {
        return hash('sha256', $user['password']);
    }
}
