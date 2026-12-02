<?php
use App\Core\View;

$messages = [
    403 => 'No tienes permiso para ver esta página.',
    404 => 'Página no encontrada.',
    405 => 'Método no permitido.',
    400 => 'El formulario ha caducado. Vuelve atrás, recarga la página e inténtalo de nuevo.',
];
?>
<h1 class="h3">Error <?= View::e($status) ?></h1>
<p><?= View::e($messages[$status] ?? 'Se produjo un error interno.') ?></p>
<?php if ($detail !== null): ?>
    <pre class="border rounded p-3 small"><?= View::e($detail) ?></pre>
<?php endif; ?>
<a href="<?= View::e(View::url()) ?>">Volver al inicio</a>
