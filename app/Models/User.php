<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use InvalidArgumentException;

final class User extends Model
{
    protected const TABLE = 'users';
    protected const FILLABLE = ['role_id', 'name', 'email', 'password', 'is_active'];

    public const SORTABLE = ['name', 'email', 'is_active', 'last_login_at', 'created_at'];

    private const SELECT_WITH_ROLE = 'SELECT u.*, r.name AS role FROM users u JOIN roles r ON r.id = u.role_id';

    /** @return array<string, mixed>|null */
    public static function findByEmail(string $email): ?array
    {
        return self::run(self::SELECT_WITH_ROLE . ' WHERE u.email = ?', [$email])->fetch() ?: null;
    }

    /** @return array<string, mixed>|null */
    public static function findWithRole(int $id): ?array
    {
        return self::run(self::SELECT_WITH_ROLE . ' WHERE u.id = ?', [$id])->fetch() ?: null;
    }

    /** @return array<string, mixed>|null */
    public static function findInvestigador(int $id): ?array
    {
        return self::run(
            self::SELECT_WITH_ROLE . ' WHERE u.id = ? AND r.name = ?',
            [$id, Role::INVESTIGADOR]
        )->fetch() ?: null;
    }

    public static function countInvestigadores(string $search = ''): int
    {
        [$where, $params] = self::investigadorFilter($search);

        return (int) self::run(
            "SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id $where",
            $params
        )->fetchColumn();
    }

    /** @return list<array<string, mixed>> */
    public static function investigadores(
        string $search,
        string $sort,
        string $direction,
        int $limit,
        int $offset
    ): array {
        if (!in_array($sort, self::SORTABLE, true)) {
            throw new InvalidArgumentException("Columna no ordenable: $sort");
        }
        $direction = $direction === 'desc' ? 'DESC' : 'ASC';
        [$where, $params] = self::investigadorFilter($search);

        return self::run(
            self::SELECT_WITH_ROLE . " $where ORDER BY u.`$sort` $direction, u.id ASC LIMIT $limit OFFSET $offset",
            $params
        )->fetchAll();
    }

    /** @return array<string, int> */
    public static function investigadorTotals(): array
    {
        $row = self::run(
            'SELECT COUNT(*) AS total, COALESCE(SUM(u.is_active = 1), 0) AS active
             FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name = ?',
            [Role::INVESTIGADOR]
        )->fetch();

        return [
            'Total' => (int) $row['total'],
            'Activos' => (int) $row['active'],
            'Inactivos' => (int) $row['total'] - (int) $row['active'],
        ];
    }

    /** @return array{documents: int, favorites: int, chats: int} */
    public static function ownedCounts(int $id): array
    {
        $row = self::run(
            'SELECT (SELECT COUNT(*) FROM documents WHERE user_id = ?) AS documents,
                    (SELECT COUNT(*) FROM favorites WHERE user_id = ?) AS favorites,
                    (SELECT COUNT(*) FROM chat_threads WHERE user_id = ?) AS chats',
            [$id, $id, $id]
        )->fetch();

        return array_map('intval', $row);
    }

    /** @return array{string, list<string>} */
    private static function investigadorFilter(string $search): array
    {
        $where = 'WHERE r.name = ?';
        $params = [Role::INVESTIGADOR];
        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $where .= ' AND (u.name LIKE ? OR u.email LIKE ?)';
            array_push($params, $like, $like);
        }

        return [$where, $params];
    }

    public static function touchLastLogin(int $id): void
    {
        self::run('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$id]);
    }
}
