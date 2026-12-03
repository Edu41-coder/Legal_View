<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Models\Document;
use App\Models\Folder;
use App\Services\DocumentException;
use App\Services\DocumentExporter;
use App\Services\DocumentStorage;

/** Carpetas de «Mis documentos». */
final class FolderController extends Controller
{
    private const MAX_ITEMS = 500;

    public function create(Request $request): Response
    {
        $parent = self::id($request->input('folder'));

        return $this->attempt($request, 'Carpeta creada.', static function () use ($request, $parent): void {
            Folder::add(self::userId(), $parent, $request->input('name'));
        });
    }

    public function rename(Request $request, string $id): Response
    {
        $folder = $this->findOrFail($id);

        return $this->attempt($request, 'Nombre cambiado.', static function () use ($request, $folder): void {
            Folder::rename(self::userId(), (int) $folder['id'], $request->input('name'));
        });
    }

    /** Mueve la seleccion a la carpeta target; sin target, a la raiz. */
    public function move(Request $request): Response
    {
        [$folders, $documents] = $this->items($request);
        $target = self::id($request->input('target'));

        return $this->attempt($request, 'Elementos movidos.', static function () use ($folders, $documents, $target): void {
            Folder::move(self::userId(), $folders, $documents, $target);
        });
    }

    /** Borra la seleccion; las carpetas, con todo su contenido. */
    public function delete(Request $request): Response
    {
        [$folders, $documents] = $this->items($request);

        return $this->attempt($request, 'Elementos borrados.', static function () use ($folders, $documents): void {
            array_map(DocumentStorage::delete(...), Folder::remove(self::userId(), $folders, $documents));
        });
    }

    /** Una carpeta, con sus subcarpetas, en un ZIP. */
    public function download(Request $request, string $id): Response
    {
        $folder = $this->findOrFail($id);
        $folders = Folder::allOf(self::userId());
        $ids = Folder::withDescendants($folders, (int) $folder['id']);
        $documents = Document::inFolders(self::userId(), $ids);
        if ($documents === []) {
            Flash::error('La carpeta no tiene documentos que descargar.');
            return $this->back($folder['parent_id']);
        }

        return $this->file(
            DocumentExporter::zip($documents, $folders, (int) $folder['id']),
            'application/zip',
            DocumentExporter::fileName($folder['name']) . '.zip'
        );
    }

    /** @param callable(): void $work */
    private function attempt(Request $request, string $success, callable $work): Response
    {
        try {
            $work();
            Flash::success($success, 5);
        } catch (DocumentException $e) {
            Flash::error($e->getMessage());
        }

        return $this->back(self::id($request->input('folder')));
    }

    private function back(?int $folderId): Response
    {
        $exists = $folderId !== null && Folder::findOwned($folderId, self::userId()) !== null;

        return $this->redirect('/documents' . ($exists ? "?folder=$folderId" : ''));
    }

    /**
     * Seleccion en el formato «f3,d12» (f: carpeta, d: documento).
     *
     * @return array{list<int>, list<int>}
     */
    private function items(Request $request): array
    {
        $items = explode(',', $request->input('items'));
        if (count($items) > self::MAX_ITEMS) {
            throw new HttpException(400, 'Demasiados elementos');
        }
        $selected = ['f' => [], 'd' => []];
        foreach ($items as $item) {
            if (!preg_match('/\A([fd])(\d{1,9})\z/', $item, $m)) {
                throw new HttpException(400, 'Seleccion no valida');
            }
            $selected[$m[1]][] = (int) $m[2];
        }

        return [array_values(array_unique($selected['f'])), array_values(array_unique($selected['d']))];
    }

    /** @return array<string, mixed> */
    private function findOrFail(string $id): array
    {
        $number = self::id($id);
        $folder = $number === null ? null : Folder::findOwned($number, self::userId());

        return $folder ?? throw new HttpException(404, 'Carpeta no encontrada');
    }

    private static function id(string $value): ?int
    {
        if ($value === '') {
            return null;
        }

        return preg_match('/\A\d{1,9}\z/', $value) ? (int) $value : throw new HttpException(404, 'Carpeta no encontrada');
    }

    private static function userId(): int
    {
        return (int) Auth::user()['id'];
    }
}
