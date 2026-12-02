<?php

use App\Core\Security;
use App\Core\View;
use App\Models\Document;
use App\Services\DocumentExporter;

?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0"><?= View::e($title) ?></h1>
    <div class="d-flex flex-wrap gap-1">
        <?php if (!$isPublic && $total > 0): ?>
            <a class="btn btn-outline-secondary" href="<?= View::e(View::url('documents/download-all')) ?>">Descargar todos (ZIP)</a>
        <?php endif; ?>
        <a class="btn btn-primary" href="<?= View::e(View::url('documents/new')) ?>">Nuevo documento</a>
    </div>
</div>
<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link <?= $isPublic ? '' : 'active' ?>" href="<?= View::e(View::url('documents')) ?>">Mis documentos</a></li>
    <li class="nav-item"><a class="nav-link <?= $isPublic ? 'active' : '' ?>" href="<?= View::e(View::url('documents/public')) ?>">Públicos</a></li>
</ul>
<?php if (!$isPublic): ?>
    <form class="row g-2 mb-3" method="post" action="<?= View::e(View::url('documents/import')) ?>">
        <?= Security::csrfField() ?>
        <div class="col">
            <input class="form-control" type="url" name="url" maxlength="2048" required
                   placeholder="https://… página o PDF para convertir en documento" aria-label="Dirección web que convertir">
        </div>
        <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Convertir</button></div>
    </form>
<?php endif; ?>
<?= View::partial('partials/search', ['path' => $path, 'search' => $search]) ?>
<?php if ($documents === []): ?>
    <p class="text-body-secondary">No hay documentos que mostrar.</p>
<?php endif; ?>
<div class="list-group">
    <?php foreach ($documents as $document):
        $base = 'documents/' . $document['id'];
        ?>
        <div class="list-group-item">
            <div class="text-break">
                <a href="<?= View::e(View::url($base)) ?>"><?= View::e($document['name']) ?></a>
                <span class="badge text-bg-<?= $document['visibility'] === 'public' ? 'info' : 'secondary' ?>"><?= View::e(Document::VISIBILITIES[$document['visibility']]) ?></span>
            </div>
            <?php if ((string) $document['description'] !== ''): ?>
                <div class="text-break"><?= nl2br(View::e($document['description'])) ?></div>
            <?php endif; ?>
            <small class="text-body-secondary">
                <?= $isPublic ? View::e($document['author']) . ' · ' : '' ?><?= View::e(View::date($document['updated_at'])) ?>
            </small>
            <div class="d-flex flex-wrap gap-1 mt-2">
                <?php foreach (DocumentExporter::FORMATS as $format => $type): ?>
                    <a class="btn btn-sm btn-outline-secondary" href="<?= View::e(View::url("$base/download/$format")) ?>"><?= strtoupper($format) ?></a>
                <?php endforeach; ?>
                <?php if ((int) $document['user_id'] === $userId): ?>
                    <a class="btn btn-sm btn-outline-primary" href="<?= View::e(View::url("$base/edit")) ?>">Editar</a>
                    <a class="btn btn-sm btn-outline-danger" href="<?= View::e(View::url("$base/delete")) ?>">Borrar</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?= View::partial('partials/list-footer', [
    'path' => $path, 'search' => $search, 'total' => $total, 'page' => $page, 'pages' => $pages,
]) ?>
