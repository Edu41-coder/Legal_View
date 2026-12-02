<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;
use App\Core\View;

define('ROOT_PATH', dirname(__DIR__));
require ROOT_PATH . '/vendor/autoload.php';

// Hasta conocer la configuracion no se muestra ningun detalle de error.
ini_set('display_errors', '0');
// Evita que los argumentos (p. ej. contrasenas) salgan en las trazas.
ini_set('zend.exception_ignore_args', '1');
error_reporting(E_ALL);
set_error_handler(static function (int $level, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $level)) {
        return false;
    }
    // Los avisos de funciones antiguas (propios o de paquetes) no detienen la peticion.
    if ($level === E_DEPRECATED || $level === E_USER_DEPRECATED) {
        error_log("$message en $file:$line");
        return true;
    }
    throw new ErrorException($message, 0, $level, $file, $line);
});

try {
    Config::load(ROOT_PATH);
    Session::start();
    $router = new Router();
    (require ROOT_PATH . '/config/routes.php')($router);
    $response = $router->dispatch(Request::capture());
} catch (Throwable $e) {
    $status = $e instanceof HttpException ? $e->status : 500;
    $headers = $e instanceof HttpException ? $e->headers : [];
    if ($status >= 500) {
        error_log((string) $e);
    }
    $detail = $status >= 500 && Config::get('app.debug') === true ? (string) $e : null;
    try {
        $response = new Response(
            View::render('errors/error', ['status' => $status, 'detail' => $detail, 'showNav' => $status < 500]),
            $status,
            $headers
        );
    } catch (Throwable $viewError) {
        error_log((string) $viewError);
        $response = new Response('Error interno.', 500);
    }
}

$response->send();
