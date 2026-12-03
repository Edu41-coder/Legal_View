<?php

use App\Core\View;
use App\Services\DocumentExporter;
use App\Services\UploadedFile;

$base = 'documents/' . $document['id'];
$source = (string) $document['source_url'];
?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
    <h1 class="h3 mb-0 text-break"><?= View::e($document['name']) ?></h1>
    <div class="d-flex flex-wrap gap-1">
        <?php foreach (DocumentExporter::formats($document) as $format): ?>
            <a class="btn btn-outline-secondary" href="<?= View::e(View::url("$base/download/$format")) ?>">Descargar <?= strtoupper($format) ?></a>
        <?php endforeach; ?>
        <?= View::partial('partials/print-button', ['document' => $document, 'url' => "$base/open", 'class' => 'btn-outline-secondary']) ?>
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
<?php if ($html !== null): ?>
    <div class="document-body border rounded p-3"><?= $html ?></div>
<?php elseif (in_array($document['file_format'], UploadedFile::IMAGES, true)): ?>
    <img class="img-fluid border rounded" src="<?= View::e(View::url("$base/open")) ?>" alt="<?= View::e($document['name']) ?>">
<?php elseif (in_array($document['file_format'], UploadedFile::VIEWABLE, true)): ?>
    <a class="btn btn-primary" href="<?= View::e(View::url("$base/open")) ?>" target="_blank">Abrir en el navegador</a>
<?php else: ?>
    <p class="text-body-secondary">Este tipo de archivo no se puede ver aquí. Descárgalo para abrirlo en tu ordenador.</p>
<?php endif; ?>
