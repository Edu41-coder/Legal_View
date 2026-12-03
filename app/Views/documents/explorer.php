<?php

use App\Core\Security;
use App\Core\View;
use App\Models\Document;
use App\Models\Folder;
use App\Services\DocumentExporter;
use App\Services\UploadedFile;

$link = static fn (?int $id): string => View::url('documents') . ($id === null ? '' : "?folder=$id");
$icon = static fn (string $format): string => match (true) {
    $format === 'html' => 'file-earmark-text',
    $format === 'pdf' => 'file-earmark-pdf text-danger',
    in_array($format, UploadedFile::IMAGES, true) => 'file-earmark-image text-success',
    in_array($format, ['xls', 'xlsx', 'ods', 'csv'], true) => 'file-earmark-spreadsheet text-success',
    in_array($format, ['ppt', 'pptx', 'odp'], true) => 'file-earmark-slides text-warning',
    in_array($format, ['doc', 'docx', 'odt', 'rtf'], true) => 'file-earmark-word text-primary',
    default => 'file-earmark',
};
$size = static fn (int $bytes): string => $bytes >= 1048576
    ? number_format($bytes / 1048576, 1, ',', '.') . ' MB' : max(1, (int) ceil($bytes / 1024)) . ' KB';
$accept = '.jpeg,.' . implode(',.', array_keys(UploadedFile::TYPES));
$current = $folderId === null ? '' : (string) $folderId;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0"><?= View::e($title) ?></h1>
    <?php if ($hasDocuments): ?>
        <a class="btn btn-outline-secondary" href="<?= View::e(View::url('documents/download-all')) ?>">Descargar todos (ZIP)</a>
    <?php endif; ?>
</div>
<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link active" href="<?= View::e(View::url('documents')) ?>">Mis documentos</a></li>
    <li class="nav-item"><a class="nav-link" href="<?= View::e(View::url('documents/public')) ?>">Públicos</a></li>
</ul>
<div class="d-flex flex-wrap gap-2 mb-3">
    <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#folder-modal"><i class="bi bi-folder-plus" aria-hidden="true"></i> Nueva carpeta</button>
    <button class="btn btn-primary" type="button" id="upload-button"><i class="bi bi-upload" aria-hidden="true"></i> Subir archivos</button>
    <a class="btn btn-outline-primary" href="<?= View::e(View::url('documents/new') . ($current === '' ? '' : "?folder=$current")) ?>"><i class="bi bi-file-earmark-plus" aria-hidden="true"></i> Nuevo documento</a>
    <button class="btn btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#import-form" aria-expanded="false" aria-controls="import-form"><i class="bi bi-globe" aria-hidden="true"></i> Desde una web</button>
</div>
<form class="collapse" id="import-form" method="post" action="<?= View::e(View::url('documents/import')) ?>">
    <div class="row g-2 mb-3">
        <?= Security::csrfField() ?>
        <input type="hidden" name="folder" value="<?= View::e($current) ?>">
        <div class="col">
            <input class="form-control" type="url" name="url" maxlength="2048" required
                   placeholder="https://… página o PDF para convertir en documento" aria-label="Dirección web que convertir">
        </div>
        <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Convertir</button></div>
    </div>
</form>
<?= View::partial('partials/search', ['path' => 'documents', 'search' => $search]) ?>
<div class="alert alert-info d-none" id="upload-status" role="status"></div>
<div class="row g-3" id="explorer" data-folder="<?= View::e($current) ?>" data-max-bytes="<?= UploadedFile::MAX_BYTES ?>">
    <nav class="col-lg-3 d-none d-lg-block" aria-label="Carpetas">
        <div class="border rounded p-2 folder-tree">
            <a class="folder-link <?= $folderId === null && $search === '' ? 'active' : '' ?>" href="<?= View::e($link(null)) ?>" data-drop="">
                <i class="bi bi-hdd" aria-hidden="true"></i> Mis documentos</a>
            <?php foreach ($tree as $folder): ?>
                <a class="folder-link <?= (int) $folder['id'] === $folderId ? 'active' : '' ?>" style="padding-left: <?= $folder['depth'] + 0.25 ?>rem"
                   href="<?= View::e($link((int) $folder['id'])) ?>" data-drop="<?= (int) $folder['id'] ?>" title="<?= View::e($folder['name']) ?>">
                    <i class="bi bi-folder-fill text-warning" aria-hidden="true"></i> <?= View::e($folder['name']) ?></a>
            <?php endforeach; ?>
        </div>
    </nav>
    <div class="col-12 col-lg-9">
        <div class="border rounded explorer-main">
            <div class="d-flex flex-wrap align-items-center gap-1 border-bottom p-2 bg-body-tertiary">
                <?php if ($search !== ''): ?>
                    <span>Resultados de «<?= View::e($search) ?>»</span>
                    <a class="ms-2" href="<?= View::e($link(null)) ?>">Quitar búsqueda</a>
                <?php else: ?>
                    <a href="<?= View::e($link(null)) ?>" data-drop=""><i class="bi bi-hdd" aria-hidden="true"></i> Mis documentos</a>
                    <?php foreach ($path as $folder): ?>
                        <i class="bi bi-chevron-right small" aria-hidden="true"></i>
                        <a href="<?= View::e($link((int) $folder['id'])) ?>" data-drop="<?= (int) $folder['id'] ?>"><?= View::e($folder['name']) ?></a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 border-bottom p-2">
                <input class="form-check-input mt-0" type="checkbox" id="select-all" aria-label="Seleccionar todo">
                <span class="small text-body-secondary me-auto" id="selected-count">Nada seleccionado</span>
                <button class="btn btn-sm btn-outline-primary" type="button" data-action="move" data-selection disabled><i class="bi bi-folder-symlink" aria-hidden="true"></i> Mover</button>
                <button class="btn btn-sm btn-outline-danger" type="button" data-action="delete" data-selection disabled><i class="bi bi-trash" aria-hidden="true"></i> Borrar</button>
            </div>
            <?php if ($children === [] && $documents === []): ?>
                <p class="text-body-secondary p-3 mb-0"><?= $search !== '' ? 'No se ha encontrado nada.' : 'Esta carpeta está vacía. Arrastra aquí archivos de tu ordenador o pulsa «Subir archivos».' ?></p>
            <?php endif; ?>
            <?php foreach ($children as $folder): $id = (int) $folder['id']; ?>
                <div class="explorer-row" draggable="true" data-item="f<?= $id ?>" data-drop="<?= $id ?>" data-name="<?= View::e($folder['name']) ?>">
                    <input class="form-check-input mt-0" type="checkbox" aria-label="Seleccionar <?= View::e($folder['name']) ?>">
                    <i class="bi bi-folder-fill text-warning fs-5" aria-hidden="true"></i>
                    <div class="explorer-name">
                        <a href="<?= View::e($link($id)) ?>"><?= View::e($folder['name']) ?></a>
                        <div class="small text-body-secondary">Carpeta<?= $search !== '' ? ' · en /' . View::e(Folder::pathName($folders, $folder['parent_id'])) : '' ?></div>
                    </div>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-light" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Acciones de <?= View::e($folder['name']) ?>"><i class="bi bi-three-dots-vertical" aria-hidden="true"></i></button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?= View::e($link($id)) ?>">Abrir</a></li>
                            <li><button class="dropdown-item" type="button" data-action="rename" data-url="<?= View::e(View::url("folders/$id/rename")) ?>">Cambiar nombre</button></li>
                            <li><button class="dropdown-item" type="button" data-action="move">Mover a…</button></li>
                            <li><a class="dropdown-item" href="<?= View::e(View::url("folders/$id/download")) ?>">Descargar (ZIP)</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><button class="dropdown-item text-danger" type="button" data-action="delete">Borrar</button></li>
                        </ul>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php foreach ($documents as $document): $base = 'documents/' . $document['id']; $format = $document['file_format']; ?>
                <div class="explorer-row" draggable="true" data-item="d<?= (int) $document['id'] ?>" data-name="<?= View::e($document['name']) ?>">
                    <input class="form-check-input mt-0" type="checkbox" aria-label="Seleccionar <?= View::e($document['name']) ?>">
                    <i class="bi bi-<?= $icon($format) ?> fs-5" aria-hidden="true"></i>
                    <div class="explorer-name">
                        <a href="<?= View::e(View::url($base)) ?>"><?= View::e($document['name']) ?></a>
                        <?php if ($document['visibility'] === 'public'): ?><span class="badge text-bg-info">Público</span><?php endif; ?>
                        <div class="small text-body-secondary">
                            <?= Document::isEditable($document) ? 'Texto' : View::e(strtoupper($format) . ' · ' . $size((int) $document['file_size'])) ?>
                            · <?= View::e(View::date($document['updated_at'])) ?><?= $search !== '' ? ' · en /' . View::e(Folder::pathName($folders, $document['folder_id'])) : '' ?>
                        </div>
                    </div>
                    <?= View::partial('partials/print-button', ['document' => $document, 'url' => "$base/open", 'class' => 'btn-sm btn-light']) ?>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-light" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Acciones de <?= View::e($document['name']) ?>"><i class="bi bi-three-dots-vertical" aria-hidden="true"></i></button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?= View::e(View::url($base)) ?>">Abrir</a></li>
                            <li><a class="dropdown-item" href="<?= View::e(View::url("$base/edit")) ?>"><?= Document::isEditable($document) ? 'Editar' : 'Nombre y visibilidad' ?></a></li>
                            <li><button class="dropdown-item" type="button" data-action="move">Mover a…</button></li>
                            <?php foreach (DocumentExporter::formats($document) as $type): ?>
                                <li><a class="dropdown-item" href="<?= View::e(View::url("$base/download/$type")) ?>">Descargar <?= View::e(strtoupper($type)) ?></a></li>
                            <?php endforeach; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><button class="dropdown-item text-danger" type="button" data-action="delete">Borrar</button></li>
                        </ul>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
            <span class="text-body-secondary small">Carpetas: <?= count($children) ?> · Documentos: <?= (int) $total ?></span>
            <?= View::partial('partials/pagination', [
                'path' => 'documents', 'page' => $page, 'pages' => $pages,
                'filters' => $search !== '' ? ['q' => $search] : ($current !== '' ? ['folder' => $current] : []),
            ]) ?>
        </div>
    </div>
</div>

<form id="upload-form" class="d-none" method="post" enctype="multipart/form-data" action="<?= View::e(View::url('documents/upload')) ?>">
    <?= Security::csrfField() ?>
    <input type="hidden" name="folder" value="<?= View::e($current) ?>">
    <input type="file" name="files[]" multiple accept="<?= View::e($accept) ?>" aria-label="Archivos que subir">
</form>
<div class="modal fade" id="folder-modal" tabindex="-1" aria-labelledby="folder-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="<?= View::e(View::url('folders')) ?>" data-create-url="<?= View::e(View::url('folders')) ?>">
            <?= Security::csrfField() ?>
            <input type="hidden" name="folder" value="<?= View::e($current) ?>">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="folder-modal-title">Nueva carpeta</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <label class="form-label" for="folder-name">Nombre</label>
                <input class="form-control" id="folder-name" name="name" maxlength="<?= Folder::NAME_LENGTH ?>" required autocomplete="off">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar</button>
            </div>
        </form>
    </div>
</div>
<div class="modal fade" id="move-modal" tabindex="-1" aria-labelledby="move-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="<?= View::e(View::url('documents/move')) ?>">
            <?= Security::csrfField() ?>
            <input type="hidden" name="folder" value="<?= View::e($current) ?>">
            <input type="hidden" name="items">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="move-modal-title">Mover</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p data-summary class="text-break"></p>
                <label class="form-label" for="move-target">Carpeta de destino</label>
                <select class="form-select" id="move-target" name="target">
                    <option value="">Mis documentos</option>
                    <?php foreach ($tree as $folder): ?>
                        <option value="<?= (int) $folder['id'] ?>"><?= str_repeat('&nbsp;&nbsp;&nbsp;', $folder['depth']) . View::e($folder['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Mover</button>
            </div>
        </form>
    </div>
</div>
<div class="modal fade" id="delete-modal" tabindex="-1" aria-labelledby="delete-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="<?= View::e(View::url('documents/delete')) ?>">
            <?= Security::csrfField() ?>
            <input type="hidden" name="folder" value="<?= View::e($current) ?>">
            <input type="hidden" name="items">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="delete-modal-title">Borrar</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p data-summary class="text-break"></p>
                <p class="mb-0">Las carpetas se borran <strong>con todo lo que contienen</strong>. Esta acción no se puede deshacer.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-danger">Borrar definitivamente</button>
            </div>
        </form>
    </div>
</div>
