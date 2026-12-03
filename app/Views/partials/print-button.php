<?php

use App\Core\View;
use App\Services\DocumentExporter;
use App\Services\UploadedFile;

// Recibe $document, $url (abre el documento en el navegador) y $class.
$label = 'Imprimir ' . $document['name'];
?>
<?php if (DocumentExporter::isPrintable($document)): ?>
    <a class="btn <?= View::e($class) ?>" href="<?= View::e(View::url($url)) ?>" target="_blank" title="Imprimir" aria-label="<?= View::e($label) ?>" draggable="false"
       data-print="<?= in_array($document['file_format'], UploadedFile::IMAGES, true) ? 'image' : 'pdf' ?>"><i class="bi bi-printer" aria-hidden="true"></i></a>
<?php else: ?>
    <span class="d-inline-block" title="Descarga este archivo para imprimirlo desde tu ordenador">
        <button class="btn <?= View::e($class) ?>" type="button" disabled aria-label="<?= View::e($label) ?>: descárgalo para imprimirlo"><i class="bi bi-printer" aria-hidden="true"></i></button>
    </span>
<?php endif; ?>
