<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** Registros que pertenecen a un usuario (columna user_id). */
abstract class OwnedModel extends Model
{
    /** Columna de fecha que ordena los mas recientes. */
    protected const DATE_COLUMN = 'updated_at';

    /** @var list<string> */
    protected const SEARCH_COLUMNS = [];

    public static function countByUser(int $userId): int
    {
        return (int) self::run(
            'SELECT COUNT(*) FROM `' . static::TABLE . '` WHERE user_id = ?',
            [$userId]
        )->fetchColumn();
    }

    /** @return list<array<string, mixed>> */
    public static function recentByUser(int $userId, int $limit): array
    {
        return self::run(
            'SELECT * FROM `' . static::TABLE . '` WHERE user_id = ?
             ORDER BY `' . static::DATE_COLUMN . '` DESC, id DESC LIMIT ' . $limit,
            [$userId]
        )->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public static function findOwned(int $id, int $userId): ?array
    {
        return self::run(
            'SELECT * FROM `' . static::TABLE . '` WHERE id = ? AND user_id = ?',
            [$id, $userId]
        )->fetch() ?: null;
    }

    public static function countOwned(int $userId, string $search): int
    {
        [$where, $params] = self::searchFilter($search);

        return (int) self::run(
            'SELECT COUNT(*) FROM `' . static::TABLE . "` WHERE user_id = ? $where",
            [$userId, ...$params]
        )->fetchColumn();
    }

    /** @return list<array<string, mixed>> */
    public static function searchOwned(int $userId, string $search, int $limit, int $offset): array
    {
        [$where, $params] = self::searchFilter($search);

        return self::run(
            'SELECT * FROM `' . static::TABLE . "` WHERE user_id = ? $where
             ORDER BY `" . static::DATE_COLUMN . "` DESC, id DESC LIMIT $limit OFFSET $offset",
            [$userId, ...$params]
        )->fetchAll();
    }

    /** @return array{string, list<string>} */
    protected static function searchFilter(string $search, string $prefix = ''): array
    {
        if ($search === '') {
            return ['', []];
        }
        $like = '%' . addcslashes($search, '%_\\') . '%';
        $conditions = array_map(static fn (string $c): string => "$prefix`$c` LIKE ?", static::SEARCH_COLUMNS);

        return ['AND (' . implode(' OR ', $conditions) . ')', array_fill(0, count($conditions), $like)];
    }
}
