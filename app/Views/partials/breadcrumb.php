<?php use App\Core\View; ?>
<nav aria-label="Ruta de navegación">
    <ol class="breadcrumb">
        <?php foreach ($breadcrumb as $label => $path): ?>
            <?php if ($path === null): ?>
                <li class="breadcrumb-item active" aria-current="page"><?= View::e($label) ?></li>
            <?php else: ?>
                <li class="breadcrumb-item"><a href="<?= View::e(View::url($path)) ?>"><?= View::e($label) ?></a></li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ol>
</nav>
