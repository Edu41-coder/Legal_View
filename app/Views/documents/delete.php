<?php

use App\Core\Security;
use App\Core\View;

?>
<h1 class="h3 mb-3">Borrar documento</h1>
<div class="alert alert-danger">Vas a borrar <strong><?= View::e($document['name']) ?></strong>. Esta acción no se puede deshacer.</div>
<form method="post" action="<?= View::e(View::url('documents/' . $document['id'] . '/delete')) ?>">
    <?= Security::csrfField() ?>
    <button class="btn btn-danger" type="submit">Borrar definitivamente</button>
    <a class="btn btn-link" href="<?= View::e(View::url('documents')) ?>">Cancelar</a>
</form>
