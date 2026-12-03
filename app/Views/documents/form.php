<?php

use App\Core\Security;
use App\Core\View;
use App\Models\Document;

$invalid = static fn (string $f): string => isset($errors[$f]) ? ' is-invalid' : '';
$feedback = static fn (string $f): string => isset($errors[$f])
    ? '<div class="invalid-feedback d-block">' . View::e($errors[$f]) . '</div>' : '';
?>
<h1 class="h3 mb-3"><?= View::e($title) ?></h1>
<form method="post" action="<?= View::e(View::url($action)) ?>">
    <?= Security::csrfField() ?>
    <input type="hidden" name="folder" value="<?= View::e($values['folder_id']) ?>">
    <div class="row">
        <div class="col-12 col-md-8 mb-3">
            <label class="form-label" for="name">Nombre</label>
            <input class="form-control<?= $invalid('name') ?>" id="name" name="name" maxlength="255" value="<?= View::e($values['name']) ?>" required>
            <?= $feedback('name') ?>
        </div>
        <div class="col-12 col-md-4 mb-3">
            <label class="form-label" for="visibility">Quién puede verlo</label>
            <select class="form-select<?= $invalid('visibility') ?>" id="visibility" name="visibility">
                <?php foreach (Document::VISIBILITIES as $key => $label): ?>
                    <option value="<?= $key ?>" <?= $values['visibility'] === $key ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
            <?= $feedback('visibility') ?>
            <div class="form-text">El administrador puede descargar también los documentos privados.</div>
        </div>
    </div>
    <div class="mb-3">
        <label class="form-label" for="description">Descripción (opcional)</label>
        <input class="form-control<?= $invalid('description') ?>" id="description" name="description" maxlength="2000" value="<?= View::e($values['description']) ?>">
        <?= $feedback('description') ?>
    </div>
    <?php if ($hasText): ?>
        <div class="mb-3">
            <label class="form-label" for="content">Contenido</label>
            <textarea class="form-control" id="content" name="content" rows="18" data-document-editor><?= View::e($html) ?></textarea>
            <?= $feedback('content') ?>
        </div>
    <?php endif; ?>
    <button class="btn btn-primary" type="submit">Guardar</button>
    <a class="btn btn-link" href="<?= View::e(View::url('documents') . ($values['folder_id'] === null ? '' : '?folder=' . $values['folder_id'])) ?>">Cancelar</a>
</form>
