<?php

use App\Core\Flash;
use App\Core\View;

foreach (Flash::pull() as $flash): ?>
    <div class="alert flash-message alert-<?= View::e($flash['type']) ?>" role="alert" data-autohide="<?= Flash::SECONDS ?>"><?= View::e($flash['message']) ?></div>
<?php endforeach; ?>
