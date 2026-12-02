<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Markdown;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Services\ChatException;
use App\Services\ClaudeService;
use Throwable;

final class ChatController extends Controller
{
    private const MAX_LENGTH = 4000;
    /** Mensajes anteriores que se envian a Claude; limita el coste. */
    private const HISTORY = 20;
    private const RECENT_THREADS = 30;

    public function index(Request $request): Response
    {
        return $this->page(null);
    }

    public function show(Request $request, string $id): Response
    {
        return $this->page($this->findOrFail($id));
    }

    public function send(Request $request): Response
    {
        $userId = (int) Auth::user()['id'];
        $text = trim($request->input('message'));
        if ($text === '' || !mb_check_encoding($text, 'UTF-8') || mb_strlen($text, 'UTF-8') > self::MAX_LENGTH) {
            return Response::json(['error' => 'Escribe un mensaje de hasta ' . self::MAX_LENGTH . ' caracteres.'], 422);
        }
        $threadId = $request->input('thread_id');
        $thread = $threadId === '' ? null : $this->findOrFail($threadId);

        // La respuesta tarda: se libera la sesion para no bloquear otras paginas
        // y se termina de guardar aunque el usuario cierre la pestana.
        session_write_close();
        ignore_user_abort(true);

        if (!ChatMessage::lockUser($userId)) {
            return Response::json(['error' => 'Espera a que termine la respuesta anterior.'], 409);
        }
        try {
            return $this->answer($userId, $thread, $text);
        } finally {
            ChatMessage::unlockUser($userId);
        }
    }

    /** @param array<string, mixed>|null $thread */
    private function answer(int $userId, ?array $thread, string $text): Response
    {
        $limit = (int) Config::get('app.chat_daily_limit');
        $sent = ChatMessage::sentToday($userId);
        if ($sent >= $limit) {
            return Response::json(['error' => "Has llegado al límite de $limit mensajes de hoy. Vuelve mañana."], 429);
        }

        $isNew = $thread === null;
        $title = $isNew ? mb_strimwidth(preg_replace('/\s+/', ' ', $text), 0, 60, '…', 'UTF-8') : $thread['title'];
        $threadId = $isNew ? ChatThread::create(['user_id' => $userId, 'title' => $title]) : (int) $thread['id'];
        $messageId = null;
        try {
            $messageId = ChatMessage::create(['thread_id' => $threadId, 'role' => 'user', 'content' => $text]);
            $reply = (new ClaudeService())->reply($this->history($threadId));
            $replyId = ChatMessage::create(['thread_id' => $threadId, 'role' => 'assistant', 'content' => $reply]);
            ChatThread::touch($threadId);
        } catch (Throwable $e) {
            // Un mensaje sin respuesta no se guarda ni cuenta para el limite.
            if ($isNew) {
                ChatThread::delete($threadId);
            } elseif ($messageId !== null) {
                ChatMessage::delete($messageId);
            }
            if (!$e instanceof ChatException) {
                error_log((string) $e);
            }
            return Response::json([
                'error' => $e instanceof ChatException ? $e->getMessage() : 'Se produjo un error interno.',
            ], 502);
        }

        return Response::json([
            'thread_id' => $threadId,
            'title' => $title,
            'url' => View::url("chat/$threadId"),
            'message_id' => $replyId,
            'html' => Markdown::toHtml($reply),
            'remaining' => max(0, $limit - $sent - 1),
        ]);
    }

    /** @return list<array{role: string, content: string}> */
    private function history(int $threadId): array
    {
        $messages = array_slice(ChatMessage::forThread($threadId), -self::HISTORY);
        while ($messages !== [] && $messages[0]['role'] !== 'user') {
            array_shift($messages);
        }

        return array_map(
            static fn (array $m): array => ['role' => $m['role'], 'content' => $m['content']],
            $messages
        );
    }

    /** @return array<string, mixed> */
    private function findOrFail(string $id): array
    {
        $thread = ctype_digit($id) ? ChatThread::findOwned((int) $id, (int) Auth::user()['id']) : null;

        return $thread ?? throw new HttpException(404, 'Conversacion no encontrada');
    }

    /** @param array<string, mixed>|null $thread */
    private function page(?array $thread): Response
    {
        $userId = (int) Auth::user()['id'];

        return $this->view('chat/index', [
            'title' => $thread['title'] ?? 'Chat',
            'active' => 'chat',
            'scripts' => ['chat.js'],
            'thread' => $thread,
            'messages' => $thread === null ? [] : ChatMessage::forThread((int) $thread['id']),
            'threads' => ChatThread::recentByUser($userId, self::RECENT_THREADS),
            'remaining' => max(0, (int) Config::get('app.chat_daily_limit') - ChatMessage::sentToday($userId)),
            'maxLength' => self::MAX_LENGTH,
        ]);
    }
}
