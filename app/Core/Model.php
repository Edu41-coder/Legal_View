<?php

declare(strict_types=1);

namespace App\Core;

use InvalidArgumentException;
use PDOStatement;

/**
 * Operaciones comunes. Cada modelo define TABLE y las columnas que se pueden
 * escribir (FILLABLE); cualquier otra columna se rechaza.
 */
abstract class Model
{
    protected const TABLE = '';

    /** @var list<string> */
    protected const FILLABLE = [];

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        return self::run('SELECT * FROM `' . static::TABLE . '` WHERE id = ?', [$id])->fetch() ?: null;
    }

    /** @return list<array<string, mixed>> */
    public static function all(): array
    {
        return self::run('SELECT * FROM `' . static::TABLE . '` ORDER BY id')->fetchAll();
    }

    /** @param array<string, mixed> $data */
    public static function create(array $data): int
    {
        self::assertFillable($data);
        $columns = implode(', ', array_map(fn (string $c) => "`$c`", array_keys($data)));
        $marks = implode(', ', array_fill(0, count($data), '?'));
        self::run('INSERT INTO `' . static::TABLE . "` ($columns) VALUES ($marks)", array_values($data));

        return (int) Database::connection()->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public static function update(int $id, array $data): void
    {
        self::assertFillable($data);
        $set = implode(', ', array_map(fn (string $c) => "`$c` = ?", array_keys($data)));
        self::run('UPDATE `' . static::TABLE . "` SET $set WHERE id = ?", [...array_values($data), $id]);
    }

    public static function delete(int $id): bool
    {
        return self::run('DELETE FROM `' . static::TABLE . '` WHERE id = ?', [$id])->rowCount() > 0;
    }

    /** @param list<mixed> $params */
    protected static function run(string $sql, array $params = []): PDOStatement
    {
        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement;
    }

    /** @param array<string, mixed> $data */
    private static function assertFillable(array $data): void
    {
        $unknown = array_diff(array_keys($data), static::FILLABLE);
        if ($data === [] || $unknown !== []) {
            throw new InvalidArgumentException('Columnas no permitidas o datos vacios: ' . implode(', ', $unknown));
        }
    }
}
