<?php

declare(strict_types=1);

namespace App\Models;

final class Favorite extends OwnedModel
{
    protected const TABLE = 'favorites';
    protected const FILLABLE = ['user_id', 'title', 'url', 'description'];
    protected const DATE_COLUMN = 'created_at';
    protected const SEARCH_COLUMNS = ['title', 'url', 'description'];

    public static function existsUrl(int $userId, string $url): bool
    {
        return self::run('SELECT 1 FROM favorites WHERE user_id = ? AND url = ? LIMIT 1', [$userId, $url])->fetch() !== false;
    }
}
