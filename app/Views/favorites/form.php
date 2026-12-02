<?php

use App\Core\Security;
use App\Core\View;

$class = static fn (string $f): string => 'form-control' . (isset($errors[$f]) ? ' is-invalid' : '');
$feedback = static fn (string $f): string => isset($errors[$f])
    ? '<div class="invalid-feedback">' . View::e($errors[$f]) . '</div>' : '';
?>
<h1 class="h3 mb-3"><?= View::e($title) ?></h1>
<form class="col-12 col-lg-7" method="post" action="<?= View::e(View::url($action)) ?>">
    <?= Security::csrfField() ?>
    <div class="mb-3">
        <label class="form-label" for="title">Título</label>
        <input class="<?= $class('title') ?>" id="title" name="title" maxlength="255" value="<?= View::e($values['title']) ?>" required>
        <?= $feedback('title') ?>
    </div>
    <div class="mb-3">
        <label class="form-label" for="url">Dirección web</label>
        <input class="<?= $class('url') ?>" type="url" id="url" name="url" maxlength="2048" value="<?= View::e($values['url']) ?>" required>
        <?= $feedback('url') ?>
    </div>
    <div class="mb-3">
        <label class="form-label" for="description">Descripción (opcional)</label>
        <textarea class="<?= $class('description') ?>" id="description" name="description" rows="3" maxlength="2000"><?= View::e($values['description']) ?></textarea>
        <?= $feedback('description') ?>
    </div>
    <button class="btn btn-primary" type="submit">Guardar</button>
    <a class="btn btn-link" href="<?= View::e(View::url('favorites')) ?>">Cancelar</a>
</form>
