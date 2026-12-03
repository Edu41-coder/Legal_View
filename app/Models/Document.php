<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\DocumentException;
use App\Services\DocumentStorage;
use App\Services\UploadedFile;

final class Document extends OwnedModel
{
    public const VISIBILITIES = ['private' => 'Privado', 'public' => 'Público'];

    protected const TABLE = 'documents';
    protected const FILLABLE = [
        'user_id', 'folder_id', 'name', 'description', 'source_url', 'file_format', 'file_path', 'file_size', 'visibility',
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

    /** Documento escrito en la aplicacion; los demas son archivos subidos. */
    public static function isEditable(array $document): bool
    {
        return $document['file_format'] === 'html';
    }

    /** Guarda un archivo subido; si el nombre esta repetido en la carpeta, anade un numero. */
    public static function upload(int $userId, ?int $folderId, UploadedFile $file): int
    {
        return Folder::locked($userId, static function () use ($userId, $folderId, $file): int {
            Folder::assertParent(Folder::allOf($userId), $folderId);
            $used = (int) self::run(
                'SELECT COALESCE(SUM(file_size), 0) FROM documents WHERE user_id = ?',
                [$userId]
            )->fetchColumn();
            if ($used + $file->size > UploadedFile::QUOTA_BYTES) {
                throw new DocumentException(
                    "«{$file->name}»: no queda espacio (máximo " . UploadedFile::QUOTA_BYTES / 1024 / 1024 . ' MB por usuario).'
                );
            }
            $taken = self::run(
                'SELECT name FROM documents WHERE user_id = ? AND folder_id <=> ? AND file_format = ?',
                [$userId, $folderId, $file->format]
            )->fetchAll(\PDO::FETCH_COLUMN);
            $taken = array_flip(array_map('mb_strtolower', $taken));
            $name = $file->name;
            for ($n = 2; isset($taken[mb_strtolower($name)]); $n++) {
                $name = "{$file->name} ($n)";
            }
            $path = DocumentStorage::createFromUpload($userId, $file);
            try {
                return self::create([
                    'user_id' => $userId, 'folder_id' => $folderId, 'name' => $name,
                    'file_format' => $file->format, 'file_path' => $path, 'file_size' => $file->size,
                ]);
            } catch (\Throwable $e) {
                DocumentStorage::delete($path);
                throw $e;
            }
        });
    }

    public static function countInFolder(int $userId, ?int $folderId): int
    {
        return (int) self::run(
            'SELECT COUNT(*) FROM documents WHERE user_id = ? AND folder_id <=> ?',
            [$userId, $folderId]
        )->fetchColumn();
    }

    /** @return list<array<string, mixed>> */
    public static function inFolder(int $userId, ?int $folderId, int $limit, int $offset): array
    {
        return self::run(
            "SELECT * FROM documents WHERE user_id = ? AND folder_id <=> ? ORDER BY name, id LIMIT $limit OFFSET $offset",
            [$userId, $folderId]
        )->fetchAll();
    }

    /**
     * @param list<int> $folderIds
     * @return list<array<string, mixed>>
     */
    public static function inFolders(int $userId, array $folderIds): array
    {
        return self::run(
            'SELECT * FROM documents WHERE user_id = ? AND ' . self::in('folder_id', $folderIds) . ' ORDER BY id',
            [$userId, ...$folderIds]
        )->fetchAll();
    }

    /**
     * Mover no cambia la fecha de modificacion.
     *
     * @param list<int> $ids
     */
    public static function moveTo(int $userId, array $ids, ?int $folderId): void
    {
        self::run(
            'UPDATE documents SET folder_id = ?, updated_at = updated_at WHERE user_id = ? AND ' . self::in('id', $ids),
            [$folderId, $userId, ...$ids]
        );
    }

    /**
     * @param list<int> $ids
     * @param list<int> $folderIds
     * @return list<string> Archivos que hay que borrar del disco.
     */
    public static function removeAll(int $userId, array $ids, array $folderIds): array
    {
        $where = 'user_id = ? AND (' . self::in('id', $ids) . ' OR ' . self::in('folder_id', $folderIds) . ')';
        $params = [$userId, ...$ids, ...$folderIds];
        $files = self::run("SELECT file_path FROM documents WHERE $where", $params)->fetchAll(\PDO::FETCH_COLUMN);
        self::run("DELETE FROM documents WHERE $where", $params);

        return $files;
    }

    /** @param list<int> $values */
    private static function in(string $column, array $values): string
    {
        return $values === [] ? '0' : "$column IN (" . implode(', ', array_fill(0, count($values), '?')) . ')';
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
