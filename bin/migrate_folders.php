<?php

declare(strict_types=1);

// Anade las carpetas y la subida de archivos a una base de datos ya creada.
// Uso: /opt/lampp/bin/php bin/migrate_folders.php (se puede repetir sin riesgo).

use App\Core\Config;
use App\Core\Database;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/vendor/autoload.php';
Config::load(dirname(__DIR__));

$db = Database::connection();
$db->exec(
    "CREATE TABLE IF NOT EXISTS `folders` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `user_id` int(11) NOT NULL,
      `parent_id` int(11) DEFAULT NULL,
      `name` varchar(100) NOT NULL,
      `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
      PRIMARY KEY (`id`),
      KEY `idx_folders_user` (`user_id`),
      KEY `idx_folders_parent` (`parent_id`),
      CONSTRAINT `folders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
      CONSTRAINT `folders_ibfk_2` FOREIGN KEY (`parent_id`) REFERENCES `folders` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
);
if ($db->query("SHOW COLUMNS FROM `documents` LIKE 'folder_id'")->fetch() === false) {
    $db->exec(
        "ALTER TABLE `documents`
          MODIFY `file_format` varchar(10) NOT NULL DEFAULT 'html',
          ADD `folder_id` int(11) DEFAULT NULL AFTER `user_id`,
          ADD `file_size` int(11) NOT NULL DEFAULT 0 AFTER `file_path`,
          ADD KEY `idx_documents_folder` (`folder_id`),
          ADD CONSTRAINT `documents_ibfk_2` FOREIGN KEY (`folder_id`) REFERENCES `folders` (`id`) ON DELETE SET NULL"
    );
}
echo "Base de datos lista.\n";
