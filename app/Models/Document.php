<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\DocumentStorage;

final class Document extends OwnedModel
{
    public const VISIBILITIES = ['private' => 'Privado', 'public' => 'Público'];

    protected const TABLE = 'documents';
    protected const FILLABLE = [
        'user_id', 'name', 'description', 'source_url', 'file_format', 'file_path', 'visibility',
    ];
    protected const SEARCH_COLUMNS = ['name', 'description'];

    /** @param array<string, mixed> $data */
    public static function store(int $userId, array $data, string $html): int
    {
        $path = DocumentStorage::create($userId, $html);
        try {
            return self::create($data + ['user_id' => $userId, 'file_format' => 'html', 'file_path' => $path]);
        } catch (\Throwable $e) {
            DocumentStorage::delete($path);
            throw $e;
        }
    }

    /** Documento propio, o publico de otro usuario.
     *
     * @return array<string, mixed>|null
     */
    public static function findVisible(int $id, int $userId): ?array
    {
        return self::run(
            "SELECT d.*, u.name AS author FROM documents d JOIN users u ON u.id = d.user_id
             WHERE d.id = ? AND (d.user_id = ? OR d.visibility = 'public')",
            [$id, $userId]
        )->fetch() ?: null;
    }

    public static function countPublic(string $search): int
    {
        [$where, $params] = self::searchFilter($search, 'd.');

        return (int) self::run(
            "SELECT COUNT(*) FROM documents d WHERE d.visibility = 'public' $where",
            $params
        )->fetchColumn();
    }

    /** @return list<array<string, mixed>> */
    public static function searchPublic(string $search, int $limit, int $offset): array
    {
        [$where, $params] = self::searchFilter($search, 'd.');

        return self::run(
            "SELECT d.*, u.name AS author FROM documents d JOIN users u ON u.id = d.user_id
             WHERE d.visibility = 'public' $where ORDER BY d.updated_at DESC, d.id DESC LIMIT $limit OFFSET $offset",
            $params
        )->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public static function allOf(int $userId): array
    {
        return self::run('SELECT * FROM documents WHERE user_id = ? ORDER BY id', [$userId])->fetchAll();
    }

    /** @return list<string> */
    public static function filesOf(int $userId): array
    {
        return self::run('SELECT file_path FROM documents WHERE user_id = ?', [$userId])
            ->fetchAll(\PDO::FETCH_COLUMN);
    }

    public static function touch(int $id): void
    {
        self::run('UPDATE documents SET updated_at = NOW() WHERE id = ?', [$id]);
    }
}
