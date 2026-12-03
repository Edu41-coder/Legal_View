<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Core\HttpException;
use App\Core\Markdown;
use App\Core\Request;
use App\Core\Response;
use App\Models\ChatMessage;
use App\Models\Document;
use App\Models\Folder;
use App\Services\DocumentException;
use App\Services\DocumentExporter;
use App\Services\DocumentStorage;
use App\Services\HtmlCleaner;
use App\Services\UploadedFile;
use App\Services\WebImporter;

final class DocumentController extends Controller
{
    use SendsDocuments;

    private const PER_PAGE = 10;
    private const PER_FOLDER = 50;
    private const EDITOR = 'https://cdn.jsdelivr.net/npm/tinymce@8.11.0/tinymce.min.js';

    /** Explorador de carpetas; con una busqueda, busca en todas. */
    public function index(Request $request): Response
    {
        $userId = (int) Auth::user()['id'];
        $folderId = $this->folderId($request->query('folder'));
        $search = $this->searchTerm($request);
        $folders = Folder::allOf($userId);
        $searching = $search !== '';

        $total = $searching ? Document::countOwned($userId, $search) : Document::countInFolder($userId, $folderId);
        [$page, $pages, $offset] = $this->paginate($request, $total, self::PER_FOLDER);
        $children = $searching
            ? array_values(array_filter($folders, static fn (array $f): bool => mb_stripos($f['name'], $search) !== false))
            : Folder::children($folders, $folderId);

        return $this->view('documents/explorer', [
            'title' => 'Mis documentos',
            'active' => 'documents',
            'breadcrumb' => ['Inicio' => '/', 'Mis documentos' => null],
            'scripts' => ['explorer.js'],
            'folderId' => $searching ? null : $folderId,
            'folders' => $folders,
            'tree' => Folder::tree($folders),
            'path' => Folder::path($folders, $folderId),
            'children' => $children,
            'documents' => $searching
                ? Document::searchOwned($userId, $search, self::PER_FOLDER, $offset)
                : Document::inFolder($userId, $folderId, self::PER_FOLDER, $offset),
            'hasDocuments' => Document::countByUser($userId) > 0,
            'search' => $search, 'total' => $total, 'page' => $page, 'pages' => $pages,
        ]);
    }

    /** Archivos del ordenador del usuario. Con json=1 responde para JavaScript. */
    public function upload(Request $request): Response
    {
        $userId = (int) Auth::user()['id'];
        $folderId = $this->folderId($request->input('folder'));
        $errors = [];
        $saved = 0;
        foreach ($request->uploads('files') as $file) {
            try {
                Document::upload($userId, $folderId, UploadedFile::check($file));
                $saved++;
            } catch (DocumentException $e) {
                $errors[] = $e->getMessage();
            }
        }
        if ($saved === 0 && $errors === []) {
            $errors[] = 'No se ha recibido ningún archivo.';
        }
        if ($request->input('json') === '1') {
            return Response::json(['saved' => $saved, 'errors' => $errors]);
        }
        array_map(Flash::error(...), $errors);
        if ($saved > 0) {
            Flash::success("Archivos subidos: $saved.", 5);
        }

        return $this->redirect('/documents' . ($folderId === null ? '' : "?folder=$folderId"));
    }

    /** Abre en el navegador un PDF o una imagen subidos. */
    public function open(Request $request, string $id): Response
    {
        $document = $this->findVisibleOrFail($id);
        $format = $document['file_format'];
        if (!in_array($format, UploadedFile::VIEWABLE, true)) {
            throw new HttpException(404, 'Este documento no se puede abrir en el navegador');
        }

        return $this->file(
            DocumentStorage::file($document['file_path']),
            UploadedFile::TYPES[$format][0],
            DocumentExporter::fileName($document['name']) . ".$format",
            'inline'
        );
    }

    public function publicIndex(Request $request): Response
    {
        $search = $this->searchTerm($request);
        $total = Document::countPublic($search);
        [$page, $pages, $offset] = $this->paginate($request, $total, self::PER_PAGE);

        return $this->list('Documentos públicos', 'documents/public', $search, $total, $page, $pages,
            Document::searchPublic($search, self::PER_PAGE, $offset));
    }

    public function show(Request $request, string $id): Response
    {
        $document = $this->findVisibleOrFail($id);

        return $this->view('documents/show', [
            'title' => $document['name'],
            'active' => 'documents',
            'breadcrumb' => ['Inicio' => '/', 'Documentos' => '/documents', $document['name'] => null],
            'document' => $document,
            'isOwner' => (int) $document['user_id'] === (int) Auth::user()['id'],
            // Se limpia tambien al mostrar, por si el archivo cambio por otra via.
            'html' => Document::isEditable($document)
                ? HtmlCleaner::clean(DocumentStorage::read($document['file_path'])) : null,
        ]);
    }

    public function download(Request $request, string $id, string $format): Response
    {
        return $this->sendDocument($this->findVisibleOrFail($id), $format);
    }

    /** Todos los documentos propios en un ZIP. */
    public function downloadAll(Request $request): Response
    {
        $documents = Document::allOf((int) Auth::user()['id']);
        if ($documents === []) {
            Flash::error('No tienes documentos que descargar.');
            return $this->redirect('/documents');
        }

        return $this->file(
            DocumentExporter::zip($documents, Folder::allOf((int) Auth::user()['id'])),
            'application/zip',
            'mis-documentos-' . date('Y-m-d') . '.zip'
        );
    }

    public function new(Request $request): Response
    {
        return $this->form(null, [
            'name' => '', 'description' => '', 'visibility' => 'private',
            'folder_id' => $this->folderId($request->query('folder')),
        ], '');
    }

    public function create(Request $request): Response
    {
        return $this->save($request, null);
    }

    public function edit(Request $request, string $id): Response
    {
        $document = $this->findOwnedOrFail($id);

        return $this->form(
            $document,
            $document,
            Document::isEditable($document) ? DocumentStorage::read($document['file_path']) : ''
        );
    }

    public function update(Request $request, string $id): Response
    {
        return $this->save($request, $this->findOwnedOrFail($id));
    }

    /** Convierte una pagina web en documento. */
    public function import(Request $request): Response
    {
        $folderId = $this->folderId($request->input('folder'));
        try {
            $url = trim($request->input('url'));
            if (!mb_check_encoding($url, 'UTF-8') || strlen($url) > 2048) {
                throw new DocumentException('La dirección web no es válida.');
            }
            $page = WebImporter::import($url);
        } catch (DocumentException $e) {
            Flash::error($e->getMessage());
            return $this->redirect('/documents' . ($folderId === null ? '' : "?folder=$folderId"));
        }

        return $this->storeAndEdit(
            $page['title'],
            $page['html'],
            strlen($page['url']) <= 2048 ? $page['url'] : null,
            $folderId
        );
    }

    /** Guarda una respuesta del chat como documento. */
    public function fromMessage(Request $request): Response
    {
        $id = $request->input('message_id');
        $message = ctype_digit($id) ? ChatMessage::findOwnedReply((int) $id, (int) Auth::user()['id']) : null;
        if ($message === null) {
            throw new HttpException(404, 'Respuesta no encontrada');
        }

        return $this->storeAndEdit($message['title'], HtmlCleaner::clean(Markdown::toHtml($message['content'])), null);
    }

    public function confirmDelete(Request $request, string $id): Response
    {
        return $this->view('documents/delete', [
            'title' => 'Borrar documento',
            'active' => 'documents',
            'breadcrumb' => ['Inicio' => '/', 'Documentos' => '/documents', 'Borrar' => null],
            'document' => $this->findOwnedOrFail($id),
        ]);
    }

    public function delete(Request $request, string $id): Response
    {
        $document = $this->findOwnedOrFail($id);
        Document::delete((int) $document['id']);
        DocumentStorage::delete($document['file_path']);
        Flash::success('Documento borrado.');

        return $this->redirect('/documents' . ($document['folder_id'] === null ? '' : '?folder=' . $document['folder_id']));
    }

    private function storeAndEdit(string $name, string $html, ?string $sourceUrl, ?int $folderId = null): Response
    {
        $id = Document::store((int) Auth::user()['id'], [
            'name' => mb_substr($name, 0, 255),
            'folder_id' => $folderId,
            'source_url' => $sourceUrl,
            'visibility' => 'private',
        ], $html);
        Flash::success('Documento creado. Revísalo y cambia lo que quieras.');

        return $this->redirect("/documents/$id/edit");
    }

    /** @param array<string, mixed>|null $document */
    private function save(Request $request, ?array $document): Response
    {
        $data = [
            'name' => trim($request->input('name')),
            'description' => trim($request->input('description')),
            'visibility' => $request->input('visibility'),
        ];
        // Los archivos subidos no tienen texto que editar.
        $hasText = $document === null || Document::isEditable($document);
        $raw = $request->input('content');
        $errors = [];
        if ($data['name'] === '' || !mb_check_encoding($data['name'], 'UTF-8') || mb_strlen($data['name'], 'UTF-8') > 255) {
            $errors['name'] = 'Escribe un nombre de hasta 255 caracteres.';
        }
        if (!mb_check_encoding($data['description'], 'UTF-8') || mb_strlen($data['description'], 'UTF-8') > 2000) {
            $errors['description'] = 'La descripción puede tener hasta 2000 caracteres.';
        }
        if (!isset(Document::VISIBILITIES[$data['visibility']])) {
            $errors['visibility'] = 'Elige quién puede verlo.';
        }
        $html = '';
        try {
            $html = $hasText ? HtmlCleaner::clean($raw) : '';
            if ($hasText && trim(strip_tags($html)) === '') {
                $errors['content'] = 'Escribe el contenido del documento.';
            }
        } catch (DocumentException $e) {
            $errors['content'] = $e->getMessage();
        }
        $folderId = $document === null ? $this->folderId($request->input('folder')) : $document['folder_id'];
        if ($errors !== []) {
            return $this->form($document, $data + ['folder_id' => $folderId], $html !== '' ? $html : mb_scrub($raw, 'UTF-8'), $errors);
        }

        if ($document === null) {
            $id = Document::store((int) Auth::user()['id'], $data + ['folder_id' => $folderId], $html);
        } else {
            $id = (int) $document['id'];
            if ($hasText) {
                DocumentStorage::write($document['file_path'], $html);
            }
            Document::update($id, $data);
            Document::touch($id);
        }
        Flash::success('Documento guardado.');

        return $this->redirect("/documents/$id");
    }

    /** Carpeta propia indicada en la peticion; null es la raiz. */
    private function folderId(string $value): ?int
    {
        if ($value === '') {
            return null;
        }
        if (!preg_match('/\A\d{1,9}\z/', $value) || Folder::findOwned((int) $value, (int) Auth::user()['id']) === null) {
            throw new HttpException(404, 'Carpeta no encontrada');
        }

        return (int) $value;
    }

    /** @return array<string, mixed> */
    private function findOwnedOrFail(string $id): array
    {
        $document = ctype_digit($id) ? Document::findOwned((int) $id, (int) Auth::user()['id']) : null;

        return $document ?? throw new HttpException(404, 'Documento no encontrado');
    }

    /** @return array<string, mixed> */
    private function findVisibleOrFail(string $id): array
    {
        $document = ctype_digit($id) ? Document::findVisible((int) $id, (int) Auth::user()['id']) : null;

        return $document ?? throw new HttpException(404, 'Documento no encontrado');
    }

    /** @param list<array<string, mixed>> $documents */
    private function list(
        string $title,
        string $path,
        string $search,
        int $total,
        int $page,
        int $pages,
        array $documents
    ): Response {
        return $this->view('documents/index', [
            'title' => $title,
            'active' => 'documents',
            'breadcrumb' => ['Inicio' => '/', $title => null],
            'path' => $path, 'documents' => $documents,
            'userId' => (int) Auth::user()['id'],
            'search' => $search, 'total' => $total, 'page' => $page, 'pages' => $pages,
        ]);
    }

    /**
     * @param array<string, mixed>|null $document
     * @param array<string, mixed> $values
     * @param array<string, string> $errors
     */
    private function form(?array $document, array $values, string $html, array $errors = []): Response
    {
        $title = $document === null ? 'Nuevo documento' : 'Editar documento';
        $hasText = $document === null || Document::isEditable($document);

        return $this->view('documents/form', [
            'title' => $title,
            'active' => 'documents',
            'breadcrumb' => ['Inicio' => '/', 'Documentos' => '/documents', $title => null],
            'externalScripts' => $hasText ? [self::EDITOR] : [],
            'scripts' => $hasText ? ['document-editor.js'] : [],
            'action' => 'documents' . ($document === null ? '' : '/' . $document['id']),
            'values' => $values,
            'hasText' => $hasText,
            'html' => $html,
            'errors' => $errors,
        ], $errors === [] ? 200 : 422);
    }
}
