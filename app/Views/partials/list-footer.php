<?php use App\Core\View; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
    <span class="text-body-secondary small">Total: <?= (int) $total ?></span>
    <?= View::partial('partials/pagination', [
        'path' => $path, 'filters' => ['q' => $search], 'page' => $page, 'pages' => $pages,
    ]) ?>
</div>
