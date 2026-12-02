<?php

declare(strict_types=1);

return [
    'env' => $_ENV['APP_ENV'],
    'debug' => filter_var($_ENV['APP_DEBUG'], FILTER_VALIDATE_BOOLEAN),
    'url' => rtrim($_ENV['APP_URL'], '/'),
    'anthropic_api_key' => $_ENV['ANTHROPIC_API_KEY'] ?? '',
    'anthropic_model' => $_ENV['ANTHROPIC_MODEL'] ?? '',
    'chat_daily_limit' => (int) ($_ENV['CHAT_DAILY_LIMIT'] ?? 100),
];
