<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Security;
use App\Models\Document;
use App\Models\Folder;
use App\Models\Role;
use App\Models\User;
use App\Services\DocumentExporter;
use App\Services\DocumentStorage;
use PDOException;
use SensitiveParameter;

/** Gestion de los investigadores. Las cuentas de administrador no se tocan desde aqui. */
final class AdminController extends Controller
{
    use SendsDocuments;

    private const PER_PAGE = [10, 25, 50];
    private const DUPLICATE_KEY = 1062;

    public function index(Request $request): Response
    {
        return $this->redirect('/admin/users');
    }

    public function users(Request $request): Response
    {
        $search = $this->searchTerm($request);
        $sort = in_array($request->query('sort'), User::SORTABLE, true) ? $request->query('sort') : 'name';
        $direction = $request->query('dir') === 'desc' ? 'desc' : 'asc';
        $perPage = (int) $request->query('per_page');
        if (!in_array($perPage, self::PER_PAGE, true)) {
            $perPage = self::PER_PAGE[0];
        }

        $total = User::countInvestigadores($search);
        [$page, $pages, $offset] = $this->paginate($request, $total, $perPage);

        return $this->view('admin/users/index', [
            'title' => 'Usuarios',
            'active' => 'users',
            'breadcrumb' => ['Inicio' => '/', 'Usuarios' => null],
            'scripts' => ['datatable.js', 'datatable-pagination.js'],
            'users' => User::investigadores($search, $sort, $direction, $perPage, $offset),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'perPageOptions' => self::PER_PAGE,
            'filters' => ['q' => $search, 'sort' => $sort, 'dir' => $direction, 'per_page' => $perPage],
        ]);
    }

    public function newUser(Request $request): Response
    {
        return $this->form(null, ['name' => '', 'email' => '']);
    }

    public function createUser(Request $request): Response
    {
        $data = $this->profileInput($request);
        $password = $request->input('password');
        $errors = $this->profileErrors($data) + $this->passwordErrors($password, $request);
        if ($errors !== []) {
            return $this->form(null, $data, $errors);
        }

        try {
            User::create($data + [
                'role_id' => Role::idByName(Role::INVESTIGADOR),
                'password' => Security::hashPassword($password),
                'is_active' => 1,
            ]);
        } catch (PDOException $e) {
            return $this->form(null, $data, $this->duplicateEmail($e));
        }
        Flash::success('Usuario creado.');

        return $this->redirect('/admin/users');
    }

    public function editUser(Request $request, string $id): Response
    {
        $user = $this->findOrFail($id);

        return $this->form($user, $user);
    }

    public function updateUser(Request $request, string $id): Response
    {
        $user = $this->findOrFail($id);
        $data = $this->profileInput($request);
        $password = $request->input('password');
        $errors = $this->profileErrors($data);
        if ($password !== '' || $request->input('password_confirm') !== '') {
            $errors += $this->passwordErrors($password, $request);
        }
        if ($errors !== []) {
            return $this->form($user, $data, $errors);
        }

        $changes = $data;
        if ($password !== '') {
            $changes['password'] = Security::hashPassword($password);
        }
        try {
            User::update((int) $user['id'], $changes);
        } catch (PDOException $e) {
            return $this->form($user, $data, $this->duplicateEmail($e));
        }
        Flash::success('Cambios guardados.');

        return $this->redirect('/admin/users');
    }

    public function changeStatus(Request $request, string $id): Response
    {
        $user = $this->findOrFail($id);
        $active = $request->input('active');
        if (!in_array($active, ['0', '1'], true)) {
            throw new HttpException(400, 'Estado no valido');
        }
        User::update((int) $user['id'], ['is_active' => (int) $active]);
        Flash::success($active === '1' ? 'Usuario activado.' : 'Usuario desactivado.');

        return $this->redirect('/admin/users');
    }

    public function confirmDelete(Request $request, string $id): Response
    {
        $user = $this->findOrFail($id);

        return $this->view('admin/users/delete', [
            'title' => 'Borrar usuario',
            'active' => 'users',
            'breadcrumb' => ['Inicio' => '/', 'Usuarios' => '/admin/users', 'Borrar' => null],
            'user' => $user,
            'counts' => User::ownedCounts((int) $user['id']),
        ]);
    }

    public function deleteUser(Request $request, string $id): Response
    {
        $user = $this->findOrFail($id);
        $files = Document::filesOf((int) $user['id']);
        User::delete((int) $user['id']);
        array_map(DocumentStorage::delete(...), $files);
        Flash::success('Usuario borrado.');

        return $this->redirect('/admin/users');
    }

    public function userDocuments(Request $request, string $id): Response
    {
        $user = $this->findOrFail($id);

        return $this->view('admin/users/documents', [
            'title' => 'Documentos de ' . $user['name'],
            'active' => 'users',
            'breadcrumb' => ['Inicio' => '/', 'Usuarios' => '/admin/users', 'Documentos' => null],
            'scripts' => ['print.js'],
            'user' => $user,
            'documents' => Document::allOf((int) $user['id']),
            'folders' => Folder::allOf((int) $user['id']),
        ]);
    }

    public function downloadDocument(Request $request, string $id, string $documentId, string $format): Response
    {
        return $this->sendDocument($this->findDocumentOrFail($id, $documentId), $format);
    }

    public function openDocumentOf(Request $request, string $id, string $documentId): Response
    {
        return $this->openDocument($this->findDocumentOrFail($id, $documentId));
    }

    public function downloadAllDocuments(Request $request, string $id): Response
    {
        $user = $this->findOrFail($id);
        $documents = Document::allOf((int) $user['id']);
        if ($documents === []) {
            Flash::error('Este usuario no tiene documentos.');
            return $this->redirect('/admin/users');
        }

        return $this->file(
            DocumentExporter::zip($documents, Folder::allOf((int) $user['id'])),
            'application/zip',
            'documentos-' . DocumentExporter::fileName($user['name']) . '-' . date('Y-m-d') . '.zip'
        );
    }

    /** @return array<string, mixed> */
    private function findDocumentOrFail(string $id, string $documentId): array
    {
        $user = $this->findOrFail($id);
        $document = ctype_digit($documentId) ? Document::findOwned((int) $documentId, (int) $user['id']) : null;

        return $document ?? throw new HttpException(404, 'Documento no encontrado');
    }

    /** @return array<string, mixed> */
    private function findOrFail(string $id): array
    {
        $user = ctype_digit($id) ? User::findInvestigador((int) $id) : null;

        return $user ?? throw new HttpException(404, 'Usuario no encontrado');
    }

    /** @return array{name: string, email: string} */
    private function profileInput(Request $request): array
    {
        return ['name' => trim($request->input('name')), 'email' => trim($request->input('email'))];
    }

    /**
     * @param array{name: string, email: string} $data
     * @return array<string, list<string>>
     */
    private function profileErrors(array $data): array
    {
        $errors = [];
        if ($data['name'] === '' || !mb_check_encoding($data['name'], 'UTF-8') || mb_strlen($data['name'], 'UTF-8') > 100) {
            $errors['name'] = ['Escribe un nombre de hasta 100 caracteres.'];
        }
        if (strlen($data['email']) > 150 || filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = ['Escribe un correo válido de hasta 150 caracteres.'];
        }

        return $errors;
    }

    /** @return array<string, list<string>> */
    private function passwordErrors(#[SensitiveParameter] string $password, Request $request): array
    {
        $errors = Security::passwordErrors($password);
        if ($password !== $request->input('password_confirm')) {
            $errors[] = 'Las contraseñas no coinciden.';
        }

        return $errors === [] ? [] : ['password' => $errors];
    }

    /** @return array<string, list<string>> */
    private function duplicateEmail(PDOException $e): array
    {
        if (($e->errorInfo[1] ?? null) !== self::DUPLICATE_KEY) {
            throw $e;
        }

        return ['email' => ['Ya existe un usuario con ese correo.']];
    }

    /**
     * @param array<string, mixed>|null $user Usuario editado; null al crear.
     * @param array<string, mixed> $values
     * @param array<string, list<string>> $errors
     */
    private function form(?array $user, array $values, array $errors = []): Response
    {
        $title = $user === null ? 'Nuevo usuario' : 'Editar usuario';

        return $this->view('admin/users/form', [
            'title' => $title,
            'active' => 'users',
            'breadcrumb' => ['Inicio' => '/', 'Usuarios' => '/admin/users', $title => null],
            'action' => $user === null ? 'admin/users' : 'admin/users/' . $user['id'],
            'isNew' => $user === null,
            'values' => ['name' => $values['name'], 'email' => $values['email']],
            'errors' => $errors,
        ], $errors === [] ? 200 : 422);
    }
}
