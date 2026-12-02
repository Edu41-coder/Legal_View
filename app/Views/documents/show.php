<?php

use App\Core\View;
use App\Services\DocumentExporter;

$base = 'documents/' . $document['id'];
$source = (string) $document['source_url'];
?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
    <h1 class="h3 mb-0 text-break"><?= View::e($document['name']) ?></h1>
    <div class="d-flex flex-wrap gap-1">
        <?php foreach (DocumentExporter::FORMATS as $format => $type): ?>
            <a class="btn btn-outline-secondary" href="<?= View::e(View::url("$base/download/$format")) ?>">Descargar <?= strtoupper($format) ?></a>
        <?php endforeach; ?>
        <?php if ($isOwner): ?>
            <a class="btn btn-primary" href="<?= View::e(View::url("$base/edit")) ?>">Editar</a>
        <?php endif; ?>
    </div>
</div>
<p class="small text-body-secondary text-break">
    <?= View::e($document['author']) ?> · <?= View::e(View::date($document['updated_at'])) ?>
    <?php if (preg_match('#\Ahttps?://#i', $source)): ?>
        · <a href="<?= View::e($source) ?>" target="_blank" rel="noopener noreferrer">Página original</a>
    <?php endif; ?>
</p>
<div class="document-body border rounded p-3"><?= $html ?></div>
