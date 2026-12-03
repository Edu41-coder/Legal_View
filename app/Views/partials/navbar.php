<?php

use App\Core\Auth;
use App\Core\Security;
use App\Core\View;

$user = Auth::user();
?>
<nav class="navbar navbar-expand-lg bg-body-tertiary border-bottom">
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
                        <a class="nav-link <?= $active === 'home' ? 'active' : '' ?>" href="<?= View::e(View::url()) ?>"><i class="bi bi-house-door" aria-hidden="true"></i> Inicio</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $active === 'chat' ? 'active' : '' ?>" href="<?= View::e(View::url('chat')) ?>"><i class="bi bi-chat-dots" aria-hidden="true"></i> Chat</a>
                    </li>
                    <?php foreach (['favorites' => ['star', 'Favoritos'], 'documents' => ['file-earmark-text', 'Documentos']] as $key => [$icon, $label]): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $active === $key ? 'active' : '' ?>" href="<?= View::e(View::url($key)) ?>"><i class="bi bi-<?= $icon ?>" aria-hidden="true"></i> <?= $label ?></a>
                        </li>
                    <?php endforeach; ?>
                    <?php if (Auth::isAdmin()): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $active === 'users' ? 'active' : '' ?>" href="<?= View::e(View::url('admin/users')) ?>"><i class="bi bi-people" aria-hidden="true"></i> Usuarios</a>
                        </li>
                    <?php endif; ?>
                </ul>
                <span class="navbar-text me-3"><i class="bi bi-person-circle" aria-hidden="true"></i> <?= View::e($user['name']) ?></span>
                <form id="logout-form" method="post" action="<?= View::e(View::url('logout')) ?>">
                    <?= Security::csrfField() ?>
                    <button class="btn btn-outline-secondary btn-sm" type="submit"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Salir</button>
                </form>
            </div>
        <?php else: ?>
            <div class="navbar-title">
                <img src="<?= View::e(View::asset('img/titulo.png')) ?>" alt="" width="1000" height="153">
            </div>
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
