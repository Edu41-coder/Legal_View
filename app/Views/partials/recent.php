<?php

use App\Core\View;

// Recibe $title, $empty e $items: lista de ['text', 'date', 'url' => ?string].
?>
<div class="col-12 col-lg-4">
    <div class="card h-100">
        <div class="card-header"><h2 class="h6 mb-0"><?= View::e($title) ?></h2></div>
        <?php if ($items === []): ?>
            <div class="card-body text-body-secondary"><?= View::e($empty) ?></div>
        <?php else: ?>
            <ul class="list-group list-group-flush">
                <?php foreach ($items as $item): ?>
                    <li class="list-group-item">
                        <div class="text-break">
                            <?php if ($item['url'] !== null): ?>
                                <a href="<?= View::e($item['url']) ?>" <?= ($item['internal'] ?? false) ? '' : 'target="_blank" rel="noopener noreferrer"' ?>><?= View::e($item['text']) ?></a>
                            <?php else: ?>
                                <?= View::e($item['text']) ?>
                            <?php endif; ?>
                        </div>
                        <small class="text-body-secondary"><?= View::e(View::date($item['date'])) ?></small>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>
