<?php

use App\Core\Security;
use App\Core\View;

$columns = [
    'name' => 'Nombre',
    'email' => 'Correo',
    'is_active' => 'Estado',
    'last_login_at' => 'Último acceso',
    'created_at' => 'Creado',
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Usuarios</h1>
    <a class="btn btn-primary" href="<?= View::e(View::url('admin/users/new')) ?>">Nuevo usuario</a>
</div>

<div data-datatable>
    <form class="row g-2 mb-3" method="get" action="<?= View::e(View::url('admin/users')) ?>" data-datatable-form>
        <input type="hidden" name="sort" value="<?= View::e($filters['sort']) ?>">
        <input type="hidden" name="dir" value="<?= View::e($filters['dir']) ?>">
        <div class="col">
            <input class="form-control" type="search" name="q" value="<?= View::e($filters['q']) ?>" maxlength="100"
                   placeholder="Buscar por nombre o correo" aria-label="Buscar por nombre o correo">
        </div>
        <div class="col-auto">
            <select class="form-select" name="per_page" aria-label="Usuarios por página">
                <?php foreach ($perPageOptions as $option): ?>
                    <option value="<?= $option ?>" <?= $option === $filters['per_page'] ? 'selected' : '' ?>><?= $option ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto">
            <button class="btn btn-outline-secondary" type="submit">Buscar</button>
        </div>
    </form>

    <div data-datatable-results aria-live="polite">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <?php foreach ($columns as $key => $label):
                            $current = $filters['sort'] === $key;
                            $next = $current && $filters['dir'] === 'asc' ? 'desc' : 'asc';
                            $query = http_build_query(['sort' => $key, 'dir' => $next] + $filters);
                            ?>
                            <th scope="col" <?= $current ? 'aria-sort="' . ($filters['dir'] === 'asc' ? 'ascending' : 'descending') . '"' : '' ?>>
                                <a class="link-body-emphasis text-decoration-none text-nowrap" data-sort="<?= $key ?>" data-dir="<?= $next ?>"
                                   href="<?= View::e(View::url('admin/users') . '?' . $query) ?>"><?= View::e($label) ?><?= $current ? ($filters['dir'] === 'asc' ? ' ▲' : ' ▼') : '' ?></a>
                            </th>
                        <?php endforeach; ?>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($users === []): ?>
                        <tr><td colspan="6" class="text-center text-body-secondary py-4">No hay usuarios que mostrar.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($users as $user):
                        $active = (int) $user['is_active'] === 1;
                        $base = 'admin/users/' . $user['id'];
                        ?>
                        <tr>
                            <td><?= View::e($user['name']) ?></td>
                            <td><?= View::e($user['email']) ?></td>
                            <td><span class="badge text-bg-<?= $active ? 'success' : 'secondary' ?>"><?= $active ? 'Activo' : 'Inactivo' ?></span></td>
                            <td class="text-nowrap"><?= View::e(View::date($user['last_login_at'])) ?></td>
                            <td class="text-nowrap"><?= View::e(View::date($user['created_at'])) ?></td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a class="btn btn-sm btn-outline-primary" href="<?= View::e(View::url("$base/edit")) ?>">Editar</a>
                                    <a class="btn btn-sm btn-outline-secondary" href="<?= View::e(View::url("$base/documents")) ?>">Documentos</a>
                                    <form method="post" action="<?= View::e(View::url("$base/status")) ?>">
                                        <?= Security::csrfField() ?>
                                        <input type="hidden" name="active" value="<?= $active ? '0' : '1' ?>">
                                        <button class="btn btn-sm btn-outline-secondary" type="submit"><?= $active ? 'Desactivar' : 'Activar' ?></button>
                                    </form>
                                    <a class="btn btn-sm btn-outline-danger" href="<?= View::e(View::url("$base/delete")) ?>">Borrar</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="text-body-secondary small">Total: <?= $total ?></span>
            <?= View::partial('partials/pagination', [
                'path' => 'admin/users', 'filters' => $filters, 'page' => $page, 'pages' => $pages,
            ]) ?>
        </div>
    </div>
</div>
