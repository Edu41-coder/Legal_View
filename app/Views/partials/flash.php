<?php

use App\Core\Flash;
use App\Core\View;

foreach (Flash::pull() as $flash): ?>
    <div class="alert flash-message alert-<?= View::e($flash['type']) ?>" role="alert"<?= isset($flash['seconds']) ? ' data-autohide="' . (int) $flash['seconds'] . '"' : '' ?>><?= View::e($flash['message']) ?></div>
<?php endforeach; ?>
