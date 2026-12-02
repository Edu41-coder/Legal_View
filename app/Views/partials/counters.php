<?php use App\Core\View; ?>
<div class="row g-3 mb-4">
    <?php foreach ($counters as $label => $value): ?>
        <div class="col-12 col-sm-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-body-secondary"><?= View::e($label) ?></div>
                    <div class="counter" data-counter="<?= (int) $value ?>"><?= (int) $value ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
