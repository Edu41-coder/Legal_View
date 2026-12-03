<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Services\DocumentException;
use Throwable;

/** Carpetas del espacio personal. Sin parent_id, la carpeta esta en la raiz. */
final class Folder extends OwnedModel
{
    /** Niveles de subcarpetas. Debe ser menor de 15, el maximo de borrados en cadena de InnoDB. */
    public const MAX_DEPTH = 10;
    public const MAX_PER_USER = 1000;
    public const NAME_LENGTH = 100;

    protected const TABLE = 'folders';
    protected const FILLABLE = ['user_id', 'parent_id', 'name'];

    /**
     * Ejecuta cambios del espacio de un usuario de uno en uno, para que dos
     * peticiones a la vez no creen nombres repetidos, ciclos ni pasen el limite.
     *
     * @template T
     * @param callable(): T $work
     * @return T
     */
    public static function locked(int $userId, callable $work): mixed
    {
        $db = Database::connection();
        $db->beginTransaction();
        try {
            self::run('SELECT id FROM users WHERE id = ? FOR UPDATE', [$userId])->fetch();
            $result = $work();
            $db->commit();

            return $result;
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /** @return array<int, array<string, mixed>> Carpetas del usuario por id, en orden alfabetico. */
    public static function allOf(int $userId): array
    {
        $rows = self::run('SELECT * FROM folders WHERE user_id = ? ORDER BY name, id', [$userId])->fetchAll();

        return array_column($rows, null, 'id');
    }

    /**
     * Arbol aplanado: cada carpeta seguida de sus subcarpetas.
     *
     * @param array<int, array<string, mixed>> $folders
     * @return list<array<string, mixed>> Con la clave extra depth (1 en la raiz).
     */
    public static function tree(array $folders, ?int $parentId = null, int $depth = 1): array
    {
        $tree = [];
        foreach (self::children($folders, $parentId) as $folder) {
            $tree[] = $folder + ['depth' => $depth];
            array_push($tree, ...self::tree($folders, (int) $folder['id'], $depth + 1));
        }

        return $tree;
    }

    /**
     * @param array<int, array<string, mixed>> $folders
     * @return list<array<string, mixed>>
     */
    public static function children(array $folders, ?int $parentId): array
    {
        return array_values(array_filter(
            $folders,
            static fn (array $f): bool => $f['parent_id'] === $parentId
        ));
    }

    /**
     * De la raiz a la carpeta.
     *
     * @param array<int, array<string, mixed>> $folders
     * @return list<array<string, mixed>>
     */
    public static function path(array $folders, ?int $id): array
    {
        $path = [];
        while ($id !== null && isset($folders[$id])) {
            array_unshift($path, $folders[$id]);
            $id = $folders[$id]['parent_id'];
        }

        return $path;
    }

    /** @param array<int, array<string, mixed>> $folders */
    public static function pathName(array $folders, ?int $id): string
    {
        return implode('/', array_column(self::path($folders, $id), 'name'));
    }

    /**
     * La carpeta y todas las que contiene.
     *
     * @param array<int, array<string, mixed>> $folders
     * @return list<int>
     */
    public static function withDescendants(array $folders, int $id): array
    {
        return [$id, ...array_map('intval', array_column(self::tree($folders, $id), 'id'))];
    }

    /** Comprueba el nombre con las reglas de Windows y lo devuelve. */
    public static function validName(string $name): string
    {
        $name = trim($name);
        if ($name === '' || !mb_check_encoding($name, 'UTF-8') || mb_strlen($name, 'UTF-8') > self::NAME_LENGTH) {
            throw new DocumentException('Escribe un nombre de carpeta de hasta ' . self::NAME_LENGTH . ' caracteres.');
        }
        if (preg_match('#[\\\\/:*?"<>|\p{C}]#u', $name)) {
            throw new DocumentException('El nombre de la carpeta no puede contener \\ / : * ? " < > |');
        }
        if (str_ends_with($name, '.')) {
            throw new DocumentException('El nombre de la carpeta no puede acabar en punto.');
        }
        if (preg_match('/\A(CON|PRN|AUX|NUL|COM\d|LPT\d)(\.|\z)/i', $name)) {
            throw new DocumentException('Windows no permite ese nombre de carpeta. Elige otro.');
        }

        return $name;
    }

    public static function add(int $userId, ?int $parentId, string $name): int
    {
        $name = self::validName($name);

        return self::locked($userId, static function () use ($userId, $parentId, $name): int {
            $folders = self::allOf($userId);
            self::assertParent($folders, $parentId);
            if (count($folders) >= self::MAX_PER_USER) {
                throw new DocumentException('Has llegado al máximo de ' . self::MAX_PER_USER . ' carpetas.');
            }
            if (count(self::path($folders, $parentId)) >= self::MAX_DEPTH) {
                throw new DocumentException('Puede haber como máximo ' . self::MAX_DEPTH . ' niveles de carpetas.');
            }
            self::assertFree($folders, $parentId, $name);

            return self::create(['user_id' => $userId, 'parent_id' => $parentId, 'name' => $name]);
        });
    }

    public static function rename(int $userId, int $id, string $name): void
    {
        $name = self::validName($name);
        self::locked($userId, static function () use ($userId, $id, $name): void {
            $folders = self::allOf($userId);
            if (!isset($folders[$id])) {
                throw new DocumentException('La carpeta ya no existe.');
            }
            self::assertFree($folders, $folders[$id]['parent_id'], $name, $id);
            self::update($id, ['name' => $name]);
        });
    }

    /**
     * Mueve carpetas y documentos. Si algo no se puede mover, no se mueve nada.
     *
     * @param list<int> $folderIds
     * @param list<int> $documentIds
     */
    public static function move(int $userId, array $folderIds, array $documentIds, ?int $target): void
    {
        self::locked($userId, static function () use ($userId, $folderIds, $documentIds, $target): void {
            $folders = self::allOf($userId);
            self::assertParent($folders, $target);
            foreach ($folderIds as $id) {
                if (!isset($folders[$id])) {
                    throw new DocumentException('Alguna carpeta ya no existe.');
                }
                if ($folders[$id]['parent_id'] === $target) {
                    continue;
                }
                if ($target !== null && in_array($target, self::withDescendants($folders, $id), true)) {
                    throw new DocumentException('No puedes mover una carpeta dentro de sí misma.');
                }
                $height = max([0, ...array_column(self::tree($folders, $id), 'depth')]) + 1;
                if (count(self::path($folders, $target)) + $height > self::MAX_DEPTH) {
                    throw new DocumentException('Puede haber como máximo ' . self::MAX_DEPTH . ' niveles de carpetas.');
                }
                self::assertFree($folders, $target, $folders[$id]['name'], $id);
                self::update($id, ['parent_id' => $target]);
                $folders[$id]['parent_id'] = $target;
            }
            Document::moveTo($userId, $documentIds, $target);
        });
    }

    /**
     * Borra carpetas, con todo su contenido, y documentos.
     *
     * @param list<int> $folderIds
     * @param list<int> $documentIds
     * @return list<string> Archivos que hay que borrar del disco.
     */
    public static function remove(int $userId, array $folderIds, array $documentIds): array
    {
        return self::locked($userId, static function () use ($userId, $folderIds, $documentIds): array {
            $folders = self::allOf($userId);
            $all = [];
            foreach ($folderIds as $id) {
                if (isset($folders[$id])) {
                    array_push($all, ...self::withDescendants($folders, $id));
                }
            }
            $files = Document::removeAll($userId, $documentIds, $all);
            foreach ($folderIds as $id) {
                self::run('DELETE FROM folders WHERE id = ? AND user_id = ?', [$id, $userId]);
            }

            return $files;
        });
    }

    /** @param array<int, array<string, mixed>> $folders */
    public static function assertParent(array $folders, ?int $parentId): void
    {
        if ($parentId !== null && !isset($folders[$parentId])) {
            throw new DocumentException('La carpeta de destino ya no existe.');
        }
    }

    /** @param array<int, array<string, mixed>> $folders */
    private static function assertFree(array $folders, ?int $parentId, string $name, ?int $except = null): void
    {
        foreach (self::children($folders, $parentId) as $folder) {
            if ((int) $folder['id'] !== $except && mb_strtolower($folder['name']) === mb_strtolower($name)) {
                throw new DocumentException("Ya existe aquí una carpeta llamada «{$name}».");
            }
        }
    }
}
