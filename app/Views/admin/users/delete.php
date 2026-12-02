<?php

use App\Core\Security;
use App\Core\View;

?>
<h1 class="h3 mb-3">Borrar usuario</h1>
<div class="alert alert-danger">
    <p>Vas a borrar a <strong><?= View::e($user['name']) ?></strong> (<?= View::e($user['email']) ?>) y todos sus datos:</p>
    <ul>
        <li>Documentos: <?= $counts['documents'] ?></li>
        <li>Favoritos: <?= $counts['favorites'] ?></li>
        <li>Conversaciones: <?= $counts['chats'] ?></li>
    </ul>
    <p class="mb-0">Esta acción no se puede deshacer. Si solo quieres impedir que entre, desactívalo.</p>
</div>
<form method="post" action="<?= View::e(View::url('admin/users/' . $user['id'] . '/delete')) ?>">
    <?= Security::csrfField() ?>
    <button class="btn btn-danger" type="submit">Borrar definitivamente</button>
    <a class="btn btn-link" href="<?= View::e(View::url('admin/users')) ?>">Cancelar</a>
</form>
