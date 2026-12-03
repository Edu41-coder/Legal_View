<?php

use App\Core\View;

// Icono de cada texto; si no esta en la lista, es el nombre de un documento.
$icon = static fn (string $label): string => match (true) {
    $label === 'Inicio' => 'house-door',
    $label === 'Favoritos' => 'star',
    $label === 'Usuarios' => 'people',
    $label === 'Borrar' => 'trash',
    str_starts_with($label, 'Nuevo') => 'plus-circle',
    str_starts_with($label, 'Editar') => 'pencil',
    default => 'file-earmark-text',
};
?>
<nav aria-label="Ruta de navegación">
    <ol class="breadcrumb">
        <?php foreach ($breadcrumb as $label => $path): ?>
            <?php if ($path === null): ?>
                <li class="breadcrumb-item active" aria-current="page"><i class="bi bi-<?= $icon((string) $label) ?>" aria-hidden="true"></i> <?= View::e($label) ?></li>
            <?php else: ?>
                <li class="breadcrumb-item"><a href="<?= View::e(View::url($path)) ?>"><i class="bi bi-<?= $icon((string) $label) ?>" aria-hidden="true"></i> <?= View::e($label) ?></a></li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ol>
</nav>
