<?php

use App\Core\Auth;
use App\Core\Security;
use App\Core\View;

$user = Auth::user();
?>
<nav class="navbar navbar-expand-md bg-body-tertiary border-bottom">
    <div class="container">
        <a class="navbar-brand" href="<?= View::e(View::url()) ?>">
            <img class="navbar-logo" src="<?= View::e(View::asset('img/logo.png')) ?>" alt="Legal View" width="222" height="192">
        </a>
        <?php if ($user !== null): ?>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu"
                    aria-controls="menu" aria-expanded="false" aria-label="Mostrar menú">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="menu">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link <?= $active === 'home' ? 'active' : '' ?>" href="<?= View::e(View::url()) ?>">Inicio</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $active === 'chat' ? 'active' : '' ?>" href="<?= View::e(View::url('chat')) ?>">Chat</a>
                    </li>
                    <?php foreach (['favorites' => 'Favoritos', 'documents' => 'Documentos'] as $key => $label): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $active === $key ? 'active' : '' ?>" href="<?= View::e(View::url($key)) ?>"><?= $label ?></a>
                        </li>
                    <?php endforeach; ?>
                    <?php if (Auth::isAdmin()): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $active === 'users' ? 'active' : '' ?>" href="<?= View::e(View::url('admin/users')) ?>">Usuarios</a>
                        </li>
                    <?php endif; ?>
                </ul>
                <span class="navbar-text me-3"><?= View::e($user['name']) ?></span>
                <form id="logout-form" method="post" action="<?= View::e(View::url('logout')) ?>">
                    <?= Security::csrfField() ?>
                    <button class="btn btn-outline-secondary btn-sm" type="submit">Salir</button>
                </form>
            </div>
        <?php else: ?>
            <span class="navbar-title" aria-hidden="true"><?= View::partial('partials/scales-icon') ?>Legal View<?= View::partial('partials/scales-icon') ?></span>
        <?php endif; ?>
    </div>
</nav>
<?php if ($user !== null): ?>
    <div class="modal fade" id="logout-modal" tabindex="-1" aria-labelledby="logout-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="logout-modal-title">Cerrar sesión</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">¿Seguro que quieres salir de Legal View?</div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" form="logout-form" data-logout-confirm>Salir</button>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
