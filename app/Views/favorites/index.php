<?php

use App\Core\Security;
use App\Core\View;

?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Favoritos</h1>
    <a class="btn btn-primary" href="<?= View::e(View::url('favorites/new')) ?>">Nuevo favorito</a>
</div>
<?= View::partial('partials/search', ['path' => 'favorites', 'search' => $search]) ?>
<?php if ($favorites === []): ?>
    <p class="text-body-secondary">No hay favoritos que mostrar.</p>
<?php endif; ?>
<div class="list-group">
    <?php foreach ($favorites as $favorite):
        $base = 'favorites/' . $favorite['id'];
        $isWeb = preg_match('#\Ahttps?://#i', $favorite['url']) === 1;
        ?>
        <div class="list-group-item">
            <div class="text-break">
                <?php if ($isWeb): ?>
                    <a href="<?= View::e($favorite['url']) ?>" target="_blank" rel="noopener noreferrer"><?= View::e($favorite['title']) ?></a>
                <?php else: ?>
                    <?= View::e($favorite['title']) ?>
                <?php endif; ?>
                <div class="small text-body-secondary"><?= View::e($favorite['url']) ?></div>
                <?php if ((string) $favorite['description'] !== ''): ?>
                    <div><?= nl2br(View::e($favorite['description'])) ?></div>
                <?php endif; ?>
            </div>
            <div class="d-flex flex-wrap gap-1 mt-2">
                <?php if ($isWeb): ?>
                    <form method="post" action="<?= View::e(View::url('documents/import')) ?>">
                        <?= Security::csrfField() ?>
                        <input type="hidden" name="url" value="<?= View::e($favorite['url']) ?>">
                        <button class="btn btn-sm btn-outline-secondary" type="submit">Convertir en documento</button>
                    </form>
                <?php endif; ?>
                <a class="btn btn-sm btn-outline-primary" href="<?= View::e(View::url("$base/edit")) ?>">Editar</a>
                <form method="post" action="<?= View::e(View::url("$base/delete")) ?>">
                    <?= Security::csrfField() ?>
                    <button class="btn btn-sm btn-outline-danger" type="submit">Borrar</button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?= View::partial('partials/list-footer', [
    'path' => 'favorites', 'search' => $search, 'total' => $total, 'page' => $page, 'pages' => $pages,
]) ?>
