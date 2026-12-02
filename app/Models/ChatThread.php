<?php

declare(strict_types=1);

namespace App\Models;

final class ChatThread extends OwnedModel
{
    protected const TABLE = 'chat_threads';
    protected const FILLABLE = ['user_id', 'title'];

    public static function touch(int $id): void
    {
        self::run('UPDATE chat_threads SET updated_at = NOW() WHERE id = ?', [$id]);
    }
}
