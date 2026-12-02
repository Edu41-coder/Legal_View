<?php

use App\Core\View;

// Recibe $path, $filters, $page y $pages.
$link = static fn (int $n): string => View::url($path) . '?' . http_build_query(['page' => $n] + $filters);
$from = max(1, $page - 2);
$to = min($pages, $page + 2);
$items = array_unique([1, ...range($from, $to), $pages]);
$previous = 0;
?>
<?php if ($pages > 1): ?>
    <nav aria-label="Páginas">
        <ul class="pagination flex-wrap mb-0">
            <?php foreach ($items as $n): ?>
                <?php if ($n > $previous + 1): ?>
                    <li class="page-item disabled"><span class="page-link">…</span></li>
                <?php endif; ?>
                <li class="page-item <?= $n === $page ? 'active' : '' ?>">
                    <a class="page-link" href="<?= View::e($link($n)) ?>"
                       <?= $n === $page ? 'aria-current="page"' : '' ?>><?= $n ?></a>
                </li>
                <?php $previous = $n; ?>
            <?php endforeach; ?>
        </ul>
    </nav>
<?php endif; ?>
