<?php

use App\Core\Security;
use App\Core\View;

?>
<div class="row justify-content-center">
    <div class="col-12 col-sm-10 col-md-7 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Iniciar sesión</h1>
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger" role="alert"><?= View::e($error) ?></div>
                <?php endif; ?>
                <form method="post" action="<?= View::e(View::url('login')) ?>">
                    <?= Security::csrfField() ?>
                    <div class="mb-3">
                        <label class="form-label" for="email">Correo</label>
                        <input class="form-control" type="email" id="email" name="email" maxlength="150"
                               value="<?= View::e($email ?? '') ?>" autocomplete="username" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Contraseña</label>
                        <input class="form-control" type="password" id="password" name="password"
                               autocomplete="current-password" required>
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Entrar</button>
                </form>
            </div>
        </div>
    </div>
</div>
