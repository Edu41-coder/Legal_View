<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class ChatMessage extends Model
{
    protected const TABLE = 'chat_messages';
    protected const FILLABLE = ['thread_id', 'role', 'content'];

    /** @return list<array<string, mixed>> */
    public static function forThread(int $threadId): array
    {
        return self::run('SELECT * FROM chat_messages WHERE thread_id = ? ORDER BY id', [$threadId])->fetchAll();
    }

    /** Respuesta de Claude en una conversacion del usuario.
     *
     * @return array<string, mixed>|null
     */
    public static function findOwnedReply(int $id, int $userId): ?array
    {
        return self::run(
            "SELECT m.*, t.title FROM chat_messages m JOIN chat_threads t ON t.id = m.thread_id
             WHERE m.id = ? AND t.user_id = ? AND m.role = 'assistant'",
            [$id, $userId]
        )->fetch() ?: null;
    }

    /** Mensajes que el usuario ha enviado hoy, en todas sus conversaciones. */
    public static function sentToday(int $userId): int
    {
        return (int) self::run(
            "SELECT COUNT(*) FROM chat_messages m JOIN chat_threads t ON t.id = m.thread_id
             WHERE t.user_id = ? AND m.role = 'user' AND m.created_at >= CURDATE()",
            [$userId]
        )->fetchColumn();
    }

    /** Evita que un usuario envie dos mensajes a la vez (y se salte el limite). */
    public static function lockUser(int $userId): bool
    {
        return (int) self::run('SELECT GET_LOCK(?, 0)', ["legal_view_chat_$userId"])->fetchColumn() === 1;
    }

    public static function unlockUser(int $userId): void
    {
        self::run('SELECT RELEASE_LOCK(?)', ["legal_view_chat_$userId"])->fetchColumn();
    }
}
