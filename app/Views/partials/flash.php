<?php

use App\Core\Flash;
use App\Core\View;

foreach (Flash::pull() as $flash): ?>
    <div class="alert alert-<?= View::e($flash['type']) ?>" role="alert"><?= View::e($flash['message']) ?></div>
<?php endforeach; ?>
