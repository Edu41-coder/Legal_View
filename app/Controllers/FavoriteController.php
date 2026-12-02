<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Models\Favorite;

final class FavoriteController extends Controller
{
    private const PER_PAGE = 10;
    private const EMPTY = ['title' => '', 'url' => '', 'description' => ''];

    public function index(Request $request): Response
    {
        $userId = (int) Auth::user()['id'];
        $search = $this->searchTerm($request);
        $total = Favorite::countOwned($userId, $search);
        [$page, $pages, $offset] = $this->paginate($request, $total, self::PER_PAGE);

        return $this->view('favorites/index', [
            'title' => 'Favoritos',
            'active' => 'favorites',
            'breadcrumb' => ['Inicio' => '/', 'Favoritos' => null],
            'favorites' => Favorite::searchOwned($userId, $search, self::PER_PAGE, $offset),
            'search' => $search, 'total' => $total, 'page' => $page, 'pages' => $pages,
        ]);
    }

    public function new(Request $request): Response
    {
        return $this->form(null, self::EMPTY);
    }

    public function create(Request $request): Response
    {
        $data = $this->input($request);
        $errors = $this->errors($data);
        if ($errors !== []) {
            return $this->form(null, $data, $errors);
        }
        Favorite::create($data + ['user_id' => (int) Auth::user()['id']]);
        Flash::success('Favorito guardado.');

        return $this->redirect('/favorites');
    }

    /** Guarda un enlace desde el chat. */
    public function quick(Request $request): Response
    {
        $userId = (int) Auth::user()['id'];
        $data = $this->input($request);
        $data['title'] = mb_substr(mb_scrub($data['title'] !== '' ? $data['title'] : $data['url'], 'UTF-8'), 0, 255);
        $errors = $this->errors($data);
        if ($errors !== []) {
            return Response::json(['error' => reset($errors)], 422);
        }
        if (!Favorite::existsUrl($userId, $data['url'])) {
            Favorite::create($data + ['user_id' => $userId]);
        }

        return Response::json(['ok' => true]);
    }

    public function edit(Request $request, string $id): Response
    {
        $favorite = $this->findOrFail($id);

        return $this->form($favorite, $favorite);
    }

    public function update(Request $request, string $id): Response
    {
        $favorite = $this->findOrFail($id);
        $data = $this->input($request);
        $errors = $this->errors($data);
        if ($errors !== []) {
            return $this->form($favorite, $data, $errors);
        }
        Favorite::update((int) $favorite['id'], $data);
        Flash::success('Cambios guardados.');

        return $this->redirect('/favorites');
    }

    public function delete(Request $request, string $id): Response
    {
        Favorite::delete((int) $this->findOrFail($id)['id']);
        Flash::success('Favorito borrado.');

        return $this->redirect('/favorites');
    }

    /** @return array<string, mixed> */
    private function findOrFail(string $id): array
    {
        $favorite = ctype_digit($id) ? Favorite::findOwned((int) $id, (int) Auth::user()['id']) : null;

        return $favorite ?? throw new HttpException(404, 'Favorito no encontrado');
    }

    /** @return array{title: string, url: string, description: string} */
    private function input(Request $request): array
    {
        return [
            'title' => trim($request->input('title')),
            'url' => trim($request->input('url')),
            'description' => trim($request->input('description')),
        ];
    }

    /**
     * @param array{title: string, url: string, description: string} $data
     * @return array<string, string>
     */
    private function errors(array $data): array
    {
        $errors = [];
        if ($data['title'] === '' || !mb_check_encoding($data['title'], 'UTF-8') || mb_strlen($data['title'], 'UTF-8') > 255) {
            $errors['title'] = 'Escribe un título de hasta 255 caracteres.';
        }
        if (
            !preg_match('#\Ahttps?://[^\s/]+#i', $data['url'])
            || !mb_check_encoding($data['url'], 'UTF-8')
            || preg_match('/[\s\x00-\x1F]/', $data['url'])
            || strlen($data['url']) > 2048
        ) {
            $errors['url'] = 'Escribe una dirección que empiece por http:// o https://.';
        }
        if (!mb_check_encoding($data['description'], 'UTF-8') || mb_strlen($data['description'], 'UTF-8') > 2000) {
            $errors['description'] = 'La descripción puede tener hasta 2000 caracteres.';
        }

        return $errors;
    }

    /**
     * @param array<string, mixed>|null $favorite
     * @param array<string, mixed> $values
     * @param array<string, string> $errors
     */
    private function form(?array $favorite, array $values, array $errors = []): Response
    {
        $title = $favorite === null ? 'Nuevo favorito' : 'Editar favorito';

        return $this->view('favorites/form', [
            'title' => $title,
            'active' => 'favorites',
            'breadcrumb' => ['Inicio' => '/', 'Favoritos' => '/favorites', $title => null],
            'action' => 'favorites' . ($favorite === null ? '' : '/' . $favorite['id']),
            'values' => $values,
            'errors' => $errors,
        ], $errors === [] ? 200 : 422);
    }
}
