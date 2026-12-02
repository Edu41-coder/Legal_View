<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Rutas con parametros: '/admin/users/{id}'. Los parametros se pasan al metodo
 * del controlador como texto, despues de Request.
 */
final class Router
{
    /** Cualquier usuario con sesion iniciada. */
    public const AUTH = 'auth';
    /** Solo administradores. */
    public const ADMIN = 'admin';
    /** Solo visitantes sin sesion. */
    public const GUEST = 'guest';

    /** @var list<array{method: string, regex: string, handler: array{class-string<Controller>, string}, access: string}> */
    private array $routes = [];

    /** @param array{class-string<Controller>, string} $handler */
    public function get(string $path, array $handler, string $access = self::AUTH): void
    {
        $this->add('GET', $path, $handler, $access);
    }

    /** @param array{class-string<Controller>, string} $handler */
    public function post(string $path, array $handler, string $access = self::AUTH): void
    {
        $this->add('POST', $path, $handler, $access);
    }

    /** @param array{class-string<Controller>, string} $handler */
    private function add(string $method, string $path, array $handler, string $access): void
    {
        $parts = preg_split('/\{\w+\}/', $path);
        $regex = '#\A' . implode('([^/]+)', array_map(fn (string $p) => preg_quote($p, '#'), $parts)) . '\z#';
        $this->routes[] = ['method' => $method, 'regex' => $regex, 'handler' => $handler, 'access' => $access];
    }

    public function dispatch(Request $request): Response
    {
        $method = $request->method === 'HEAD' ? 'GET' : $request->method;
        $allowed = [];

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $request->path, $matches)) {
                continue;
            }
            if ($route['method'] !== $method) {
                $allowed[] = $route['method'];
                continue;
            }
            $redirect = $this->authorize($route['access']);
            if ($redirect !== null) {
                return $redirect;
            }
            if ($method !== 'GET' && !Security::validCsrf($request->input('_csrf'))) {
                throw new HttpException(400, 'Token CSRF no valido');
            }
            [$class, $action] = $route['handler'];

            return (new $class())->$action($request, ...array_slice($matches, 1));
        }

        if ($allowed !== []) {
            throw new HttpException(405, 'Metodo no permitido', ['Allow' => implode(', ', array_unique($allowed))]);
        }
        throw new HttpException(404, 'Pagina no encontrada');
    }

    private function authorize(string $access): ?Response
    {
        if ($access === self::GUEST) {
            return Auth::check() ? Response::redirect('/') : null;
        }
        if (!Auth::check()) {
            return Response::redirect('/login');
        }
        if ($access === self::ADMIN && !Auth::isAdmin()) {
            throw new HttpException(403, 'Acceso denegado');
        }

        return null;
    }
}
