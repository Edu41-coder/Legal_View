<?php

declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\ChatController;
use App\Controllers\DocumentController;
use App\Controllers\FavoriteController;
use App\Controllers\FolderController;
use App\Controllers\HomeController;
use App\Core\Router;

// Sin indicar acceso, una ruta exige haber iniciado sesion.
return static function (Router $router): void {
    $router->get('/login', [AuthController::class, 'showLogin'], Router::GUEST);
    $router->post('/login', [AuthController::class, 'login'], Router::GUEST);
    $router->post('/logout', [AuthController::class, 'logout']);

    $router->get('/', [HomeController::class, 'index']);

    $router->get('/chat', [ChatController::class, 'index']);
    $router->post('/chat/messages', [ChatController::class, 'send']);
    $router->get('/chat/{id}', [ChatController::class, 'show']);

    $router->get('/favorites', [FavoriteController::class, 'index']);
    $router->get('/favorites/new', [FavoriteController::class, 'new']);
    $router->post('/favorites', [FavoriteController::class, 'create']);
    $router->post('/favorites/quick', [FavoriteController::class, 'quick']);
    $router->get('/favorites/{id}/edit', [FavoriteController::class, 'edit']);
    $router->post('/favorites/{id}', [FavoriteController::class, 'update']);
    $router->post('/favorites/{id}/delete', [FavoriteController::class, 'delete']);

    $router->get('/documents', [DocumentController::class, 'index']);
    $router->get('/documents/public', [DocumentController::class, 'publicIndex']);
    $router->get('/documents/download-all', [DocumentController::class, 'downloadAll']);
    $router->get('/documents/new', [DocumentController::class, 'new']);
    $router->post('/documents', [DocumentController::class, 'create']);
    $router->post('/documents/upload', [DocumentController::class, 'upload']);
    $router->post('/documents/move', [FolderController::class, 'move']);
    $router->post('/documents/delete', [FolderController::class, 'delete']);
    $router->post('/documents/import', [DocumentController::class, 'import']);
    $router->post('/documents/from-message', [DocumentController::class, 'fromMessage']);
    $router->get('/documents/{id}', [DocumentController::class, 'show']);
    $router->get('/documents/{id}/download/{format}', [DocumentController::class, 'download']);
    $router->get('/documents/{id}/open', [DocumentController::class, 'open']);
    $router->get('/documents/{id}/edit', [DocumentController::class, 'edit']);
    $router->post('/documents/{id}', [DocumentController::class, 'update']);
    $router->get('/documents/{id}/delete', [DocumentController::class, 'confirmDelete']);
    $router->post('/documents/{id}/delete', [DocumentController::class, 'delete']);

    $router->post('/folders', [FolderController::class, 'create']);
    $router->post('/folders/{id}/rename', [FolderController::class, 'rename']);
    $router->get('/folders/{id}/download', [FolderController::class, 'download']);

    $router->get('/admin', [AdminController::class, 'index'], Router::ADMIN);
    $router->get('/admin/users', [AdminController::class, 'users'], Router::ADMIN);
    $router->get('/admin/users/new', [AdminController::class, 'newUser'], Router::ADMIN);
    $router->post('/admin/users', [AdminController::class, 'createUser'], Router::ADMIN);
    $router->get('/admin/users/{id}/documents', [AdminController::class, 'userDocuments'], Router::ADMIN);
    $router->get('/admin/users/{id}/documents/download-all', [AdminController::class, 'downloadAllDocuments'], Router::ADMIN);
    $router->get('/admin/users/{id}/documents/{document}/download/{format}', [AdminController::class, 'downloadDocument'], Router::ADMIN);
    $router->get('/admin/users/{id}/documents/{document}/open', [AdminController::class, 'openDocumentOf'], Router::ADMIN);
    $router->get('/admin/users/{id}/edit', [AdminController::class, 'editUser'], Router::ADMIN);
    $router->post('/admin/users/{id}', [AdminController::class, 'updateUser'], Router::ADMIN);
    $router->post('/admin/users/{id}/status', [AdminController::class, 'changeStatus'], Router::ADMIN);
    $router->get('/admin/users/{id}/delete', [AdminController::class, 'confirmDelete'], Router::ADMIN);
    $router->post('/admin/users/{id}/delete', [AdminController::class, 'deleteUser'], Router::ADMIN);
};
