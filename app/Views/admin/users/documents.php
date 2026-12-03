<?php

use App\Core\View;
use App\Models\Document;
use App\Models\Folder;
use App\Services\DocumentExporter;

$base = 'admin/users/' . $user['id'] . '/documents';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0 text-break">Documentos de <?= View::e($user['name']) ?></h1>
    <?php if ($documents !== []): ?>
        <a class="btn btn-outline-secondary" href="<?= View::e(View::url("$base/download-all")) ?>">Descargar todos (ZIP)</a>
    <?php endif; ?>
</div>
<?php if ($documents === []): ?>
    <p class="text-body-secondary">Este usuario no tiene documentos.</p>
<?php endif; ?>
<div class="list-group">
    <?php foreach ($documents as $document): ?>
        <div class="list-group-item">
            <div class="text-break">
                <?= View::e($document['name']) ?>
                <span class="badge text-bg-<?= $document['visibility'] === 'public' ? 'info' : 'secondary' ?>"><?= View::e(Document::VISIBILITIES[$document['visibility']]) ?></span>
            </div>
            <small class="text-body-secondary"><?= View::e(View::date($document['updated_at'])) ?> · <i class="bi bi-folder" aria-hidden="true"></i> /<?= View::e(Folder::pathName($folders, $document['folder_id'])) ?></small>
            <div class="d-flex flex-wrap gap-1 mt-2">
                <?php foreach (DocumentExporter::formats($document) as $format): ?>
                    <a class="btn btn-sm btn-outline-secondary"
                       href="<?= View::e(View::url($base . '/' . $document['id'] . "/download/$format")) ?>"><?= strtoupper($format) ?></a>
                <?php endforeach; ?>
                <?= View::partial('partials/print-button', ['document' => $document, 'url' => $base . '/' . $document['id'] . '/open', 'class' => 'btn-sm btn-outline-secondary']) ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
