<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use RuntimeException;

final class Role extends Model
{
    public const ADMIN = 'admin';
    public const INVESTIGADOR = 'investigador';

    protected const TABLE = 'roles';
    protected const FILLABLE = ['name', 'description'];

    public static function idByName(string $name): int
    {
        $id = self::run('SELECT id FROM roles WHERE name = ?', [$name])->fetchColumn();
        if ($id === false) {
            throw new RuntimeException("No existe el rol '$name'.");
        }

        return (int) $id;
    }
}
