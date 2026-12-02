<?php

use App\Core\Security;
use App\Core\View;

$invalid = static fn (string $field): string => isset($errors[$field]) ? 'is-invalid' : '';
$feedback = static function (string $field) use ($errors): void {
    foreach ($errors[$field] ?? [] as $message) {
        echo '<div class="invalid-feedback">' . View::e($message) . '</div>';
    }
};
?>
<h1 class="h3 mb-3"><?= View::e($title) ?></h1>
<div class="row">
    <div class="col-12 col-lg-7">
        <form method="post" action="<?= View::e(View::url($action)) ?>">
            <?= Security::csrfField() ?>
            <div class="mb-3">
                <label class="form-label" for="name">Nombre</label>
                <input class="form-control <?= $invalid('name') ?>" id="name" name="name" maxlength="100"
                       value="<?= View::e($values['name']) ?>" required>
                <?php $feedback('name'); ?>
            </div>
            <div class="mb-3">
                <label class="form-label" for="email">Correo</label>
                <input class="form-control <?= $invalid('email') ?>" type="email" id="email" name="email" maxlength="150"
                       value="<?= View::e($values['email']) ?>" autocomplete="off" required>
                <?php $feedback('email'); ?>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password"><?= $isNew ? 'Contraseña' : 'Nueva contraseña (vacía para no cambiarla)' ?></label>
                <input class="form-control <?= $invalid('password') ?>" type="password" id="password" name="password"
                       autocomplete="new-password" aria-describedby="password-help" <?= $isNew ? 'required' : '' ?>>
                <?php $feedback('password'); ?>
                <div class="form-text" id="password-help">Mínimo <?= Security::PASSWORD_MIN_LENGTH ?> caracteres, con letra, número y carácter especial.</div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password_confirm">Repetir contraseña</label>
                <input class="form-control" type="password" id="password_confirm" name="password_confirm"
                       autocomplete="new-password" <?= $isNew ? 'required' : '' ?>>
            </div>
            <button class="btn btn-primary" type="submit">Guardar</button>
            <a class="btn btn-link" href="<?= View::e(View::url('admin/users')) ?>">Cancelar</a>
        </form>
    </div>
</div>
