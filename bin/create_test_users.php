<?php

declare(strict_types=1);

/**
 * Crea los usuarios de prueba (solo entorno local). No modifica los existentes.
 * Uso: /opt/lampp/bin/php bin/create_test_users.php
 */

use App\Core\Config;
use App\Core\Database;
use App\Core\Security;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

const TEST_PASSWORD = 'User-1234';

try {
    Config::load($root);

    if (Config::get('app.env') !== 'local') {
        throw new RuntimeException('Este script solo se ejecuta con APP_ENV=local.');
    }
    if ($errors = Security::passwordErrors(TEST_PASSWORD)) {
        throw new RuntimeException(implode(' ', $errors));
    }

    $pdo = Database::connection();

    $users = [
        ['admin', 'Admin de prueba', 'admin@legalview.test'],
        ['investigador', 'Usuario de prueba', 'user@legalview.test'],
    ];

    $findRole = $pdo->prepare('SELECT id FROM roles WHERE name = ?');
    $findUser = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $insert = $pdo->prepare('INSERT INTO users (role_id, name, email, password) VALUES (?, ?, ?, ?)');

    $pdo->beginTransaction();
    $messages = [];
    foreach ($users as [$role, $name, $email]) {
        $findUser->execute([$email]);
        if ($findUser->fetchColumn() !== false) {
            $messages[] = "Ya existe: $email";
            continue;
        }
        $findRole->execute([$role]);
        $roleId = $findRole->fetchColumn();
        if ($roleId === false) {
            throw new RuntimeException("No existe el rol '$role'.");
        }
        $insert->execute([$roleId, $name, $email, Security::hashPassword(TEST_PASSWORD)]);
        $messages[] = "Creado: $email ($role)";
    }
    $pdo->commit();
    echo implode(PHP_EOL, $messages), PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
