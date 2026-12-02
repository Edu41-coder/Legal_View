<?php

use App\Core\Markdown;
use App\Core\Security;
use App\Core\View;

?>
<div class="row g-3">
    <aside class="col-12 col-lg-3">
        <a class="btn btn-outline-primary w-100 mb-2" href="<?= View::e(View::url('chat')) ?>">Nueva conversación</a>
        <div class="list-group chat-threads" data-chat-threads>
            <?php foreach ($threads as $item): ?>
                <a class="list-group-item list-group-item-action text-truncate <?= $thread !== null && $item['id'] === $thread['id'] ? 'active' : '' ?>"
                   href="<?= View::e(View::url('chat/' . $item['id'])) ?>"><?= View::e($item['title']) ?></a>
            <?php endforeach; ?>
        </div>
    </aside>
    <section class="col-12 col-lg-9">
        <div class="chat-messages border rounded p-3 mb-2" data-chat-messages aria-live="polite">
            <?php if ($messages === []): ?>
                <p class="text-body-secondary mb-0" data-chat-empty>Escribe tu pregunta sobre derecho boliviano. Claude puede buscar en la web.</p>
            <?php endif; ?>
            <?php foreach ($messages as $message): ?>
                <div class="chat-message chat-<?= View::e($message['role']) ?>" data-message-id="<?= (int) $message['id'] ?>"><?= $message['role'] === 'assistant'
                    ? Markdown::toHtml($message['content'])
                    : View::e($message['content']) ?></div>
            <?php endforeach; ?>
        </div>
        <div class="alert alert-danger py-2 d-none" role="alert" data-chat-error></div>
        <form method="post" action="<?= View::e(View::url('chat/messages')) ?>" data-chat-form
              data-favorite-url="<?= View::e(View::url('favorites/quick')) ?>"
              data-import-url="<?= View::e(View::url('documents/import')) ?>"
              data-save-url="<?= View::e(View::url('documents/from-message')) ?>">
            <?= Security::csrfField() ?>
            <input type="hidden" name="thread_id" value="<?= View::e($thread['id'] ?? '') ?>">
            <div class="input-group">
                <textarea class="form-control" name="message" rows="2" maxlength="<?= $maxLength ?>" required
                          placeholder="Tu pregunta" aria-label="Tu pregunta"></textarea>
                <button class="btn btn-primary" type="submit">Enviar</button>
            </div>
            <div class="form-text">Te quedan <span data-chat-remaining><?= $remaining ?></span> mensajes hoy. Intro envía; Mayús+Intro cambia de línea.</div>
        </form>
    </section>
</div>
